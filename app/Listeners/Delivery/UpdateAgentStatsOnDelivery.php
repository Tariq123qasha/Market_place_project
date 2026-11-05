<?php

namespace App\Listeners\Delivery;

use App\Events\Delivery\DeliveryTaskDelivered;
use App\Services\Delivery\DeliveryAgentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ✅ تحديث إحصائيات المندوب عند التسليم.
 *
 * 🛡️ Idempotent — يستخدم Cache guard لمنع التحديث المزدوج.
 */
class UpdateAgentStatsOnDelivery
{
    public function __construct(
        protected DeliveryAgentService $agentService,
    ) {}

    public function handle(DeliveryTaskDelivered $event): void
    {
        $task  = $event->task;
        $agent = $task->agent;

        if (!$agent) {
            Log::warning('UpdateAgentStats: no agent', ['task_id' => $task->id]);
            return;
        }

        // ═══════════════════════════════════════════════════════════════
        // 🛡️ Idempotency Guard
        // ═══════════════════════════════════════════════════════════════
        $cacheKey = "agent_stats_updated:task:{$task->id}";

        // ✅ Cache::add يُرجع true فقط إذا كان المفتاح غير موجود (ذرّي)
        //   إذا أُرجع false → سبق أن نُفِّذ لهذه المهمة
        $isFirstExecution = Cache::add($cacheKey, true, now()->addHours(24));

        if (!$isFirstExecution) {
            Log::info('🛡️ Agent stats already updated for this task — skipped', [
                'task_id' => $task->id,
                'agent_id' => $agent->id,
            ]);
            return;
        }

        // ═══════════════════════════════════════════════════════════════
        // التحديث الفعلي
        // ═══════════════════════════════════════════════════════════════
        try {
            $this->agentService->recordSuccessfulDelivery($agent);

            Log::info('✅ Agent stats updated (first execution)', [
                'task_id' => $task->id,
                'agent_id' => $agent->id,
                'total_deliveries' => $agent->fresh()->total_deliveries,
            ]);
        } catch (\Throwable $e) {
            // ✅ في حالة الفشل، احذف الـ cache ليُمكن إعادة المحاولة
            Cache::forget($cacheKey);

            Log::error('❌ Failed to update agent stats', [
                'task_id' => $task->id,
                'error'   => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ]);
        }
    }
}