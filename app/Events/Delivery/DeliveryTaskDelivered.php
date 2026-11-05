<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: تسليم المهمة بنجاح
 *
 * يُطلق من: DeliveryTaskService::markDelivered
 *
 * Listeners المسجّلة:
 *  - NotifyCustomerOnTaskDelivered  → يُشعر العميل
 *  - SyncSubOrderOnDelivery         → يحدّث SubOrder (Stage 15)
 *  - CreditCommissionOnDelivered    → يحسب ويودع العمولة
 *  - LogDeliveryTaskEvents          → يسجّل في laravel.log
 *
 * ⚠️ مهم: هذا الحدث هو "نقطة التزامن" الرئيسية بين المراحل.
 *         كل تكامل المرحلة 18 مع المراحل 15/16/22 يمر من هنا.
 */
class DeliveryTaskDelivered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DeliveryTask $task,
        public readonly ?array $proof = null,
    ) {}

    /**
     * التحقق من وجود إثبات التسليم.
     */
    public function hasProof(): bool
    {
        return $this->proof !== null;
    }

    /**
     * الحصول على المندوب.
     */
    public function getAgent(): ?\App\Models\DeliveryAgent
    {
        return $this->task->agent;
    }

    /**
     * الحصول على الطلب الأصلي.
     */
    public function getOrder(): ?\App\Models\Order
    {
        return $this->task->order;
    }

    /**
     * الحصول على وقت التسليم بالدقائق من الاستلام.
     */
    public function getDeliveryDurationMinutes(): ?int
    {
        if (!$this->task->picked_up_at || !$this->task->delivered_at) {
            return null;
        }

        return $this->task->picked_up_at->diffInMinutes($this->task->delivered_at);
    }
}