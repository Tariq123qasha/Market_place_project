<?php

namespace App\Listeners;

use App\Events\ShipmentCreated;
use App\Events\ShipmentStatusChanged;
use App\Events\ShipmentDelivered;
use App\Notifications\ShipmentShippedNotification;
use App\Notifications\ShipmentDeliveredNotification;
use App\Notifications\ShipmentStatusUpdatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class ShipmentNotificationListener implements ShouldQueue
{
    public $tries = 3;
    public $timeout = 60;

    public function handle($event): void
    {
        if ($event instanceof ShipmentCreated) {
            $this->handleShipmentCreated($event);
        } elseif ($event instanceof ShipmentStatusChanged) {
            $this->handleShipmentStatusChanged($event);
        } elseif ($event instanceof ShipmentDelivered) {
            $this->handleShipmentDelivered($event);
        }
    }

    protected function handleShipmentCreated(ShipmentCreated $event): void
    {
        $shipment = $event->shipment;
        $customerUser = $shipment->order->customer->user;

        try {
            $customerUser->notify(new ShipmentShippedNotification($shipment));
        } catch (\Exception $e) {
            Log::error('Failed to send shipment created notification', [
                'shipment_id' => $shipment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function handleShipmentStatusChanged(ShipmentStatusChanged $event): void
    {
        $shipment = $event->shipment;
        $customerUser = $shipment->order->customer->user;

        try {
            $customerUser->notify(new ShipmentStatusUpdatedNotification($shipment, $event->newStatus));
        } catch (\Exception $e) {
            Log::error('Failed to send shipment status notification', [
                'shipment_id' => $shipment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function handleShipmentDelivered(ShipmentDelivered $event): void
    {
        $shipment = $event->shipment;
        $customerUser = $shipment->order->customer->user;

        try {
            $customerUser->notify(new ShipmentDeliveredNotification($shipment));
        } catch (\Exception $e) {
            Log::error('Failed to send shipment delivered notification', [
                'shipment_id' => $shipment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}