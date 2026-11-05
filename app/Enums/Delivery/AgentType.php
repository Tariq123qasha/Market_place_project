<?php

namespace App\Enums\Delivery;

enum AgentType: string
{
    case INTERNAL    = 'internal';
    case FULL_TIME   = 'full_time';
    case CONTRACTOR  = 'contractor';
    case PART_TIME   = 'part_time';
    case SEASONAL    = 'seasonal';
    case RESERVE     = 'reserve';

    public function label(): string
    {
        return match($this) {
            self::INTERNAL   => 'موظف داخلي',
            self::FULL_TIME  => 'دوام كامل',
            self::CONTRACTOR => 'متعاقد مستقل',
            self::PART_TIME  => 'دوام جزئي',
            self::SEASONAL   => 'موسمي',
            self::RESERVE    => 'احتياطي',
        };
    }
}