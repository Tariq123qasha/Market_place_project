<?php

namespace App\Enums\Delivery;

enum CommissionType: string
{
    // إيجابيات
    case PER_TASK          = 'per_task';
    case DISTANCE          = 'distance';
    case ZONE              = 'zone';
    case WEIGHT            = 'weight';
    case VALUE             = 'value';
    case SELF_ASSIGN_BONUS = 'self_assign_bonus';
    case PERFORMANCE_BONUS = 'performance_bonus';
    case MONTHLY_BONUS     = 'monthly_bonus';
    case SPEED_BONUS       = 'speed_bonus';
    case ATTENDANCE_BONUS  = 'attendance_bonus';
    case NO_COMPLAINT_BONUS = 'no_complaint_bonus';
    case REFERRAL_BONUS    = 'referral_bonus';
    case MILESTONE_BONUS   = 'milestone_bonus';

    // سلبيات
    case LATE_PENALTY      = 'late_penalty';
    case FAILURE_PENALTY   = 'failure_penalty';
    case COMPLAINT_PENALTY = 'complaint_penalty';
    case ABSENCE_PENALTY   = 'absence_penalty';

    public function label(): string
    {
        return match($this) {
            self::PER_TASK           => 'عمولة مهمة',
            self::DISTANCE           => 'عمولة مسافة',
            self::ZONE               => 'عمولة منطقة',
            self::WEIGHT             => 'عمولة وزن',
            self::VALUE              => 'عمولة قيمة',
            self::SELF_ASSIGN_BONUS  => 'مكافأة إسناد ذاتي',
            self::PERFORMANCE_BONUS  => 'مكافأة أداء',
            self::MONTHLY_BONUS      => 'مكافأة شهرية',
            self::SPEED_BONUS        => 'مكافأة سرعة',
            self::ATTENDANCE_BONUS   => 'مكافأة حضور',
            self::NO_COMPLAINT_BONUS => 'مكافأة عدم شكاوى',
            self::REFERRAL_BONUS     => 'مكافأة إحالة',
            self::MILESTONE_BONUS    => 'مكافأة إنجاز',
            self::LATE_PENALTY       => 'خصم تأخير',
            self::FAILURE_PENALTY    => 'خصم فشل',
            self::COMPLAINT_PENALTY  => 'خصم شكوى',
            self::ABSENCE_PENALTY    => 'خصم غياب',
        };
    }

    public function isBonus(): bool
    {
        return !str_ends_with($this->value, '_penalty');
    }
}