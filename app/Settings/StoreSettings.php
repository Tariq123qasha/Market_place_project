<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class StoreSettings extends Settings
{
    public float $min_order_amount;
    public ?float $max_order_amount;
    public bool $guest_checkout;
    public int $products_per_page;
    public string $price_display;
    public bool $enable_compare;
    public bool $enable_wishlist;
    public int $cart_expiry_hours;
    public int $payment_timeout_minutes;
    public string $out_of_stock_behavior;

    // ═══ جديد — الإرجاع ═══
    public int $return_window_days;             // مهلة إرجاع الطلب بالأيام
    public bool $allow_change_of_mind_return;   // السماح بالإرجاع لأسباب شخصية
    public float $change_of_mind_fee;           // رسوم الإرجاع (تغيير رأي)
    public int $refund_processing_days;         // مدة معالجة الاسترداد

    public static function group(): string
    {
        return 'store';
    }

    public static function defaults(): array
    {
        return [
            'min_order_amount'              => 0,
            'max_order_amount'              => null,
            'guest_checkout'                => true,
            'products_per_page'             => 24,
            'price_display'                 => 'including_tax',
            'enable_compare'                => true,
            'enable_wishlist'               => true,
            'cart_expiry_hours'             => 24,
            'payment_timeout_minutes'       => 30,
            'out_of_stock_behavior'         => 'hide',

            // الإرجاع
            'return_window_days'            => 15,
            'allow_change_of_mind_return'   => true,
            'change_of_mind_fee'            => 10.00,
            'refund_processing_days'        => 7,
        ];
    }
}