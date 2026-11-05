<?php

namespace App\Enums\Delivery;

enum IncidentType: string
{
    case VEHICLE_BREAKDOWN  = 'vehicle_breakdown';
    case ACCIDENT           = 'accident';
    case TRAFFIC_DELAY      = 'traffic_delay';
    case WEATHER            = 'weather';
    case HEALTH_ISSUE       = 'health_issue';
    case FAMILY_EMERGENCY   = 'family_emergency';
    case LOST_PACKAGE       = 'lost_package';
    case CUSTOMER_AGGRESSION = 'customer_aggression';
    case SECURITY_THREAT    = 'security_threat';
    case OTHER              = 'other';

    public function label(): string
    {
        return match($this) {
            self::VEHICLE_BREAKDOWN   => 'تعطل مركبة',
            self::ACCIDENT            => 'حادث',
            self::TRAFFIC_DELAY       => 'تأخير مروري',
            self::WEATHER             => 'طقس سيئ',
            self::HEALTH_ISSUE        => 'مشكلة صحية',
            self::FAMILY_EMERGENCY    => 'طارئ عائلي',
            self::LOST_PACKAGE        => 'فقدان طرد',
            self::CUSTOMER_AGGRESSION => 'اعتداء عميل',
            self::SECURITY_THREAT     => 'تهديد أمني',
            self::OTHER               => 'أخرى',
        };
    }

    public function requiresReassignment(): bool
    {
        return in_array($this, [
            self::VEHICLE_BREAKDOWN,
            self::ACCIDENT,
            self::HEALTH_ISSUE,
            self::FAMILY_EMERGENCY,
            self::SECURITY_THREAT,
        ], true);
    }
}