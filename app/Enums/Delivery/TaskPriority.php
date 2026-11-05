<?php

namespace App\Enums\Delivery;

enum TaskPriority: string
{
    case LOW    = 'low';
    case NORMAL = 'normal';
    case HIGH   = 'high';
    case URGENT = 'urgent';

    /* ============================================================
     |  Label
     ============================================================ */
    public function label(): string
    {
        return match ($this) {
            self::LOW    => 'منخفضة',
            self::NORMAL => 'عادية',
            self::HIGH   => 'عالية',
            self::URGENT => 'عاجلة',
        };
    }

    /* ============================================================
     |  Color (اسم اللون فقط: gray, blue, amber, red, ...)
     ============================================================ */
    public function color(): string
    {
        return match ($this) {
            self::LOW    => 'gray',
            self::NORMAL => 'blue',
            self::HIGH   => 'amber',
            self::URGENT => 'red',
        };
    }

    /* ============================================================
     |  Badge Classes
     |  ✅ كلاسات Tailwind كاملة — استخدمها بدل بناء الكلاس ديناميكيًا
     ============================================================ */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::LOW    => 'bg-gray-100 text-gray-700 ring-gray-200',
            self::NORMAL => 'bg-blue-100 text-blue-700 ring-blue-200',
            self::HIGH   => 'bg-amber-100 text-amber-700 ring-amber-200',
            self::URGENT => 'bg-red-100 text-red-700 ring-red-200',
        };
    }

    /* ============================================================
     |  Text Classes (للنص فقط — كما هو مستخدم في Blade الحالي)
     ============================================================ */
    public function textClasses(): string
    {
        return match ($this) {
            self::LOW    => 'text-gray-600',
            self::NORMAL => 'text-blue-600',
            self::HIGH   => 'text-amber-600',
            self::URGENT => 'text-red-600',
        };
    }

    /* ============================================================
     |  Icon (اسم Heroicon — اختياري)
     ============================================================ */
    public function icon(): string
    {
        return match ($this) {
            self::LOW    => 'arrow-down',
            self::NORMAL => 'minus',
            self::HIGH   => 'arrow-up',
            self::URGENT => 'exclamation-triangle',
        };
    }

    /* ============================================================
     |  Weight
     ============================================================ */
    public function weight(): int
    {
        return match ($this) {
            self::LOW    => 1,
            self::NORMAL => 2,
            self::HIGH   => 3,
            self::URGENT => 4,
        };
    }

    /* ============================================================
     |  Helpers
     ============================================================ */
    public function isUrgent(): bool
    {
        return $this === self::URGENT;
    }
}