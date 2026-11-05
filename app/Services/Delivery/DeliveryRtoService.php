<?php

namespace App\Services\Delivery;

use App\Enums\Delivery\RtoReason;
use App\Enums\Delivery\TaskStatus;
use App\Events\Delivery\DeliveryTaskRtoInitiated;
use App\Exceptions\Delivery\RtoException;
use App\Models\DeliveryRto;
use App\Models\DeliveryTask;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DeliveryRtoService — Return to Origin.
 */
class DeliveryRtoService
{
    public function initiate(DeliveryTask $task, string $reasonCode, ?string $description = null): DeliveryRto
    {
        if ($task->rto()->exists()) {
            throw RtoException::alreadyInitiated();
        }

        if ($task->status === TaskStatus::PENDING_ASSIGNMENT) {
            throw RtoException::notDeliveredByAgent();
        }

        $reason = RtoReason::tryFrom($reasonCode) ?? RtoReason::OTHER;

        return DB::transaction(function () use ($task, $reason, $description) {
            $rto = DeliveryRto::create([
                'task_id'            => $task->id,
                'agent_id'           => $task->agent_id,
                'rto_warehouse_id'   => $task->pickup_warehouse_id ?? $task->branch->primary_warehouse_id,
                'reason'             => $reason->value,
                'description'        => $description,
                'items_snapshot'     => $task->items()->get()->toArray(),
                'pieces_count'       => $task->pieces_count,
                'total_value'        => $task->task_value,
                'initiated_at'       => now(),
                'status'             => 'pending',
            ]);

            $task->update([
                'status' => TaskStatus::RETURNED_TO_ORIGIN->value,
                'is_rto' => true,
                'rto_at' => now(),
            ]);

            // تعويض المندوب (نصف العمولة)
            $rtoCompensation = config('delivery.rto_compensation', 10);
            if ($rtoCompensation > 0 && $task->agent) {
                app(DeliveryCommissionService::class)->applyBonus(
                    $task->agent,
                    \App\Enums\Delivery\CommissionType::PER_TASK,
                    $rtoCompensation,
                    "تعويض RTO {$task->task_number}",
                );
            }

            event(new DeliveryTaskRtoInitiated($task, $rto->id));

            return $rto;
        });
    }

    public function markArrived(DeliveryRto $rto): void
    {
        $rto->update([
            'arrived_warehouse_at' => now(),
            'status'               => 'in_transit',
        ]);
    }

    public function receive(DeliveryRto $rto, User $receiver): void
    {
        $rto->update([
            'received_by' => $receiver->id,
            'received_at' => now(),
            'status'      => 'received',
        ]);
    }

    public function inspect(DeliveryRto $rto, string $result, array $photos = [], ?string $notes = null): void
    {
        $rto->update([
            'inspection_result' => $result,
            'inspection_photos' => $photos,
            'inspection_notes'  => $notes,
        ]);

        // إعادة المخزون إذا سليم
        if ($result === 'intact') {
            $this->restockItems($rto);
        }
    }

    public function close(DeliveryRto $rto): void
    {
        if ($rto->inspection_result === 'pending') {
            throw RtoException::cannotCloseWithoutInspection();
        }

        $rto->update([
            'status'      => 'closed',
            'refund_issued' => true,
            'refunded_at' => now(),
        ]);
    }

    protected function restockItems(DeliveryRto $rto): void
    {
        $task = $rto->task;
        if (!$task->subOrder) return;

        foreach ($task->subOrder->items as $item) {
            if (!$item->variant_id) continue;

            $inventory = Inventory::where('variant_id', $item->variant_id)
                ->whereHas('warehouse', fn($q) => $q->where('id', $rto->rto_warehouse_id))
                ->first();

            if (!$inventory) continue;

            $before = $inventory->quantity;
            $inventory->increment('quantity', $item->quantity);

            InventoryTransaction::create([
                'inventory_id'    => $inventory->id,
                'type'            => 'return',
                'quantity'        => $item->quantity,
                'quantity_before' => $before,
                'quantity_after'  => $inventory->quantity,
                'reference_type'  => 'delivery_rto',
                'reference_id'    => $rto->id,
                'notes'           => "إرجاع RTO {$rto->rto_number}",
            ]);
        }
    }
}