<?php

namespace App\Enums\Delivery;

enum TaskStatus: string
{
    case PENDING_ASSIGNMENT    = 'pending_assignment';
    case OFFERED_TO_AGENT      = 'offered_to_agent';
    case ASSIGNED              = 'assigned';
    case ACCEPTED              = 'accepted';
    case REJECTED              = 'rejected';
    case EXPIRED_OFFER         = 'expired_offer';
    case HEADING_TO_WAREHOUSE  = 'heading_to_warehouse';
    case AT_WAREHOUSE          = 'at_warehouse';
    case PICKED_UP             = 'picked_up';
    case HEADING_TO_CUSTOMER   = 'heading_to_customer';
    case ARRIVED_AT_CUSTOMER   = 'arrived_at_customer';
    case DELIVERY_ATTEMPTED    = 'delivery_attempted';
    case DELIVERED             = 'delivered';
    case FAILED                = 'failed';
    case POSTPONED             = 'postponed';
    case RETURNED_TO_ORIGIN    = 'returned_to_origin';
    case CANCELLED             = 'cancelled';

    /* ============================================================
     |  Label
     ============================================================ */
    public function label(): string
    {
        return match ($this) {
            self::PENDING_ASSIGNMENT   => 'بانتظار الإسناد',
            self::OFFERED_TO_AGENT     => 'معروض على مندوب',
            self::ASSIGNED             => 'تم الإسناد',
            self::ACCEPTED             => 'مقبول',
            self::REJECTED             => 'مرفوض',
            self::EXPIRED_OFFER        => 'انتهى العرض',
            self::HEADING_TO_WAREHOUSE => 'في الطريق للمستودع',
            self::AT_WAREHOUSE         => 'في المستودع',
            self::PICKED_UP            => 'تم الاستلام',
            self::HEADING_TO_CUSTOMER  => 'في الطريق للعميل',
            self::ARRIVED_AT_CUSTOMER  => 'وصل للعميل',
            self::DELIVERY_ATTEMPTED   => 'محاولة توصيل',
            self::DELIVERED            => 'تم التسليم',
            self::FAILED               => 'فشل',
            self::POSTPONED            => 'مؤجل',
            self::RETURNED_TO_ORIGIN   => 'إرجاع للمستودع',
            self::CANCELLED            => 'ملغي',
        };
    }

    /* ============================================================
     |  Color  (اسم اللون فقط: red, green, blue, ...)
     ============================================================ */
    public function color(): string
    {
        return match ($this) {
            // ═══ محايد ═══
            self::PENDING_ASSIGNMENT   => 'gray',
            self::POSTPONED            => 'gray',

            // ═══ انتظار / عرض ═══
            self::OFFERED_TO_AGENT     => 'amber',
            self::EXPIRED_OFFER        => 'amber',

            // ═══ إسناد ═══
            self::ASSIGNED             => 'blue',
            self::ACCEPTED             => 'indigo',

            // ═══ رفض / فشل ═══
            self::REJECTED             => 'rose',
            self::FAILED               => 'rose',
            self::CANCELLED            => 'rose',

            // ═══ في الحركة ═══
            self::HEADING_TO_WAREHOUSE => 'sky',
            self::HEADING_TO_CUSTOMER  => 'sky',

            // ═══ في المكان ═══
            self::AT_WAREHOUSE         => 'cyan',
            self::PICKED_UP            => 'cyan',
            self::ARRIVED_AT_CUSTOMER  => 'cyan',

            // ═══ محاولة ═══
            self::DELIVERY_ATTEMPTED   => 'orange',

            // ═══ نهائي ✅ ═══
            self::DELIVERED            => 'emerald',
            self::RETURNED_TO_ORIGIN   => 'slate',
        };
    }

    /* ============================================================
     |  Badge Classes  (كلاسات Tailwind كاملة وجاهزة للاستخدام)
     |  ✅ مهم: لا تبنِ الكلاس ديناميكيًا في Blade
     |     لأن Tailwind purge سيتجاهلها في production.
     ============================================================ */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::PENDING_ASSIGNMENT,
            self::POSTPONED            => 'bg-gray-100 text-gray-700 ring-gray-200',

