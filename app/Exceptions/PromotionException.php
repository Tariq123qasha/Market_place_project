<?php

namespace App\Exceptions;

use Exception;

class PromotionException extends Exception
{
    public static function invalidCoupon(): self
    {
        return new self('كود الكوبون غير صالح');
    }

    public static function expiredCoupon(): self
    {
        return new self('انتهت صلاحية هذا الكوبون');
    }

    public static function usageLimitReached(): self
    {
        return new self('تم استخدام هذا الكوبون بالكامل');
    }

    public static function customerLimitReached(): self
    {
        return new self('لقد استخدمت هذا الكوبون مسبقاً');
    }

    public static function minOrderNotMet(float $amount): self
    {
        return new self("الحد الأدنى للطلب هو {$amount} ريال");
    }

    public static function notApplicable(): self
    {
        return new self('هذا الكوبون غير قابل للتطبيق على سلتك الحالية');
    }
}