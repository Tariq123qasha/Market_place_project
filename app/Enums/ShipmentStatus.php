<?php
// app/Enums/ShipmentStatus.php

namespace App\Enums;

enum ShipmentStatus: string
{
    case PENDING = 'pending';
    case LABEL_CREATED = 'label_created';
    case PICKED_UP = 'picked_up';
    case IN_TRANSIT = 'in_transit';
    case OUT_FOR_DELIVERY = 'out_for_delivery';
    case DELIVERED = 'delivered';
    case FAILED_DELIVERY = 'failed_delivery';
    case RETURNED = 'returned';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::PENDING => 'قيد الانتظار',
            self::LABEL_CREATED => 'تم إنشاء البوليصة',
            self::PICKED_UP => 'تم الاستلام',
            self::IN_TRANSIT => 'في الطريق',
            self::OUT_FOR_DELIVERY => 'خرجت للتوصيل',
            self::DELIVERED => 'تم التسليم',
            self::FAILED_DELIVERY => 'فشل التوصيل',
            self::RETURNED => 'مرتجعة',
            self::CANCELLED => 'ملغية',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PENDING => 'gray',
            self::LABEL_CREATED => 'blue',
            self::PICKED_UP => 'indigo',
            self::IN_TRANSIT => 'purple',
            self::OUT_FOR_DELIVERY => 'orange',
            self::DELIVERED => 'green',
            self::FAILED_DELIVERY => 'red',
            self::RETURNED => 'pink',
            self::CANCELLED => 'gray',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::PENDING => 'bg-gray-100 text-gray-700',
            self::LABEL_CREATED => 'bg-blue-100 text-blue-700',
            self::PICKED_UP => 'bg-indigo-100 text-indigo-700',
            self::IN_TRANSIT => 'bg-purple-100 text-purple-700',
            self::OUT_FOR_DELIVERY => 'bg-orange-100 text-orange-700',
            self::DELIVERED => 'bg-green-100 text-green-700',
            self::FAILED_DELIVERY => 'bg-red-100 text-red-700',
            self::RETURNED => 'bg-pink-100 text-pink-700',
            self::CANCELLED => 'bg-gray-100 text-gray-700',
        };
    }
}