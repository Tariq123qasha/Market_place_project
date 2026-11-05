<?php

namespace App\Enums\Delivery;

enum AgentStatus: string
{
    case ACTIVE       = 'active';
    case SUSPENDED    = 'suspended';
    case ON_LEAVE     = 'on_leave';
    case BLACKLISTED  = 'blacklisted';
    case TERMINATED   = 'terminated';

    public function label(): string
    {
        return match($this) {
            self::ACTIVE      => 'نشط',
            self::SUSPENDED   => 'موقوف',
            self::ON_LEAVE    => 'في إجازة',
            self::BLACKLISTED => 'محظور',
            self::TERMINATED  => 'منتهي الخدمة',
        };
    }

    public function canReceiveTasks(): bool
    {
        return $this === self::ACTIVE;
    }
}