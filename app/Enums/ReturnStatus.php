<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case PENDING_REVIEW = 'pending_review';
    case AWAITING_RETURN = 'awaiting_return';
    case ITEM_SHIPPED_BACK = 'item_shipped_back';
    case ITEM_RECEIVED = 'item_received';
    case INSPECTING = 'inspecting';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case REFUNDED = 'refunded';
    case REPLACED = 'replaced';
    case CANCELLED = 'cancelled';
    case ESCALATED = 'escalated';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match($this) {
            self::PENDING_REVIEW => 'قيد المراجعة',
            self::AWAITING_RETURN => 'بانتظار استلام المنتج',
            self::ITEM_SHIPPED_BACK => 'تم شحن المنتج من العميل',
            self::ITEM_RECEIVED => 'تم استلام المنتج',
            self::INSPECTING => 'جاري الفحص',
            self::APPROVED => 'مقبول',
            self::REJECTED => 'مرفوض',
            self::REFUNDED => 'تم الاسترداد',
            self::REPLACED => 'تم الاستبدال',
            self::CANCELLED => 'ملغي',
            self::ESCALATED => 'متصاعد للمشرف',
            self::COMPLETED => 'مكتمل',
        };
    }
}