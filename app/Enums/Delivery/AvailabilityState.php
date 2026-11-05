<?php

namespace App\Enums\Delivery;

enum AvailabilityState: string
{
    case ONLINE  = 'online';
    case OFFLINE = 'offline';

    public function label(): string
    {
        return match($this) {
            self::ONLINE  => 'متصل',
            self::OFFLINE => 'غير متصل',
        };
    }
}