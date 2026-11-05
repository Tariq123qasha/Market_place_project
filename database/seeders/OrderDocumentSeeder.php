<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderDocument;
use App\Models\SubOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderDocumentSeeder extends Seeder
{
    /**
     * فواتير PDF لكل SubOrder مسلّم
     */
    public function run(): void
    {
        $subOrders = SubOrder::whereIn('status', ['delivered', 'shipped'])
            ->doesntHave('documents')
            ->take(15)
            ->get();

        if ($subOrders->isEmpty()) {
            $this->command->info('ℹ️ No eligible sub-orders for documents');
            return;
        }

        $created = 0;

        DB::transaction(function () use ($subOrders, &$created) {
            foreach ($subOrders as $subOrder) {
                $order = $subOrder->order;
                if (!$order) continue;

                // Invoice document
                OrderDocument::create([
                    'order_id'      => $order->id,
                    'sub_order_id'  => $subOrder->id,
                    'type'          => 'invoice',
                    'file_name'     => "invoice-{$subOrder->sub_order_number}.pdf",
                    'file_url'      => "https://placehold.co/800x1000/4f46e5/ffffff?text=Invoice+" . urlencode($subOrder->sub_order_number),
                    'file_size'     => rand(50000, 250000),
                    'generated_by'  => 'system',
                    'notes'         => "فاتورة الطلب الفرعي {$subOrder->sub_order_number}",
                ]);

                // Delivery note
                if ($subOrder->status === 'delivered') {
                    OrderDocument::create([
                        'order_id'      => $order->id,
                        'sub_order_id'  => $subOrder->id,
                        'type'          => 'delivery_note',
                        'file_name'     => "delivery-note-{$subOrder->sub_order_number}.pdf",
                        'file_url'      => "https://placehold.co/800x1000/10b981/ffffff?text=Delivery+" . urlencode($subOrder->sub_order_number),
                        'file_size'     => rand(30000, 150000),
                        'generated_by'  => 'system',
                        'notes'         => 'إشعار تسليم',
                    ]);
                }

                $created += 1 + ($subOrder->status === 'delivered' ? 1 : 0);
            }
        });

        $this->command->info('');
        $this->command->info("✅ Order documents: {$created} new, " . OrderDocument::count() . " total");
    }
}