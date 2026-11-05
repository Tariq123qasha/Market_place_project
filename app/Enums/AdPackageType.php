<?php

namespace App\Enums;

enum AdPackageType: string
{
    case FEATURED_PRODUCTS = 'featured_products';
    case FEATURED_STORE = 'featured_store';
    case BANNER = 'banner';
    case SEARCH_PRIORITY = 'search_priority';

    public function label(): string
    {
        return match($this) {
            self::FEATURED_PRODUCTS => 'تمييز منتجات',
            self::FEATURED_STORE => 'تمييز متجر',
            self::BANNER => 'بنر إعلاني',
            self::SEARCH_PRIORITY => 'أولوية بحث',
        };
    }
}