<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class DefaultCurrenciesSeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            [
                'code' => 'SAR', 'name' => 'ريال سعودي', 'symbol' => 'ر.س',
                'exchange_rate' => 1.000000, 'decimal_places' => 2,
                'decimal_separator' => '.', 'thousands_separator' => ',',
                'symbol_position' => 'after', 'is_default' => true,
                'is_active' => true, 'position' => 1,
            ],
            [
                'code' => 'USD', 'name' => 'دولار أمريكي', 'symbol' => '$',
                'exchange_rate' => 0.266666, 'decimal_places' => 2,
                'decimal_separator' => '.', 'thousands_separator' => ',',
                'symbol_position' => 'before', 'is_default' => false,
                'is_active' => true, 'position' => 2,
            ],
            [
                'code' => 'AED', 'name' => 'درهم إماراتي', 'symbol' => 'د.إ',
                'exchange_rate' => 0.979286, 'decimal_places' => 2,
                'decimal_separator' => '.', 'thousands_separator' => ',',
                'symbol_position' => 'after', 'is_default' => false,
                'is_active' => true, 'position' => 3,
            ],
            [
                'code' => 'EUR', 'name' => 'يورو', 'symbol' => '€',
                'exchange_rate' => 0.244444, 'decimal_places' => 2,
                'decimal_separator' => '.', 'thousands_separator' => ',',
                'symbol_position' => 'before', 'is_default' => false,
                'is_active' => true, 'position' => 4,
            ],
        ];

        foreach ($currencies as $currency) {
            Currency::firstOrCreate(
                ['code' => $currency['code']],
                $currency
            );
        }

        $this->command->info('✅ Currencies: ' . Currency::count());
    }
}