<?php

namespace App\Listeners;

use App\Events\ShipmentStatusChanged;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class ShipmentInventoryListener implements ShouldQueue
{
    /**
     * عند تغيير حالة الشحنة، قد نحتاج إلى خصم أو إعادة المخزون.
     */
    public function handle(ShipmentStatusChanged $event): void
    {
        $shipment = $event->shipment;
        $newStatus = $event->newStatus;

        // عند إنشاء البوليصة أو استلام شركة الشحن، يتم الخصم النهائي
        if (in_array($newStatus, ['label_created', 'picked_up'])) {
            $this->deductInventory($shipment);
        }

        // عند الإرجاع، نعيد المخزون
        if ($newStatus === 'returned') {
            $this->restoreInventory($shipment);
        }
    }

    private function deductInventory(Shipment $shipment): void
    {
        // في الوضع الحالي، الخصم النهائي يتم في مرحلة الدفع.
        // لكن يمكن هنا إضافة منطق إضافي إذا لزم الأمر.
        Log::info('Inventory deduction for shipment', [
            'shipment_id' => $shipment->id,
        ]);
    }

    private function restoreInventory(Shipment $shipment): void
    {
        foreach ($shipment->items as $shipmentItem) {
            $orderItem = $shipmentItem->orderItem;
            if ($orderItem && $orderItem->variant) {
                $orderItem->variant->increment('quantity', $shipmentItem->quantity);
                Log::info('Inventory restored for variant', [
                    'variant_id' => $orderItem->variant->id,
                    'quantity' => $shipmentItem->quantity,
                ]);
            }
        }
    }
}