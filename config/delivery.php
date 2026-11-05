<?php

return [
    // ═══ العرض والقبول ═══
    'offer_timeout_seconds'         => env('DELIVERY_OFFER_TIMEOUT', 300),
    'auto_assign_enabled'           => env('DELIVERY_AUTO_ASSIGN', true),
    'auto_assign_sla_seconds'       => 30,

    // ═══ الحدود ═══
    'max_attempts'                  => 3,
    'max_daily_tasks'               => 50,
    'max_self_assign_daily'         => 30,
    'max_concurrent_tasks'          => 5,
    'max_assignment_radius_km'      => 20,

    // ═══ Zone Expansion ═══
    'zone_expand_km_step'           => 5,
    'max_zone_expand_attempts'      => 3,

    // ═══ الرفض والتصعيد ═══
    'max_rejections_before_review'  => 3,
    'max_rejections_before_escalation' => 5,

    // ═══ POD ═══
    'pod_otp_threshold'             => 1000,
    'pod_id_verify_threshold'       => 5000,
    'pod_otp_ttl_minutes'           => 5,
    'pod_max_distance_meters'       => 500,

    // ═══ المالية ═══
    'holding_period_days'           => 7,
    'min_withdrawal_amount'         => 100,
    'self_assign_bonus_per_task'    => 5,
    'rto_compensation'              => 10,

    // ═══ SLA ═══
    'default_due_hours'             => 24,
    'default_due_hours'             => 24,
    /*
|--------------------------------------------------------------------------
| الإشعارات (Notifications)
|--------------------------------------------------------------------------
*/

'notifications' => [
    // ═══ إعدادات عامة ═══
    'email_enabled'  => env('DELIVERY_EMAIL_NOTIFS', true),
    'sms_enabled'    => env('DELIVERY_SMS_NOTIFS', false),

    // ═══ حدود الإشعارات (كم) ═══
    'approaching_km' => env('DELIVERY_APPROACHING_KM', 1.0),
    'arrived_km'     => env('DELIVERY_ARRIVED_KM', 0.2),

    // ═══ مدة منع التكرار (ساعات) ═══
    'approaching_cooldown_hours' => 1,
    'arrived_cooldown_hours'     => 24,

    // ═══ العتبات حسب قيمة الطلب ═══
    'high_value_threshold' => 5000,   // إشعارات إضافية للطلبات > 5000
],'pod_enforce_distance' => env('DELIVERY_POD_ENFORCE_DISTANCE', false),
];