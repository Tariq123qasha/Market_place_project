<?php

namespace App\Enums;

enum BannerSize: string
{
    case FULL_WIDTH = 'full_width';
    case HALF_WIDTH = 'half_width';
    case SQUARE = 'square';
    case VERTICAL = 'vertical';
    case HORIZONTAL = 'horizontal';

    public function label(): string
    {
        return match($this) {
            self::FULL_WIDTH => 'عرض كامل',
            self::HALF_WIDTH => 'نصف عرض',
            self::SQUARE => 'مربع',
            self::VERTICAL => 'عمودي',
            self::HORIZONTAL => 'أفقي',
        };
    }
}