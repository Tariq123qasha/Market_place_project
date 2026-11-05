<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ShippingSettings extends Settings
{
    public string $platform_country;
    public array $allowed_countries;
    public float $default_weight_kg;
    public ?float $default_box_length_cm;
    public ?float $default_box_width_cm;
    public ?float $default_box_height_cm;
    public bool $international_shipping;
    public ?string $shipping_policy_text;

    public static function group(): string
    {
        return 'shipping';
    }

    public static function defaults(): array
    {
        return [
            'platform_country' => 'SA',
            'allowed_countries' => ['SA', 'AE', 'KW', 'QA', 'BH', 'OM'],
            'default_weight_kg' => 0.5,
            'default_box_length_cm' => 30,
            'default_box_width_cm' => 20,
            'default_box_height_cm' => 15,
            'international_shipping' => true,
            'shipping_policy_text' => 'يتم التوصيل خلال 3-7 أيام عمل حسب المنطقة',
        ];
    }
}