<?php

namespace Database\Seeders;

use App\Models\ShippingCarrier;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\ShipmentTrackingEvent;
use App\Models\SubOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentSeeder extends Seeder
{
    /**
     * إنشاء شحنة لكل SubOrder ليس له شحنة
     */
    public function run(): void
    {
        $subOrders = SubOrder::doesntHave('shipments')->get();

        if ($subOrders->isEmpty()) {
            $this->command->info('ℹ️ All sub-orders already have shipments');
            return;
        }

        $carrier = ShippingCarrier::where('code', 'manual')->first()
            ?? ShippingCarrier::where('is_active', true)->first();

        $created = 0;

        DB::transaction(function () use ($subOrders, $carrier, &$created) {
            foreach ($subOrders as $subOrder) {
                $order = $subOrder->order;
                if (!$order) continue;

                $snapshot = $order->shipping_address_snapshot ?? [];

                // ═══════════════════════════════════════════════════════
                // 1) Create shipment
                // ═══════════════════════════════════════════════════════
                $shipment = Shipment::create([
                    'sub_order_id'              => $subOrder->id,
                    'order_id'                  => $order->id,
                    'branch_id'                 => $subOrder->branch_id,
                    'carrier_id'                => $carrier?->id,
                    'shipment_number'           => 'SH-' . date('Y') . '-' . strtoupper(Str::random(6)),
                    'tracking_number'           => null,
                    'tracking_url'              => null,
                    'shipping_label_url'        => null,
                    'shipping_method_name'      => 'شحن قياسي',
                    'shipping_cost'             => $subOrder->shipping_total,
                    'shipping_address_snapshot' => $snapshot,
                    'total_weight_kg'           => 1.5,
                    'total_volume_m3'           => 0.01,
                    'package_count'             => 1,
                    'status'                    => $subOrder->status === 'confirmed' ? 'pending' : 'pending',
                    'notes'                     => null,
                    'delivery_notes'            => null,
                    'estimated_delivery_date'   => now()->addDays(3),
                ]);

                // ═══════════════════════════════════════════════════════
                // 2) Shipment items (from sub-order items)
                // ═══════════════════════════════════════════════════════
                foreach ($subOrder->items as $orderItem) {
                    ShipmentItem::create([
                        'shipment_id'   => $shipment->id,
                        'order_item_id' => $orderItem->id,
                        'quantity'      => $orderItem->quantity,
                    ]);
                }

                // ═══════════════════════════════════════════════════════
                // 3) Initial tracking event
                // ═══════════════════════════════════════════════════════
                ShipmentTrackingEvent::create([
                    'shipment_id'     => $shipment->id,
                    'status'          => 'pending',
                    'description'     => 'تم إنشاء الشحنة بانتظار التجهيز',
                    'location'        => $snapshot['city'] ?? 'الرياض',
                    'city'            => $snapshot['city'] ?? null,
                    'country'         => $snapshot['country'] ?? 'السعودية',
                    'event_timestamp' => now(),
                    'source'          => 'manual',
                    'raw_data'        => null,
                ]);

                // ═══════════════════════════════════════════════════════
                // 4) Link sub-order to shipment
                // ═══════════════════════════════════════════════════════
                $subOrder->update([
                    'shipping_company' => $carrier?->display_name ?? 'شحن يدوي',
                ]);

                $created++;
            }
        });

        $this->command->info('✅ Shipments: ' . Shipment::count() . " ({$created} new)");
        $this->command->info('✅ Shipment items: ' . ShipmentItem::count());
        $this->command->info('✅ Tracking events: ' . ShipmentTrackingEvent::count());
    }
}