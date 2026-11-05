<?php
// app/Enums/PaymentType.php

namespace App\Enums;

enum PaymentType: string
{
    case PAYMENT = 'payment';
    case REFUND = 'refund';
    case PARTIAL_REFUND = 'partial_refund';
    case PAYOUT = 'payout';
    case FEE = 'fee';
    case ADJUSTMENT = 'adjustment';

    public function label(): string
    {
        return match($this) {
            self::PAYMENT => 'دفع',
            self::REFUND => 'استرداد',
            self::PARTIAL_REFUND => 'استرداد جزئي',
            self::PAYOUT => 'دفع للفرع',
            self::FEE => 'رسوم',
            self::ADJUSTMENT => 'تسوية',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}