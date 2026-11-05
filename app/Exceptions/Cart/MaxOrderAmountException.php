<?php

namespace App\Exceptions\Cart;

class MaxOrderAmountException extends CartException
{
    public static function exceeded(float $max, float $current): self
    {
        $over = number_format($current - $max, 2);
        return new self("تجاوزت الحد الأقصى لقيمة الطلب ({$max} ريال) بمقدار {$over} ريال.");
    }
}