<?php
// app/Enums/PaymentStatus.php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case DISPUTED = 'disputed';
    case REFUNDED = 'refunded';
    case PARTIALLY_REFUNDED = 'partially_refunded';

    public function label(): string
    {
        return match($this) {
            self::PENDING => 'قيد الانتظار',
            self::PROCESSING => 'قيد المعالجة',
            self::COMPLETED => 'مكتمل',
            self::FAILED => 'فاشل',
            self::CANCELLED => 'ملغي',
            self::DISPUTED => 'متنازع عليه',
            self::REFUNDED => 'مسترجع',
            self::PARTIALLY_REFUNDED => 'مسترجع جزئياً',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PENDING => 'yellow',
            self::PROCESSING => 'blue',
            self::COMPLETED => 'green',
            self::FAILED => 'red',
            self::CANCELLED => 'gray',
            self::DISPUTED => 'orange',
            self::REFUNDED => 'pink',
            self::PARTIALLY_REFUNDED => 'purple',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::PENDING => 'bg-yellow-100 text-yellow-700',
            self::PROCESSING => 'bg-blue-100 text-blue-700',
            self::COMPLETED => 'bg-green-100 text-green-700',
            self::FAILED => 'bg-red-100 text-red-700',
            self::CANCELLED => 'bg-gray-100 text-gray-700',
            self::DISPUTED => 'bg-orange-100 text-orange-700',
            self::REFUNDED => 'bg-pink-100 text-pink-700',
            self::PARTIALLY_REFUNDED => 'bg-purple-100 text-purple-700',
        };
    }
}