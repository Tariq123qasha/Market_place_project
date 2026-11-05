<?php

namespace App\Exceptions;

use Exception;

class ReturnException extends Exception
{
    public static function notEligible(): self
    {
        return new self('الطلب غير مؤهل للإرجاع');
    }

    public static function digitalProduct(): self
    {
        return new self('لا يمكن إرجاع المنتجات الرقمية أو الخدمات');
    }

    public static function alreadyExists(): self
    {
        return new self('يوجد طلب إرجاع مسبق لهذا المنتج');
    }

    public static function invalidQuantity(): self
    {
        return new self('الكمية المطلوبة غير صالحة');
    }

    public static function imagesRequired(): self
    {
        return new self('يجب رفع صور الإثبات لهذا السبب');
    }

    public static function windowExpired(): self
    {
        return new self('انتهت فترة الإرجاع المسموحة');
    }

    public static function alreadyClosed(): self
    {
        return new self('تم إغلاق الطلب مسبقاً');
    }

    // ✅ أضف هذه إن كانت مفقودة
    public static function invalidRefundMethod(?string $message = null): self
    {
        return new self($message ?? 'طريقة الاسترداد غير صالحة');
    }
}