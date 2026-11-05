<?php

namespace App\Enums\Delivery;

enum WorkloadState: string
{
    case AVAILABLE     = 'available';
    case BUSY          = 'busy';
    case ON_TASK       = 'on_task';
    case BREAK         = 'break';
    case UNAVAILABLE   = 'unavailable';

    public function label(): string
    {
        return match($this) {
            self::AVAILABLE   => 'متاح',
            self::BUSY        => 'مشغول',
            self::ON_TASK     => 'في مهمة',
            self::BREAK       => 'استراحة',
            self::UNAVAILABLE => 'غير متاح',
        };
    }

    public function canAcceptTask(): bool
    {
        return $this === self::AVAILABLE;
    }
}