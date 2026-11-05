<?php

namespace App\Exceptions\Cart;

class ProductUnavailableException extends CartException
{
    public static function notActive(): self
    {
        return new self('هذا المنتج غير متاح حالياً.');
    }

    public static function deleted(): self
    {
        return new self('تم حذف هذا المنتج.');
    }
}