<?php

namespace App\Jobs\Delivery;

use App\Enums\Delivery\TaskStatus;
use App\Models\DeliveryTask;
use App\Services\Delivery\AssignmentEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * AutoAssignDeliveryTaskJob — إسناد تلقائي في الخلفية.
 *
 * يُستدعى من:
 *  - DeliveryTaskCreated listener
 *  - ExpireDeliveryOffersJob (عند انتهاء عرض)
 *  - Reject handling
 *
 * SLA: ≤ 30 ثانية من الإنشاء.
 */
class AutoAssignDeliveryTaskJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;
    public int $timeout = 25;

    public function __construct(
        public int $taskId,
    ) {
        $this->onQueue('delivery-assignment');
    }

    public function handle(AssignmentEngine $engine): void
{
    // ═══════════════════════════════════════════════════════════════
    // ✅ Guard: تحقق مباشرة من Settings (بدون Cache)
    // ═══════════════════════════════════════════════════════════════
    $autoAssignEnabled = (bool) app(\App\Settings\DeliverySettings::class)
        ->auto_assign_enabled;

    if (!$autoAssignEnabled) {
        \Log::info('AutoAssignJob: الإسناد التلقائي معطّل — تخطي', [
            'task_id' => $this->taskId,
        ]);
        return;
    }

    $task = DeliveryTask::find($this->taskId);

    if (!$task) {
        \Log::info('AutoAssign: task not found', ['task_id' => $this->taskId]);
        return;
    }

    // لا نسند مهام منتهية أو مُسندة
    if ($task->status->isTerminal() || $task->agent_id) {
        return;
    }

    // لا نتدخل في عرض قائم ساري
    if ($task->status === TaskStatus::OFFERED_TO_AGENT
        && $task->current_offer_expires_at
        && $task->current_offer_expires_at->isFuture()
    ) {
        return;
    }

    try {
        $agent = $engine->autoAssign($task);

        \Log::info('AutoAssign completed', [
            'task_id' => $task->id,
            'agent_id' => $agent?->id,
            'success' => $agent !== null,
        ]);
    } catch (\Throwable $e) {
        \Log::error('AutoAssign failed', [
            'task_id' => $task->id,
            'error' => $e->getMessage(),
        ]);
        throw $e;
    }
}

    public function failed(\Throwable $e): void
    {
        Log::error('AutoAssignDeliveryTaskJob permanently failed', [
            'task_id' => $this->taskId,
            'error' => $e->getMessage(),
        ]);

        // إشعار الإدارة
        try {
            $task = DeliveryTask::find($this->taskId);
            $task?->update([
                'admin_notes' => ($task->admin_notes ?? '') .
                    "\n⚠️ فشل الإسناد التلقائي: {$e->getMessage()}",
            ]);
        } catch (\Throwable $ex) {
            // تجاهل
        }
    }
}