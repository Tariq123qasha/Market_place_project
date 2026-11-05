<?php

namespace App\Jobs\Delivery;

use App\Enums\Delivery\TaskStatus;
use App\Models\DeliveryTask;
use App\Models\User;
use App\Notifications\Delivery\DeliveryTaskEscalatedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EscalateUnassignedTasksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 90;

    /**
     * فترة التهدئة بين التصعيدات لنفس المهمة (بالدقائق).
     */
    protected int $cooldownMinutes = 30;

    /**
     * حد التصعيدات قبل إيقاف التكرار.
     */
    protected int $maxEscalations = 5;
public function handle(): void
{
    $threshold  = config('delivery.max_rejections_before_escalation', 5);
    $ageMinutes = 30;
$stuckTasks = DeliveryTask::query()
    ->where('status', TaskStatus::PENDING_ASSIGNMENT->value)
    ->whereNull('agent_id')
    ->where(function ($q) use ($threshold, $ageMinutes) {
        $q->where('rejection_count', '>=', $threshold)
          ->orWhere('created_at', '<', now()->subMinutes($ageMinutes));
    })
    // ✅ cooldown: لم يُصعَّد خلال 30 دقيقة
    ->where(function ($q) {
        $q->whereNull('escalated_at')
          ->orWhere('escalated_at', '<', now()->subMinutes($this->cooldownMinutes));
    })
    // ✅ maxEscalations: لم يتجاوز 5 مرات
    ->where(function ($q) {
        $q->whereNull('escalation_count')
          ->orWhere('escalation_count', '<', $this->maxEscalations);
    })
    ->limit(50)
    ->get();

    if ($stuckTasks->isEmpty()) {
        return;
    }

    Log::info('EscalateUnassignedTasks: بدء التصعيد', [
        'count' => $stuckTasks->count(),
    ]);

    $admins = User::whereIn('user_type', ['super_admin', 'admin'])->get();

    if ($admins->isEmpty()) {
        Log::warning('EscalateUnassignedTasks: لا يوجد مدراء');
        return;
    }

    $escalatedCount = 0;
    $failedCount = 0;

    foreach ($stuckTasks as $task) {
        try {
            $reasons = [];

            if ($task->rejection_count >= $threshold) {
                $reasons[] = "رُفضت {$task->rejection_count} مرات";
            }

            if ($task->created_at->diffInMinutes(now()) >= $ageMinutes) {
                $age = (int) $task->created_at->diffInMinutes(now());
                $reasons[] = "عالقة منذ {$age} دقيقة";
            }

            $reason = implode(' + ', $reasons) ?: 'تحتاج إسناد يدوي';

            // ✅ استخدم دالة escalate() من الـ Model
            if (!$task->escalate($reason, $this->maxEscalations)) {
                continue; // تخطّاها — لا تستوفي الشروط
            }

            // ═══ إشعار المدراء ═══
            foreach ($admins as $admin) {
                try {
                    $admin->notify(new DeliveryTaskEscalatedNotification($task));
                } catch (\Throwable $e) {
                    Log::warning('Admin notification failed', [
                        'admin_id' => $admin->id,
                        'task_id'  => $task->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }

            $escalatedCount++;

            Log::warning('⚠️ [ESCALATE] مهمة مُصعَّدة', [
                'task_id'          => $task->id,
                'task_number'      => $task->task_number,
                'escalation_count' => $task->escalation_count,   // ✅ الآن صحيح
                'reason'           => $reason,
                'city'             => data_get($task->delivery_address_snapshot, 'city'),
            ]);

        } catch (\Throwable $e) {
            $failedCount++;

            Log::error('Escalate failed', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    Log::info('EscalateUnassignedTasks: اكتمل', [
        'total'     => $stuckTasks->count(),
        'escalated' => $escalatedCount,
        'failed'    => $failedCount,
    ]);
}
}