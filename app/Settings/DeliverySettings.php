<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * DeliverySettings — إعدادات نظام التوصيل العامة.
 *
 * المجموعة: delivery
 * تُدار من: /admin/settings/delivery
 */
class DeliverySettings extends Settings
{
    // ═══ العرض والقبول ═══
    public int $offer_timeout_seconds;
    public bool $auto_assign_enabled;
    public int $auto_assign_sla_seconds;

    // ═══ الحدود ═══
    public int $max_attempts;
    public int $max_daily_tasks;
    public int $max_self_assign_daily;
    public int $max_concurrent_tasks;
    public int $max_assignment_radius_km;

    // ═══ جديد — حد المهام المتاحة المعروضة للمندوب ═══
    public int $available_tasks_limit;

    // ═══ Zone Expansion ═══
    public int $zone_expand_km_step;
    public int $max_zone_expand_attempts;

    // ═══ الرفض والتصعيد ═══
    public int $max_rejections_before_review;
    public int $max_rejections_before_escalation;

    // ═══ POD ═══
    public float $pod_otp_threshold;
    public float $pod_id_verify_threshold;
    public int $pod_otp_ttl_minutes;
    public int $pod_max_distance_meters;

    // ═══ المالية ═══
    public int $holding_period_days;
    public float $min_withdrawal_amount;
    public float $self_assign_bonus_per_task;
    public float $rto_compensation;

    // ═══ SLA والتتبع ═══
    public int $default_due_hours;
    public int $location_retention_days;
    public int $tracking_link_ttl_days;
    // ═══ الحد الموصى به للمهام المقترحة على المندوب ═══

    public static function group(): string
    {
        return 'delivery';
    }

    public static function defaults(): array
    {
        return [
            // العرض والقبول
            'offer_timeout_seconds'         => 300,
            'auto_assign_enabled'           => true,
            'auto_assign_sla_seconds'       => 30,

            // الحدود
            'max_attempts'                  => 3,
            'max_daily_tasks'               => 50,
            'max_self_assign_daily'         => 30,
            'max_concurrent_tasks'          => 5,
            'max_assignment_radius_km'      => 20,

            // جديد
            'available_tasks_limit'         => 50,

            // Zone Expansion
            'zone_expand_km_step'           => 5,
            'max_zone_expand_attempts'      => 3,

            // الرفض
            'max_rejections_before_review'  => 3,
            'max_rejections_before_escalation' => 5,

            // POD
            'pod_otp_threshold'             => 1000,
            'pod_id_verify_threshold'       => 5000,
            'pod_otp_ttl_minutes'           => 5,
            'pod_max_distance_meters'       => 500,

            // المالية
            'holding_period_days'           => 7,
            'min_withdrawal_amount'         => 100,
            'self_assign_bonus_per_task'    => 5,
            'rto_compensation'              => 10,

            // SLA
            'default_due_hours'             => 24,
            'location_retention_days'       => 90,
            'tracking_link_ttl_days'        => 7,        ];
    }
}