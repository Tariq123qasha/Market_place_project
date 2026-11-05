<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskAssigned;
use App\Notifications\Delivery\DeliveryTaskAssignedNotification;
use Illuminate\Support\Facades\Log;

class NotifyAgentOnTaskAssigned
{
    public function handle(DeliveryTaskAssigned $event): void
    {
        try {
            $agent = $event->task->agent;
            $agent?->user?->notify(
                new DeliveryTaskAssignedNotification($event->task, $event->method),
            );
        } catch (\Throwable $e) {
            Log::warning('Notify agent on assign failed', [
                'task_id' => $event->task->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}