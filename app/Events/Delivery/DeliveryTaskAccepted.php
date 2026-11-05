<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: قبول المندوب للمهمة
 *
 * يُطلق من: DeliveryTaskService::accept
 *
 * Listeners المسجّلة:
 *  - LogDeliveryTaskEvents → يسجّل في laravel.log
 *
 * ملاحظة: لا يوجد listener مخصص حالياً، لكن الحدث متاح
 *         للتوسع المستقبلي (مثل: إشعار العميل أن المندوب قَبِل).
 */
class DeliveryTaskAccepted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DeliveryTask $task,
    ) {}

    /**
     * الحصول على المندوب الذي قبل المهمة.
     */
    public function getAgent(): ?\App\Models\DeliveryAgent
    {
        return $this->task->agent;
    }
}