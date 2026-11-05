<?php

namespace App\Enums\Delivery;

enum RtoReason: string
{
    case MAX_ATTEMPTS       = 'max_attempts';
    case CUSTOMER_REFUSED   = 'customer_refused';
    case WRONG_ADDRESS      = 'wrong_address';
    case UNREACHABLE        = 'unreachable';
    case DAMAGED_IN_TRANSIT = 'damaged_in_transit';
    case POLICY_VIOLATION   = 'policy_violation';
    case OTHER              = 'other';

    public function label(): string
    {
        return match($this) {
            self::MAX_ATTEMPTS       => 'تجاوز عدد المحاولات',
            self::CUSTOMER_REFUSED   => 'رفض العميل',
            self::WRONG_ADDRESS      => 'عنوان خاطئ',
            self::UNREACHABLE        => 'لا يمكن الوصول',
            self::DAMAGED_IN_TRANSIT => 'تلف أثناء النقل',
            self::POLICY_VIOLATION   => 'مخالفة سياسة',
            self::OTHER              => 'أخرى',
        };
    }
}