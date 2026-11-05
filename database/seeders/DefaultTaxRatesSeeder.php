<?php

namespace Database\Seeders;

use App\Models\TaxRate;
use Illuminate\Database\Seeder;

class DefaultTaxRatesSeeder extends Seeder
{
    public function run(): void
    {
        // VAT 15% - Saudi Arabia
        TaxRate::firstOrCreate(
            ['name' => 'ضريبة القيمة المضافة - السعودية', 'country_code' => 'SA'],
            [
                'rate'                         => 15.00,
                'state_province'               => null,
                'city'                         => null,
                'is_default'                   => true,
                'is_active'                    => true,
                'applies_to_shipping'          => true,
                'applies_to_digital_products'  => true,
            ]
        );

        // VAT 5% - UAE
        TaxRate::firstOrCreate(
            ['name' => 'ضريبة القيمة المضافة - الإمارات', 'country_code' => 'AE'],
            [
                'rate'                         => 5.00,
                'is_default'                   => false,
                'is_active'                    => true,
                'applies_to_shipping'          => true,
                'applies_to_digital_products'  => true,
            ]
        );

        // No tax zone
        TaxRate::firstOrCreate(
            ['name' => 'بدون ضريبة', 'country_code' => null],
            [
                'rate'                         => 0,
                'is_default'                   => false,
                'is_active'                    => true,
                'applies_to_shipping'          => false,
                'applies_to_digital_products'  => false,
            ]
        );

        $this->command->info('✅ Tax rates: ' . TaxRate::count());
    }
}