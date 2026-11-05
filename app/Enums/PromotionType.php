<?php

namespace App\Enums;

enum PromotionType: string
{
    // ═══ الأنواع الحالية ═══
    case PERCENTAGE_DISCOUNT  = 'percentage_discount';
    case FIXED_DISCOUNT       = 'fixed_discount';
    case BUY_X_GET_Y          = 'buy_x_get_y';
    case FREE_SHIPPING        = 'free_shipping';
    case BUNDLE_DISCOUNT      = 'bundle_discount';

    // ═══ ✅ الأنواع الجديدة ═══
    case TIERED_DISCOUNT      = 'tiered_discount';
    case SECOND_ITEM_DISCOUNT = 'second_item_discount';
    case VOLUME_DISCOUNT      = 'volume_discount';
    case CROSS_SELL_DISCOUNT  = 'cross_sell_discount';
    case CHEAPEST_FREE        = 'cheapest_free';

    public function label(): string
    {
        return match($this) {
            self::PERCENTAGE_DISCOUNT  => 'خصم نسبة',
            self::FIXED_DISCOUNT       => 'خصم ثابت',
            self::BUY_X_GET_Y          => 'اشترِ X واحصل على Y',
            self::FREE_SHIPPING        => 'شحن مجاني',
            self::BUNDLE_DISCOUNT      => 'خصم حزمة',
            self::TIERED_DISCOUNT      => 'خصم متدرج',
            self::SECOND_ITEM_DISCOUNT => 'خصم على القطعة الثانية',
            self::VOLUME_DISCOUNT      => 'خصم على الكمية',
            self::CROSS_SELL_DISCOUNT  => 'خصم البيع المتقاطع',
            self::CHEAPEST_FREE        => 'أرخص قطعة مجاناً',
        };
    }
}