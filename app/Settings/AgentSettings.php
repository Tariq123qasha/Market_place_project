<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * AgentSettings — إعدادات المندوب.
 *
 * المجموعة: agent
 * تُدار من: /admin/settings/agent
 */
class AgentSettings extends Settings
{
    // ═══ المتطلبات الأساسية ═══
    public bool $kyc_required;
    public bool $two_factor_required;
    public bool $shift_required;
    public bool $gps_required;

    // ═══ الورديات ═══
    public int $default_shift_hours;
    public int $max_shift_hours;
    public int $break_minutes_per_shift;
    public int $weekly_days_off;
    public bool $allow_shift_swap;

    // ═══ العمولة الافتراضية ═══
    public string $default_commission_type;
    public float $default_commission_value;

    // ═══ المكافآت ═══
    public float $speed_bonus_threshold_minutes;
    public float $speed_bonus_amount;
    public float $attendance_bonus_amount;
    public float $no_complaint_bonus_amount;
    public int $milestone_deliveries;
    public float $milestone_bonus_amount;

    // ═══ الخصومات ═══
    public float $late_penalty_per_minute;
    public float $failure_penalty;
    public float $absence_penalty;
    public float $complaint_penalty;

    // ═══ الأداء ═══
    public float $min_rating_threshold;
    public int $max_complaints_before_review;
    public int $max_absences_before_suspend;
public int $recommended_tasks_limit;

    // ═══ جديد — واجهة المستخدم ═══
    public int $tasks_per_page;

    public static function group(): string
    {
        return 'agent';
    }

    public static function defaults(): array
    {
        return [
            // المتطلبات
            'kyc_required'              => true,
            'two_factor_required'       => false,
            'shift_required'            => true,
            'gps_required'              => true,

            // الورديات
            'default_shift_hours'       => 8,
            'max_shift_hours'           => 12,
            'break_minutes_per_shift'   => 60,
            'weekly_days_off'           => 1,
            'allow_shift_swap'          => true,

            // العمولة
            'default_commission_type'   => 'per_task',
            'default_commission_value'  => 15.00,

            // المكافآت
            'speed_bonus_threshold_minutes' => 30,
            'speed_bonus_amount'        => 3.00,
            'attendance_bonus_amount'   => 100.00,
            'no_complaint_bonus_amount' => 200.00,
            'milestone_deliveries'      => 100,
            'milestone_bonus_amount'    => 50.00,

            // الخصومات
            'late_penalty_per_minute'   => 0.50,
            'failure_penalty'           => 5.00,
            'absence_penalty'           => 50.00,
            'complaint_penalty'         => 25.00,

            // الأداء
            'min_rating_threshold'      => 3.5,
            'max_complaints_before_review' => 3,
            'max_absences_before_suspend'  => 5,

            // واجهة المستخدم
            'tasks_per_page'            => 15,'recommended_tasks_limit' => 6,

        ];
    }
}