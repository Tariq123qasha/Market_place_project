<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskCreated;
use App\Jobs\Delivery\AutoAssignDeliveryTaskJob;
use Illuminate\Support\Facades\Log;

class NotifyAvailableAgentsOnCreated
{
    public function handle(DeliveryTaskCreated $event): void
    {
        try {
            // إطلاق Job الإسناد التلقائي في Queue
            AutoAssignDeliveryTaskJob::dispatch($event->task->id)
                ->onQueue('delivery-assignment')
                ->delay(now()->addSeconds(2));
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch auto-assign job', [
                'task_id' => $event->task->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}