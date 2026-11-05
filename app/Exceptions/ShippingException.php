<?php
// app/Exceptions/ShippingException.php

namespace App\Exceptions;

use Exception;

class ShippingException extends Exception
{
    public static function carrierUnavailable(): self
    {
        return new self('شركة الشحن غير متاحة حالياً');
    }

    public static function zoneNotFound(): self
    {
        return new self('لا نشحن إلى هذه المنطقة');
    }

    public static function shipmentNotFound(): self
    {
        return new self('الشحنة غير موجودة');
    }

    public static function noItemsToShip(): self
    {
        return new self('لا توجد عناصر متاحة للشحن');
    }
}