            self::OFFERED_TO_AGENT,
            self::EXPIRED_OFFER        => 'bg-amber-100 text-amber-700 ring-amber-200',

            self::ASSIGNED             => 'bg-blue-100 text-blue-700 ring-blue-200',
            self::ACCEPTED             => 'bg-indigo-100 text-indigo-700 ring-indigo-200',

            self::REJECTED,
            self::FAILED,
            self::CANCELLED            => 'bg-rose-100 text-rose-700 ring-rose-200',

            self::HEADING_TO_WAREHOUSE,
            self::HEADING_TO_CUSTOMER  => 'bg-sky-100 text-sky-700 ring-sky-200',

            self::AT_WAREHOUSE,
            self::PICKED_UP,
            self::ARRIVED_AT_CUSTOMER  => 'bg-cyan-100 text-cyan-700 ring-cyan-200',

            self::DELIVERY_ATTEMPTED   => 'bg-orange-100 text-orange-700 ring-orange-200',

            self::DELIVERED            => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
            self::RETURNED_TO_ORIGIN   => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    }

    /* ============================================================
     |  Icon  (اسم Heroicon اختياري)
     ============================================================ */
    public function icon(): string
    {
        return match ($this) {
            self::PENDING_ASSIGNMENT   => 'clock',
            self::OFFERED_TO_AGENT     => 'paper-airplane',
            self::ASSIGNED             => 'user-circle',
            self::ACCEPTED             => 'hand-thumb-up',
            self::REJECTED             => 'hand-thumb-down',
            self::EXPIRED_OFFER        => 'clock',
            self::HEADING_TO_WAREHOUSE => 'truck',
            self::AT_WAREHOUSE         => 'building-storefront',
            self::PICKED_UP            => 'archive-box-arrow-down',
            self::HEADING_TO_CUSTOMER  => 'truck',
            self::ARRIVED_AT_CUSTOMER  => 'map-pin',
            self::DELIVERY_ATTEMPTED   => 'arrow-path',
            self::DELIVERED            => 'check-circle',
            self::FAILED               => 'x-circle',
            self::POSTPONED            => 'pause-circle',
            self::RETURNED_TO_ORIGIN   => 'arrow-uturn-left',
            self::CANCELLED            => 'x-circle',
        };
    }

    /* ============================================================
     |  Helpers
     ============================================================ */
    public function isTerminal(): bool
    {
        return in_array($this, [
            self::DELIVERED,
            self::RETURNED_TO_ORIGIN,
            self::CANCELLED,
        ], true);
    }

    public function isActive(): bool
    {
        return !$this->isTerminal()
            && $this !== self::REJECTED
            && $this !== self::EXPIRED_OFFER;
    }

    /* ============================================================
     |  SubOrder mapping
     |
     |  ملاحظة: القيم يجب أن تتوافق مع OrderService::$allowedTransitions
     |   (pending, confirmed, processing, shipped, delivered, cancelled,
     |    returned, refunded, pending_payment, paid, ...)
     |
     |  ⚠️ لا تستخدم "preparing" — غير موجود في OrderService.
     |     استخدم "processing" بدلاً منه.
     ============================================================ */
    public function subOrderStatus(): ?string
    {
        return match ($this) {
            // ═══ بانتظار الإسناد ═══
            self::PENDING_ASSIGNMENT,
            self::OFFERED_TO_AGENT,
            self::ASSIGNED,
            self::FAILED,
            self::POSTPONED           => 'confirmed',

            // ═══ المندوب قبل في مهمته ═══
            self::ACCEPTED,
            self::HEADING_TO_WAREHOUSE,
            self::AT_WAREHOUSE        => 'processing',   // ✅ بدلاً من preparing

            // ═══ في الطريق للعميل ═══
            self::PICKED_UP,
            self::HEADING_TO_CUSTOMER,
            self::ARRIVED_AT_CUSTOMER => 'shipped',      // ✅ بدلاً من out_for_delivery

            // ═══ محاولات فاشلة ═══
            self::DELIVERY_ATTEMPTED  => 'processing',

            // ═══ نهائي ═══
            self::DELIVERED           => 'delivered',
            self::RETURNED_TO_ORIGIN  => 'returned',
            self::CANCELLED           => 'cancelled',
        };
    }
}