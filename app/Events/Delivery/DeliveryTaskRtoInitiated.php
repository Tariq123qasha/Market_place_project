<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: بدء إرجاع المهمة للمستودع (RTO)
 *
 * يُطلق من: DeliveryRtoService::initiate
 *
 * Listeners المسجّلة:
 *  - ProcessRtoOnInitiated → يُشعر الإدارة
 *  - LogDeliveryTaskEvents → يسجّل في laravel.log
 *
 * سلوك مصاحب في DeliveryRtoService::initiate:
 *  - تحديث حالة المهمة إلى RETURNED_TO_ORIGIN
 *  - تعويض المندوب (نصف العمولة)
 *  - is_rto = true
 */
class DeliveryTaskRtoInitiated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DeliveryTask $task,
        public readonly int $rtoId,
    ) {}

    /**
     * الحصول على سجل RTO.
     */
    public function getRto(): ?\App\Models\DeliveryRto
    {
        return \App\Models\DeliveryRto::find($this->rtoId);
    }

    /**
     * الحصول على المندوب.
     */
    public function getAgent(): ?\App\Models\DeliveryAgent
    {
        return $this->task->agent;
    }

    /**
     * الحصول على سبب RTO بشكل مقروء.
     */
    public function getReasonLabel(): string
    {
        return $this->getRto()?->reason?->label() ?? 'غير محدد';
    }
}