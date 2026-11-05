<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskDelivered;
use App\Notifications\Delivery\DeliveryTaskDeliveredNotification;
use Illuminate\Support\Facades\Log;

class NotifyCustomerOnTaskDelivered
{
    public function handle(DeliveryTaskDelivered $event): void
    {
        try {
            $event->task->customer?->user?->notify(
                new DeliveryTaskDeliveredNotification($event->task),
            );
        } catch (\Throwable $e) {
            Log::warning('Notify customer on delivered failed', [
                'task_id' => $event->task->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}