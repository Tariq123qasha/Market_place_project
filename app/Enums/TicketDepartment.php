<?php

namespace App\Enums;

enum TicketDepartment: string
{
    case ORDERS = 'orders';
    case PAYMENTS = 'payments';
    case SHIPPING = 'shipping';
    case PRODUCTS = 'products';
    case TECHNICAL = 'technical';
    case GENERAL = 'general';

    public function label(): string
    {
        return match($this) {
            self::ORDERS => 'الطلبات',
            self::PAYMENTS => 'المدفوعات',
            self::SHIPPING => 'الشحن',
            self::PRODUCTS => 'المنتجات',
            self::TECHNICAL => 'تقني',
            self::GENERAL => 'عام',
        };
    }
}