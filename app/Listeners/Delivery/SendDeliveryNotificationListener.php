<?php

namespace App\Listeners\Delivery;

use App\Enums\Delivery\TaskStatus;
use App\Events\Delivery\DeliveryTaskStatusChanged;
use App\Notifications\Delivery\OrderDeliveredNotification;
use App\Notifications\Delivery\OrderOnTheWayNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendDeliveryNotificationListener implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;
    public int $timeout = 30;

    public function handle(DeliveryTaskStatusChanged $event): void
    {
        $task = $event->task;
        $newStatus = $event->newStatus;
        $customerUser = $task->customer?->user;

        if (!$customerUser) {
            return;
        }

        try {
            match ($newStatus) {
                TaskStatus::ACCEPTED->value      => $this->notifyOnTheWay($task, $customerUser),
                TaskStatus::DELIVERED->value     => $this->notifyDelivered($task, $customerUser),
                default                          => null,
            };
        } catch (\Throwable $e) {
            Log::warning('Failed to send delivery notification', [
                'task_id'    => $task->id,
                'new_status' => $newStatus,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    protected function notifyOnTheWay($task, $customerUser): void
    {
        // منع التكرار
        $key = "on_the_way_notified:task:{$task->id}";
        if (\Cache::has($key)) return;

        $customerUser->notify(new OrderOnTheWayNotification($task));
        \Cache::put($key, true, now()->addDay());

        Log::info('📲 "On the way" notification sent', [
            'task_id'     => $task->id,
            'customer_id' => $customerUser->id,
        ]);
    }

    protected function notifyDelivered($task, $customerUser): void
    {
        $key = "delivered_notified:task:{$task->id}";
        if (\Cache::has($key)) return;

        $customerUser->notify(new OrderDeliveredNotification($task));
        \Cache::put($key, true, now()->addYear());

        Log::info('📲 "Delivered" notification sent', [
            'task_id'     => $task->id,
            'customer_id' => $customerUser->id,
        ]);
    }
}