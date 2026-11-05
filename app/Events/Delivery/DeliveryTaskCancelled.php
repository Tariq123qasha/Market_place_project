<?php

namespace App\Events\Delivery;

use App\Models\DeliveryTask;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: إلغاء مهمة توصيل
 *
 * يُطلق من:
 *  - DeliveryTaskService::cancel        → cancelledBy = 'admin'
 *  - OrderService::cancelOrder          → cancelledBy = 'customer'
 *  - OrderService::handleBranchCancellation → cancelledBy = 'branch'
 *
 * Listeners المسجّلة:
 *  - NotifyAgentOnTaskCancelled → يُشعر المندوب (إذا كان مُسنداً)
 *  - LogDeliveryTaskEvents      → يسجّل في laravel.log
 *
 * ⚠️ مهم: هذا الحدث يربط مع:
 *  - OrderService::cancelOrder (العميل يُلغي)
 *  - OrderService::handleBranchCancellation (الفرع يُلغي)
 */
class DeliveryTaskCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DeliveryTask $task,
        public readonly string $reason,
        public readonly string $cancelledBy = 'system',
    ) {}

    /**
     * التحقق من أن العميل هو من ألغى.
     */
    public function cancelledByCustomer(): bool
    {
        return $this->cancelledBy === 'customer';
    }

    /**
     * التحقق من أن الفرع هو من ألغى.
     */
    public function cancelledByBranch(): bool
    {
        return $this->cancelledBy === 'branch';
    }

    /**
     * التحقق من أن الإدارة هي من ألغت.
     */
    public function cancelledByAdmin(): bool
    {
        return $this->cancelledBy === 'admin';
    }

    /**
     * التحقق من أن النظام ألغى تلقائياً.
     */
    public function cancelledBySystem(): bool
    {
        return $this->cancelledBy === 'system';
    }

    /**
     * الحصول على المندوب (إذا كان مُسنداً قبل الإلغاء).
     */
    public function getAgent(): ?\App\Models\DeliveryAgent
    {
        return $this->task->agent;
    }
}