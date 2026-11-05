<?php

namespace App\Exceptions\Cart;

class MaxItemsException extends CartException
{
    public static function reached(int $max): self
    {
        return new self("لا يمكن إضافة أكثر من {$max} منتج مختلف إلى السلة.");
    }
}