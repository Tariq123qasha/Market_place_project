<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class TaxSettings extends Settings
{
    public bool $tax_enabled;
    public string $tax_name;
    public float $tax_rate;
    public ?string $tax_number;
    public bool $prices_include_tax;
    public bool $tax_exempt_charities;

    public static function group(): string
    {
        return 'tax';
    }

    public static function defaults(): array
    {
        return [
            'tax_enabled' => true,
            'tax_name' => 'ضريبة القيمة المضافة',
            'tax_rate' => 15.00,
            'tax_number' => '300000000000003',
            'prices_include_tax' => true,
            'tax_exempt_charities' => false,
        ];
    }
}