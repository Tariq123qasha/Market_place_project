<?php

namespace App\Enums;

enum DiscountType: string
{
    case PERCENTAGE = 'percentage';
    case FIXED = 'fixed';
    case FREE_ITEM = 'free_item';
    case FREE_SHIPPING = 'free_shipping';

    public function label(): string
    {
        return match($this) {
            self::PERCENTAGE => 'نسبة مئوية',
            self::FIXED => 'مبلغ ثابت',
            self::FREE_ITEM => 'منتج مجاني',
            self::FREE_SHIPPING => 'شحن مجاني',
        };
    }
}