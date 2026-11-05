<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: فشل تسليم المهمة
 *
 * يُطلق من: DeliveryTaskService::markFailed
 *
 * Listeners المسجّلة:
 *  - LogDeliveryTaskEvents → يسجّل في laravel.log
 *
 * سلوك تلقائي مصاحب:
 *  - إذا وصل attempt_count للحد الأقصى (3) → DeliveryRtoService::initiate
 *    يبدأ تلقائياً في نهاية markFailed (ليس عبر listener).
 */
class DeliveryTaskFailed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DeliveryTask $task,
        public readonly string $reason,
    ) {}

    /**
     * هل هذه المحاولة الأخيرة (قبل RTO)؟
     */
    public function isFinalAttempt(): bool
    {
        $maxAttempts = config('delivery.max_attempts', 3);
        return $this->task->attempt_count >= $maxAttempts;
    }

    /**
     * الحصول على عدد المحاولات المتبقية.
     */
    public function remainingAttempts(): int
    {
        $maxAttempts = config('delivery.max_attempts', 3);
        return max(0, $maxAttempts - $this->task->attempt_count);
    }

    /**
     * الحصول على المندوب.
     */
    public function getAgent(): ?\App\Models\DeliveryAgent
    {
        return $this->task->agent;
    }
}