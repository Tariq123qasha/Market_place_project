<?php
// app/Console/Commands/SyncShipmentTracking.php

namespace App\Console\Commands;

use App\Models\Shipment;
use App\Services\ShippingService;
use Illuminate\Console\Command;

class SyncShipmentTracking extends Command
{
    protected $signature = 'shipments:sync-tracking';
    protected $description = 'مزامنة تتبع الشحنات النشطة من شركات الشحن';

    public function handle(ShippingService $shippingService): int
    {
        $shipments = Shipment::active()->get();

        foreach ($shipments as $shipment) {
            try {
                $shippingService->syncTrackingFromCarrier($shipment);
                $this->info("تم تحديث الشحنة {$shipment->shipment_number}");
            } catch (\Exception $e) {
                $this->error("فشل تحديث {$shipment->shipment_number}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}