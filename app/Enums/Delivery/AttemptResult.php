<?php

namespace App\Enums\Delivery;

enum AttemptResult: string
{
    case CUSTOMER_ABSENT  = 'customer_absent';
    case WRONG_ADDRESS    = 'wrong_address';
    case CUSTOMER_REFUSED = 'customer_refused';
    case DAMAGED_PRODUCT  = 'damaged_product';
    case WRONG_PRODUCT    = 'wrong_product';
    case NO_ACCESS        = 'no_access';
    case OTHER            = 'other';

    public function label(): string
    {
        return match($this) {
            self::CUSTOMER_ABSENT  => 'العميل غير موجود',
            self::WRONG_ADDRESS    => 'العنوان خطأ',
            self::CUSTOMER_REFUSED => 'العميل رفض',
            self::DAMAGED_PRODUCT  => 'المنتج تالف',
            self::WRONG_PRODUCT    => 'المنتج خطأ',
            self::NO_ACCESS        => 'لا يمكن الوصول',
            self::OTHER            => 'سبب آخر',
        };
    }
}