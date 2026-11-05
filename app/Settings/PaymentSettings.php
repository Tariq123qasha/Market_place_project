<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class PaymentSettings extends Settings
{
    public array $supported_currencies;
    public bool $cod_enabled;
    public ?float $cod_fee;
    public ?float $cod_min_amount;
    public ?float $cod_max_amount;
    public ?array $cod_allowed_cities;

    public static function group(): string
    {
        return 'payment';
    }

    public static function defaults(): array
    {
        return [
            'supported_currencies' => ['SAR', 'USD', 'AED'],
            'cod_enabled' => true,
            'cod_fee' => 10.00,
            'cod_min_amount' => 50,
            'cod_max_amount' => 5000,
            'cod_allowed_cities' => ['الرياض', 'جدة', 'الدمام', 'جيزان'],
        ];
    }
}