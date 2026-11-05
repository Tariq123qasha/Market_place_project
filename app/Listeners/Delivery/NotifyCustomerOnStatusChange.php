<?php

namespace App\Listeners\Delivery;

use App\Enums\Delivery\TaskStatus;
use App\Events\Delivery\DeliveryTaskStatusChanged;
use Illuminate\Support\Facades\Log;

class NotifyCustomerOnStatusChange
{
    /**
     * الحالات التي نُشعر بها العميل.
     */
    protected array $notifyStatuses = [
        'accepted',
        'heading_to_warehouse',
        'at_warehouse',
        'picked_up',
        'heading_to_customer',
        'arrived_at_customer',
        'delivered',
        'failed',
        'postponed',
        'returned_to_origin',
    ];

   public function handle(DeliveryTaskStatusChanged $event): void
{
    if (!$event->isStatusChange()) return;
    if (!in_array($event->newStatus, $this->notifyStatuses, true)) return;

    $task = $event->task;
    $customerUser = $task->customer?->user;

    if (!$customerUser) return;

    // ✅ حماية من التكرار
    $cacheKey = "notify_customer:task:{$task->id}:status:{$event->newStatus}";
    if (\Cache::has($cacheKey)) return;

    try {
        $customerUser->notify(
            new \App\Notifications\Delivery\DeliveryTaskStatusUpdatedNotification(
                $task,
                $event->newStatus,
                $event->comment,
                'customer',
            )
        );

        \Cache::put($cacheKey, true, now()->addMinutes(5));

        Log::info('Customer notified of status change', [
            'task_id'    => $task->id,
            'new_status' => $event->newStatus,
        ]);
    } catch (\Throwable $e) {
        Log::warning('Customer status notification failed', [
            'task_id' => $task->id,
            'error'   => $e->getMessage(),
        ]);
    }
}
}