<?php

namespace App\Exceptions\Cart;

class MinOrderAmountException extends CartException
{
    public static function minimum(float $min, float $current): self
    {
        $remaining = number_format($min - $current, 2);
        return new self("الحد الأدنى لقيمة الطلب هو {$min} ريال. أضف {$remaining} ريال.");
    }
}