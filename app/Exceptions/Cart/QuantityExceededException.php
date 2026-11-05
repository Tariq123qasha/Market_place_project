<?php

namespace App\Exceptions\Cart;

class QuantityExceededException extends CartException
{
    public static function available(int $available, string $productName): self
    {
        return new self("الكمية المطلوبة من {$productName} غير متوفرة. المتاح: {$available}");
    }

    public static function exceeded(int $max): self
    {
        return new self("الحد الأقصى للكمية هو {$max}.");
    }
}