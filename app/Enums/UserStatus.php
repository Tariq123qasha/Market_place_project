<?php

namespace App\Enums;

enum UserStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case PENDING = 'pending';
    case SUSPENDED = 'suspended';
    case LOCKED = 'locked';

    public function label(): string
    {
        return match($this) {
            self::ACTIVE => 'نشط',
            self::INACTIVE => 'غير نشط',
            self::PENDING => 'قيد المراجعة',
            self::SUSPENDED => 'موقوف',
            self::LOCKED => 'مقفل',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::ACTIVE => 'green',
            self::INACTIVE => 'gray',
            self::PENDING => 'yellow',
            self::SUSPENDED => 'red',
            self::LOCKED => 'orange',
        };
    }

    public function badge(): string
    {
        return match($this) {
            self::ACTIVE => 'bg-green-100 text-green-700',
            self::INACTIVE => 'bg-gray-100 text-gray-700',
            self::PENDING => 'bg-yellow-100 text-yellow-700',
            self::SUSPENDED => 'bg-red-100 text-red-700',
            self::LOCKED => 'bg-orange-100 text-orange-700',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}