<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskRtoInitiated;
use App\Notifications\Delivery\DeliveryRtoInitiatedNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class ProcessRtoOnInitiated
{
    public function handle(DeliveryTaskRtoInitiated $event): void
    {
        $task = $event->task;

        try {
            // إشعار الإدارة
            User::whereIn('user_type', ['super_admin', 'admin'])
                ->each(function ($admin) use ($task) {
                    $admin->notify(new DeliveryRtoInitiatedNotification(
                        $task,
                        $task->rto?->reason?->label() ?? 'غير محدد',
                    ));
                });
        } catch (\Throwable $e) {
            Log::warning('RTO listener failed', [
                'task_id' => $task->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}