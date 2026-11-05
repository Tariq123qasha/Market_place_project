<?php

namespace App\Enums;

enum PromotionRuleType: string
{
    // ═══ الحالية ═══
    case INCLUDE_PRODUCTS       = 'include_products';
    case EXCLUDE_PRODUCTS       = 'exclude_products';
    case INCLUDE_CATEGORIES     = 'include_categories';
    case EXCLUDE_CATEGORIES     = 'exclude_categories';
    case INCLUDE_BRANDS         = 'include_brands';
    case EXCLUDE_BRANDS         = 'exclude_brands';
    case INCLUDE_BRANCHES        = 'include_branches';
    case EXCLUDE_BRANCHES        = 'exclude_branches';
    case MIN_PRODUCT_PRICE      = 'min_product_price';
    case MAX_PRODUCT_PRICE      = 'max_product_price';
    case FIRST_ORDER_ONLY       = 'first_order_only';
    case SPECIFIC_CUSTOMERS     = 'specific_customers';

    // ═══ ✅ جديدة ═══
    case MIN_QUANTITY           = 'min_quantity';       // للـ Volume
    case MAX_QUANTITY           = 'max_quantity';
    case REQUIRED_PRODUCTS      = 'required_products';  // للـ Cross-sell
    case DISCOUNTED_PRODUCTS    = 'discounted_products'; // المنتجات المخفّضة
    case CUSTOMER_TIERS         = 'customer_tiers';     // فئات الولاء
    case CUSTOMER_SEGMENTS      = 'customer_segments';  // شرائح العملاء

    public function label(): string
    {
        return match($this) {
            self::INCLUDE_PRODUCTS     => 'تضمين منتجات',
            self::EXCLUDE_PRODUCTS     => 'استثناء منتجات',
            self::INCLUDE_CATEGORIES   => 'تضمين تصنيفات',
            self::EXCLUDE_CATEGORIES   => 'استثناء تصنيفات',
            self::INCLUDE_BRANDS       => 'تضمين علامات',
            self::EXCLUDE_BRANDS       => 'استثناء علامات',
            self::INCLUDE_BRANCHES      => 'تضمين فروع',
            self::EXCLUDE_BRANCHES      => 'استثناء فروع',
            self::MIN_PRODUCT_PRICE    => 'أدنى سعر منتج',
            self::MAX_PRODUCT_PRICE    => 'أقصى سعر منتج',
            self::FIRST_ORDER_ONLY     => 'أول طلب فقط',
            self::SPECIFIC_CUSTOMERS   => 'عملاء محددون',
            self::MIN_QUANTITY         => 'أدنى كمية',
            self::MAX_QUANTITY         => 'أقصى كمية',
            self::REQUIRED_PRODUCTS    => 'منتجات مطلوبة',
            self::DISCOUNTED_PRODUCTS  => 'منتجات مخفّضة',
            self::CUSTOMER_TIERS       => 'فئات الولاء',
            self::CUSTOMER_SEGMENTS    => 'شرائح العملاء',
        };
    }
}