<?php

namespace Database\Seeders\Delivery;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\DeliveryAgent;
use App\Models\DeliveryAttempt;
use App\Models\DeliveryCommission;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskLog;
use App\Models\Order;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliveryTaskSeeder extends Seeder
{
    /**
     * يُنشئ مهام توصيل لكل SubOrder موجود
     * حالة المهمة تتبع حالة SubOrder
     */
    public function run(): void
    {
        $subOrders = SubOrder::doesntHave('deliveryTask')->get();

        if ($subOrders->isEmpty()) {
            $this->command->info('ℹ️ All sub-orders already have delivery tasks');
            return;
        }

        $agents = DeliveryAgent::where('status', 'active')->get();

        if ($agents->isEmpty()) {
            $this->command->warn('⏭️ No active agents. Run DeliveryAgentSeeder first.');
            return;
        }

        $adminId = User::where('user_type', 'super_admin')->value('id');
        $created = 0;

        foreach ($subOrders as $subOrder) {
            try {
                DB::transaction(function () use ($subOrder, $agents, $adminId, &$created) {
                    $this->createTask($subOrder, $agents, $adminId);
                    $created++;
                });
            } catch (\Throwable $e) {
                $this->command->error("  ❌ SubOrder #{$subOrder->id}: {$e->getMessage()}");
            }
        }

        $this->reportSummary($created);
    }

    // ══════════════════════════════════════════════════════════════
    // Create single task
    // ══════════════════════════════════════════════════════════════
    private function createTask(SubOrder $subOrder, $agents, ?int $adminId): void
    {
        $order = $subOrder->order;
        if (!$order) return;

        $branch = $subOrder->branch;
        if (!$branch) return;

        // Pickup warehouse
        $warehouseId = $branch->primary_warehouse_id
            ?? Warehouse::where('branch_id', $branch->id)->where('is_default', true)->value('id')
            ?? Warehouse::where('branch_id', $branch->id)->value('id');

        // Address
        $address = $order->shippingAddress ?? null;
        $snapshot = $order->shipping_address_snapshot ?? [];
        $lat = (float) ($snapshot['latitude'] ?? $address?->latitude ?? 24.7136);
        $lng = (float) ($snapshot['longitude'] ?? $address?->longitude ?? 46.6753);

        // ═══════════════════════════════════════════════════════════
        // Determine task status from sub-order
        // ═══════════════════════════════════════════════════════════
        $status = match ($subOrder->status) {
            'pending'     => 'pending_assignment',
            'confirmed'   => 'accepted',
            'processing'  => 'at_warehouse',
            'shipped'     => 'heading_to_customer',
            'delivered'   => 'delivered',
            'cancelled'   => 'cancelled',
            'returned'    => 'returned_to_origin',
            default       => 'pending_assignment',
        };

        // Assigned agent
        $agent = in_array($status, ['pending_assignment', 'cancelled'], true) ? null : $agents->random();
        $agentId = $agent?->id;

        // ═══════════════════════════════════════════════════════════
        // Timestamps based on status
        // ═══════════════════════════════════════════════════════════
        $assignedAt  = $agentId ? now()->subHours(rand(2, 24)) : null;
        $acceptedAt  = $agentId ? now()->subHours(rand(1, 12)) : null;
        $pickedUpAt  = in_array($status, ['heading_to_customer', 'delivered']) ? now()->subHours(rand(1, 6)) : null;
        $deliveredAt = $status === 'delivered' ? now()->subHours(rand(0, 3)) : null;

        // ═══════════════════════════════════════════════════════════
        // Create task
        // ═══════════════════════════════════════════════════════════
        $taskNumber = 'DT-' . date('Y') . '-' . str_pad(
            (DeliveryTask::whereYear('created_at', date('Y'))->count() + 1),
            6,
            '0',
            STR_PAD_LEFT
        );

        $task = DeliveryTask::create([
            'task_number'              => $taskNumber,
            'order_id'                 => $order->id,
            'sub_order_id'             => $subOrder->id,
            'customer_id'              => $order->customer_id,
            'branch_id'                => $subOrder->branch_id,
            'pickup_warehouse_id'      => $warehouseId,
            'delivery_address_id'      => $order->shipping_address_id,
            'delivery_address_snapshot'=> $snapshot,
            'delivery_lat'             => $lat,
            'delivery_lng'             => $lng,
            'agent_id'                 => $agentId,
            'assignment_method'        => $agentId ? 'auto' : null,
            'assigned_by'              => $agentId ? $adminId : null,
            'assigned_at'              => $assignedAt,
            'accepted_at'              => $acceptedAt,
            'status'                   => $status,
            'priority'                 => ['low', 'normal', 'normal', 'high'][rand(0, 3)],
            'task_type'                => 'delivery',
            'pieces_count'             => $subOrder->items()->sum('quantity') ?? 1,
            'total_weight_kg'          => 1.5,
            'task_value'               => (float) $subOrder->grand_total,
            'base_commission'          => 15.00,
            'bonus_commission'         => 0,
            'picked_up_at'             => $pickedUpAt,
            'customer_arrived_at'      => in_array($status, ['delivered']) ? $pickedUpAt?->copy()->addMinutes(30) : null,
            'delivered_at'             => $deliveredAt,
            'due_at'                   => now()->addHours(24),
            'total_minutes'            => $deliveredAt && $pickedUpAt
                ? $pickedUpAt->diffInMinutes($deliveredAt)
                : null,
            'sla_breached'             => false,
            'tracking_token'           => hash('sha256', Str::uuid() . microtime()),
            'tracking_expires_at'      => now()->addDays(7),
            'tracking_views'           => 0,
        ]);

        // Link sub-order
        $subOrder->update(['delivery_task_id' => $task->id]);

        // ═══════════════════════════════════════════════════════════
        // Create task log
        // ═══════════════════════════════════════════════════════════
        DeliveryTaskLog::create([
            'task_id'      => $task->id,
            'old_status'   => null,
            'new_status'   => 'pending_assignment',
            'changer_type' => 'system',
            'comment'      => 'تم إنشاء المهمة (Seeder)',
            'created_at'   => $task->created_at,
        ]);

        if ($status !== 'pending_assignment') {
            DeliveryTaskLog::create([
                'task_id'      => $task->id,
                'old_status'   => 'pending_assignment',
                'new_status'   => $status,
                'changer_type' => 'system',
                'comment'      => "تحديث تلقائي إلى {$status}",
                'created_at'   => $assignedAt ?? now(),
            ]);
        }

        // ═══════════════════════════════════════════════════════════
        // Create commission for delivered tasks
        // ═══════════════════════════════════════════════════════════
        if ($status === 'delivered' && $agentId) {
            DeliveryCommission::firstOrCreate(
                ['task_id' => $task->id, 'type' => 'per_task'],
                [
                    'agent_id'         => $agentId,
                    'amount'           => 15.00,
                    'description'      => "عمولة مهمة {$taskNumber}",
                    'calculation_meta' => ['base' => 15.00, 'bonus' => 0, 'total' => 15.00],
                    'status'           => 'approved',
                    'approved_at'      => $deliveredAt ?? now(),
                ]
            );
        }
    }
private function reportSummary(int $created): void
{
    $this->command->info('');
    $this->command->info("✅ Delivery tasks: {$created} new, " . DeliveryTask::count() . ' total');

    // ✅ إصلاح: استخدام DB::table بدل Model (يتجاوز casts)
    $stats = \Illuminate\Support\Facades\DB::table('delivery_tasks')
        ->selectRaw('status, COUNT(*) as total')
        ->groupBy('status')
        ->orderByDesc('total')
        ->get()
        ->map(fn($r) => [$r->status, $r->total])
        ->toArray();

    if (!empty($stats)) {
        $this->command->table(['Status', 'Count'], $stats);
    }

    $this->command->info('   Commissions: ' . \App\Models\DeliveryCommission::count());
    $this->command->info('   Task logs: ' . \App\Models\DeliveryTaskLog::count());
}
}