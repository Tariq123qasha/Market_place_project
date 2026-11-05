<?php

namespace App\Listeners;

use App\Events\Delivery\DeliveryTaskStatusChanged;
use App\Notifications\Delivery\DeliveryTaskStatusUpdatedNotification;
use Illuminate\Support\Facades\Log;

/**
 * ✅ يُشعر الفرع (المستخدم المرتبط بالفرع) بكل تحديث حالة.
 *
 * الحدث: DeliveryTaskStatusChanged
 * القنوات: database (يمكن إضافة SMS/Email لاحقاً)
 */
class NotifyBranchAboutExpiredFeature
{
    /**
     * الحالات التي نُشعر بها الفرع.
     * نستثني: pending_assignment, offered_to_agent (لا تهم الفرع بعد)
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
        'cancelled',
    ];

    public function handle(DeliveryTaskStatusChanged $event): void
    {
        // ═══════════════════════════════════════════════════════════════
        // 1. تحقق من أن الحالة الجديدة تستحق الإشعار
        // ═══════════════════════════════════════════════════════════════
        if (!$event->isStatusChange()) return;
        if (!in_array($event->newStatus, $this->notifyStatuses, true)) return;

        $task = $event->task;
        $branchUser = $task->branch?->user;

        if (!$branchUser) {
            Log::warning('Branch user not found for status notification', [
                'task_id'   => $task->id,
                'branch_id' => $task->branch_id,
            ]);
            return;
        }

        // ═══════════════════════════════════════════════════════════════
        // 2. حماية من التكرار (cache 5 دقائق)
        // ═══════════════════════════════════════════════════════════════
        $cacheKey = "notify_branch:task:{$task->id}:status:{$event->newStatus}";

        if (\Cache::has($cacheKey)) {
            Log::info('Branch status notification skipped — duplicate', [
                'task_id'    => $task->id,
                'new_status' => $event->newStatus,
            ]);
            return;
        }

        try {
            $branchUser->notify(
                new DeliveryTaskStatusUpdatedNotification(
                    $task,
                    $event->newStatus,
                    $event->comment,
                    'branch',   // ✅ نفس notification لكن بـ role مختلف
                )
            );

            \Cache::put($cacheKey, true, now()->addMinutes(5));

            Log::info('✅ Branch notified of status change', [
                'task_id'    => $task->id,
                'branch_id'  => $task->branch_id,
                'user_id'    => $branchUser->id,
                'new_status' => $event->newStatus,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Branch status notification failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}