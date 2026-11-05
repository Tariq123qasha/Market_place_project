<?php

namespace App\Jobs\Delivery;

use App\Enums\Delivery\TaskStatus;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskLog;
use App\Settings\DeliverySettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ExpireDeliveryOffersJob — إنهاء العروض المنتهية.
 *
 * يُشغّل كل دقيقة عبر Schedule.
 *
 * المنطق:
 *  1. جلب العروض التي انتهت مهلتها (current_offer_expires_at < now())
 *  2. تحديث حالتها إلى expired_offer
 *  3. تسجيل الحدث في DeliveryTaskLog
 *  4. ✅ إذا كان الإسناد التلقائي مُفعَّلاً → إعادة الإسناد
 *     ❌ إذا كان مُعطَّلاً → تخطي الإسناد (التصعيد للإدارة)
 */
class ExpireDeliveryOffersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;
    public int $tries = 1;

    /**
     * Batch size لتفادي تحميل عدد كبير في الذاكرة.
     */
    protected int $batchSize = 100;

    public function handle(): void
    {
        // ═══════════════════════════════════════════════════════════════
        // ✅ Guard: تحقق مباشرة من DeliverySettings (بدون cache)
        // ═══════════════════════════════════════════════════════════════
        $autoAssignEnabled = (bool) app(DeliverySettings::class)->auto_assign_enabled;

        // ═══════════════════════════════════════════════════════════════
        // 1. جلب العروض المنتهية
        // ═══════════════════════════════════════════════════════════════
        $expired = DeliveryTask::query()
            ->where('status', TaskStatus::OFFERED_TO_AGENT->value)
            ->whereNotNull('current_offer_expires_at')
            ->where('current_offer_expires_at', '<', now())
            ->orderBy('current_offer_expires_at')
            ->limit($this->batchSize)
            ->get();

        if ($expired->isEmpty()) {
            return;
        }

        Log::info('ExpireDeliveryOffers: بدء المعالجة', [
            'count'               => $expired->count(),
            'auto_assign_enabled' => $autoAssignEnabled,
        ]);

        // ═══════════════════════════════════════════════════════════════
        // 2. معالجة كل مهمة
        // ═══════════════════════════════════════════════════════════════
        $expiredCount   = 0;
        $failedCount    = 0;
        $reassignedCount = 0;

        foreach ($expired as $task) {
            try {
                DB::transaction(function () use ($task, $autoAssignEnabled, &$reassignedCount) {

                    $offeredAgentId = $task->current_offered_agent_id;
                    $taskId         = $task->id;
                    $taskNumber     = $task->task_number;

                    // ═══════════════════════════════════════════════════
                    // 2.1 تحديث الحالة
                    // ═══════════════════════════════════════════════════
                    $task->update([
                        'status'                   => TaskStatus::EXPIRED_OFFER->value,
                        'current_offered_agent_id' => null,
                        'current_offer_expires_at' => null,
                    ]);

                    // ═══════════════════════════════════════════════════
                    // 2.2 تسجيل الحدث
                    // ═══════════════════════════════════════════════════
                    DeliveryTaskLog::create([
                        'task_id'      => $taskId,
                        'old_status'   => TaskStatus::OFFERED_TO_AGENT->value,
                        'new_status'   => TaskStatus::EXPIRED_OFFER->value,
                        'changer_type' => 'system',
                        'comment'      => "انتهت مهلة العرض للمندوب #{$offeredAgentId}",
                        'metadata'     => [
                            'expired_agent_id' => $offeredAgentId,
                            'auto_assign'      => $autoAssignEnabled,
                        ],
                        'created_at'   => now(),
                    ]);

                    // ═══════════════════════════════════════════════════
                    // 2.3 ✅ إعادة الإسناد (فقط إذا كان مُفعَّلاً)
                    // ═══════════════════════════════════════════════════
                    if ($autoAssignEnabled) {
                        AutoAssignDeliveryTaskJob::dispatch($taskId)
                            ->onQueue('delivery-assignment');

                        $reassignedCount++;

                        Log::info('ExpireOffers: أُعيد إطلاق الإسناد', [
                            'task_id'     => $taskId,
                            'task_number' => $taskNumber,
                        ]);
                    } else {
                        Log::info('ExpireOffers: الإسناد معطّل — لن يُعاد الإسناد', [
                            'task_id'     => $taskId,
                            'task_number' => $taskNumber,
                            'note'        => 'المهمة بحاجة إلى إسناد يدوي من الإدارة',
                        ]);
                    }
                });

                $expiredCount++;

            } catch (\Throwable $e) {
                $failedCount++;

                Log::error('ExpireDeliveryOffers: فشل معالجة مهمة', [
                    'task_id' => $task->id,
                    'error'   => $e->getMessage(),
                    'trace'   => $e->getTraceAsString(),
                ]);
            }
        }

        // ═══════════════════════════════════════════════════════════════
        // 3. الملخص النهائي
        // ═══════════════════════════════════════════════════════════════
        Log::info('ExpireDeliveryOffers: اكتملت المعالجة', [
            'total'              => $expired->count(),
            'expired'            => $expiredCount,
            'failed'             => $failedCount,
            'reassigned'         => $reassignedCount,
            'auto_assign_enabled'=> $autoAssignEnabled,
        ]);

        // ═══════════════════════════════════════════════════════════════
        // 4. ✅ إذا بقي أكثر من batch — أعد تشغيل الـ Job
        // ═══════════════════════════════════════════════════════════════
        if ($expired->count() >= $this->batchSize) {
            self::dispatch()->onQueue('delivery-assignment');
        }
    }

    /**
     * في حال الفشل النهائي.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ExpireDeliveryOffersJob فشل نهائياً', [
            'error' => $exception->getMessage(),
        ]);
    }
}