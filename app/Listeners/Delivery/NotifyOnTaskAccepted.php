<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskAccepted;
use App\Notifications\Delivery\DeliveryTaskStatusUpdatedNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ✅ يُشعر العميل والفرع بقبول المهمة.
 *
 * الحدث: DeliveryTaskAccepted
 */
class NotifyOnTaskAccepted
{
    public function handle(DeliveryTaskAccepted $event): void
    {
        $task = $event->task;

        // ═══════════════════════════════════════════════════════════════
        // 1. إشعار العميل
        // ═══════════════════════════════════════════════════════════════
        try {
            $customerUser = $task->customer?->user;

            if ($customerUser) {
                $cacheKey = "notify_customer:task:{$task->id}:status:accepted";

                if (!Cache::has($cacheKey)) {
                    $customerUser->notify(
                        new DeliveryTaskStatusUpdatedNotification(
                            $task,
                            'accepted',
                            'تم قبول طلبك — المندوب في الطريق',
                            'customer',
                        )
                    );

                    Cache::put($cacheKey, true, now()->addMinutes(5));

                    Log::info('✅ Customer notified of accepted task', [
                        'task_id' => $task->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Customer accept notification failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);
        }

        // ═══════════════════════════════════════════════════════════════
        // 2. إشعار الفرع
        // ═══════════════════════════════════════════════════════════════
        try {
            $branchUser = $task->branch?->user;

            if ($branchUser) {
                $cacheKey = "notify_branch:task:{$task->id}:status:accepted";

                if (!Cache::has($cacheKey)) {
                    $branchUser->notify(
                        new DeliveryTaskStatusUpdatedNotification(
                            $task,
                            'accepted',
                            'تم قبول المهمة من قبل المندوب',
                            'branch',
                        )
                    );

                    Cache::put($cacheKey, true, now()->addMinutes(5));

                    Log::info('✅ Branch notified of accepted task', [
                        'task_id' => $task->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Branch accept notification failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}