<?php

namespace App\Enums\Delivery;

enum TaskType: string
{
    case DELIVERY       = 'delivery';
    case RETURN_PICKUP  = 'return_pickup';
    case REPLACEMENT    = 'replacement';

    public function label(): string
    {
        return match($this) {
            self::DELIVERY      => 'توصيل',
            self::RETURN_PICKUP => 'استلام إرجاع',
            self::REPLACEMENT   => 'استبدال',
        };
    }
}