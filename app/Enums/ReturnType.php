<?php

namespace App\Enums;

enum ReturnType: string
{
    case RETURN = 'return';
    case REPLACEMENT = 'replacement';
    case REFUND_ONLY = 'refund_only';

    public function label(): string
    {
        return match($this) {
            self::RETURN => 'إرجاع',
            self::REPLACEMENT => 'استبدال',
            self::REFUND_ONLY => 'استرداد فقط',
        };
    }
}