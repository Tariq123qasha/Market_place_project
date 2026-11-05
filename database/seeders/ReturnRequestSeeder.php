<?php

namespace Database\Seeders;

use App\Models\OrderItem;
use App\Models\ReturnActivityLog;
use App\Models\ReturnReason;
use App\Models\ReturnRequest;
use App\Models\SubOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReturnRequestSeeder extends Seeder
{
    /**
     * يُنشئ 5 طلبات إرجاع من طلبات delivered
     */
    public function run(): void
    {
        // Find delivered sub-orders
        $deliveredSubOrders = SubOrder::where('status', 'delivered')
            ->with(['items', 'order', 'branch'])
            ->take(5)
            ->get();

        if ($deliveredSubOrders->isEmpty()) {
            $this->command->warn('⏭️ No delivered sub-orders found. Run OrderSeeder first.');
            return;
        }

        $reasons = ReturnReason::where('is_active', true)->get();
        if ($reasons->isEmpty()) {
            $this->command->warn('⏭️ No return reasons. Run ReturnReasonSeeder first.');
            return;
        }

        $created = 0;

        foreach ($deliveredSubOrders as $idx => $subOrder) {
            if (ReturnRequest::where('sub_order_id', $subOrder->id)->exists()) {
                continue;
            }

            $orderItem = $subOrder->items->first();
            if (!$orderItem) continue;

            try {
                DB::transaction(function () use ($subOrder, $orderItem, $reasons, $idx, &$created) {
                    $this->createReturn($subOrder, $orderItem, $reasons, $idx);
                    $created++;
                });
            } catch (\Throwable $e) {
                $this->command->error("  ❌ SubOrder #{$subOrder->id}: {$e->getMessage()}");
            }
        }

        $this->reportSummary($created);
    }

    private function createReturn(SubOrder $subOrder, OrderItem $orderItem, $reasons, int $idx): void
    {
        $order = $subOrder->order;
        if (!$order) return;

        // Status distribution: 5 statuses
        $statuses = ['pending_review', 'awaiting_return', 'inspecting', 'refunded', 'rejected'];
        $status = $statuses[$idx % count($statuses)];

        // Reason selection
        $reason = $reasons->firstWhere('category', 'defective') ?? $reasons->random();

        $createdAt = now()->subDays(rand(3, 10))->subHours(rand(0, 23));

        // Financial calculation
        $quantity = 1;
        $productRefund = round((float) $orderItem->unit_price * $quantity, 2);
        $taxRefund = round((float) $orderItem->tax_amount * ($quantity / max(1, $orderItem->quantity)), 2);
        $shippingRefund = $reason->refund_shipping ? (float) $subOrder->shipping_total : 0;
        $refundAmount = round($productRefund + $taxRefund + $shippingRefund, 2);

        // ═══════════════════════════════════════════════════════════
        // Create return request
        // ═══════════════════════════════════════════════════════════
        $returnNumber = 'RET-' . date('Y') . '-' . str_pad(
            (ReturnRequest::whereYear('created_at', date('Y'))->count() + 1),
            4,
            '0',
            STR_PAD_LEFT
        );

        $returnRequest = ReturnRequest::create([
            'return_number'         => $returnNumber,
            'order_id'              => $order->id,
            'sub_order_id'          => $subOrder->id,
            'order_item_id'         => $orderItem->id,
            'customer_id'           => $order->customer_id,
            'branch_id'             => $subOrder->branch_id,
            'product_id'            => $orderItem->product_id,
            'request_type'          => 'return',
            'return_reason_id'      => $reason->id,
            'return_reason_text'    => null,
            'description'           => 'المنتج معيب ولا يعمل بشكل صحيح، أرجو الإرجاع والاسترداد.',
            'quantity'              => $quantity,
            'images'                => null,
            'status'                => $status,
            'branch_decision'       => match ($status) {
                'pending_review'           => 'pending',
                'rejected'                 => 'rejected',
                default                    => 'approved',
            },
            'branch_decision_at'    => in_array($status, ['pending_review'], true)
                ? null
                : $createdAt->copy()->addHours(6),
            'branch_decision_reason'=> $status === 'rejected' ? 'المنتج يبدو مستخدماً' : null,
            'branch_notes'          => null,
            'refund_method'         => $status === 'refunded' ? 'wallet' : 'original',
            'refund_amount'         => $refundAmount,
            'product_refund'        => $productRefund,
            'tax_refund'            => $taxRefund,
            'shipping_refund'       => $shippingRefund,
            'return_shipping_cost'  => 0,
            'return_shipping_paid_by' => $reason->return_shipping_paid_by,
            'refunded_at'           => $status === 'refunded' ? $createdAt->copy()->addDays(3) : null,
            'completed_at'          => $status === 'refunded' ? $createdAt->copy()->addDays(3) : null,
            'inspected_at'          => in_array($status, ['refunded', 'rejected'], true)
                ? $createdAt->copy()->addDays(2)
                : null,
            'branch_response_deadline' => $createdAt->copy()->addHours(48),
            'customer_return_deadline' => in_array($status, ['awaiting_return', 'inspecting', 'refunded'], true)
                ? $createdAt->copy()->addDays(7)
                : null,
            'created_at'            => $createdAt,
            'updated_at'            => $createdAt->copy()->addHours(rand(1, 48)),
        ]);

        // ═══════════════════════════════════════════════════════════
        // Activity logs
        // ═══════════════════════════════════════════════════════════
        $this->logActivity($returnRequest, 'created', null, 'pending_review', $createdAt);

        if ($status !== 'pending_review') {
            $this->logActivity(
                $returnRequest,
                'branch_approved',
                'pending_review',
                'awaiting_return',
                $createdAt->copy()->addHours(6)
            );
        }

        if (in_array($status, ['inspecting', 'refunded', 'rejected'], true)) {
            $this->logActivity(
                $returnRequest,
                'branch_received',
                'awaiting_return',
                'inspecting',
                $createdAt->copy()->addDays(2)
            );
        }

        if ($status === 'refunded') {
            $this->logActivity(
                $returnRequest,
                'refunded',
                'inspecting',
                'refunded',
                $createdAt->copy()->addDays(3)
            );
        }

        if ($status === 'rejected') {
            $this->logActivity(
                $returnRequest,
                'inspection_failed',
                'inspecting',
                'rejected',
                $createdAt->copy()->addDays(2)
            );
        }
    }

    private function logActivity(
        ReturnRequest $returnRequest,
        string $action,
        ?string $oldStatus,
        ?string $newStatus,
        $createdAt
    ): void {
        ReturnActivityLog::create([
            'return_request_id' => $returnRequest->id,
            'user_id'           => null,
            'action'            => $action,
            'old_status'        => $oldStatus,
            'new_status'        => $newStatus,
            'comment'           => null,
            'created_at'        => $createdAt,
            'updated_at'        => $createdAt,
        ]);
    }

    private function reportSummary(int $created): void
    {
        $this->command->info('');
        $this->command->info("✅ Return requests: {$created} new, " . ReturnRequest::count() . " total");
        $this->command->table(
            ['Status', 'Count'],
            ReturnRequest::selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->get()
                ->map(fn($r) => [$r->status, $r->total])
                ->toArray()
        );
        $this->command->info('   Activity logs: ' . ReturnActivityLog::count());
    }
}