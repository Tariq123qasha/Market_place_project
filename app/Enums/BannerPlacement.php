<?php

namespace App\Enums;

enum BannerPlacement: string
{
    case HOME_HERO = 'home_hero';
    case HOME_SECONDARY = 'home_secondary';
    case SIDEBAR = 'sidebar';
    case SEARCH_TOP = 'search_top';
    case CATEGORY_TOP = 'category_top';
    case FOOTER = 'footer';

    public function label(): string
    {
        return match($this) {
            self::HOME_HERO => 'البنر الرئيسي',
            self::HOME_SECONDARY => 'بنر ثانوي',
            self::SIDEBAR => 'الشريط الجانبي',
            self::SEARCH_TOP => 'أعلى البحث',
            self::CATEGORY_TOP => 'أعلى التصنيف',
            self::FOOTER => 'أسفل الصفحة',
        };
    }
}