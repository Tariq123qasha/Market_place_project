<?php

namespace App\Exceptions;

use Exception;

class AdvertisingException extends Exception
{
    /**
     * الباقة غير نشطة
     */
    public static function packageNotActive(): self
    {
        return new self('هذه الباقة غير نشطة حالياً');
    }

    /**
     * سعر الباقة غير صالح
     */
    public static function invalidPrice(): self
    {
        return new self('سعر الباقة غير صالح');
    }

    /**
     * لا توجد محفظة للفرع
     */
    public static function walletNotFound(): self
    {
        return new self('لا توجد محفظة للفرع');
    }

    /**
     * رصيد المحفظة غير كافٍ
     */
    public static function insufficientBalance(): self
    {
        return new self('رصيد المحفظة غير كافٍ');
    }

    /**
     * باقة منتجات بدون اختيار منتجات
     */
    public static function noProductsSelected(): self
    {
        return new self('يجب اختيار منتج واحد على الأقل للتمييز');
    }

    /**
     * تجاوز الحد الأقصى للمنتجات
     */
    public static function maxProductsExceeded(int $max): self
    {
        return new self("الحد الأقصى للمنتجات هو {$max}");
    }

    /**
     * لا توجد منتجات صالحة بعد الفحص
     */
    public static function noValidProducts(): self
    {
        return new self('المنتجات المختارة غير صالحة للتمييز');
    }

    /**
     * فرع بدون متجر (لباقة تمييز متجر)
     */
    public static function branchHasNoStore(): self
    {
        return new self('الفرع لا يملك متجراً لتمييزه');
    }
}