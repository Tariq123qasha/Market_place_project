<?php

namespace App\Enums;

enum NotificationCategory: string
{
    case ORDER = 'order';
    case PAYMENT = 'payment';
    case MESSAGE = 'message';
    case REVIEW = 'review';
    case PROMOTION = 'promotion';
    case INVENTORY = 'inventory';
    case SUPPORT = 'support';
    case SYSTEM = 'system';

    public function label(): string
    {
        return match($this) {
            self::ORDER => 'طلب',
            self::PAYMENT => 'دفع',
            self::MESSAGE => 'رسالة',
            self::REVIEW => 'مراجعة',
            self::PROMOTION => 'عرض',
            self::INVENTORY => 'مخزون',
            self::SUPPORT => 'دعم',
            self::SYSTEM => 'نظام',
        };
    }
}