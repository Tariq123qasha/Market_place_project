<?php

namespace Database\Seeders;

use App\Models\ShippingCarrier;
use Illuminate\Database\Seeder;

class ShippingCarriersSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            [
                'code'                     => 'aramex',
                'name'                     => 'Aramex',
                'display_name'             => 'أرامكس',
                'description'              => 'شركة أرامكس للشحن السريع',
                'website'                  => 'https://www.aramex.com',
                'tracking_url_template'    => 'https://www.aramex.com/track/results?ShipmentNumber={tracking_number}',
                'is_active'                => true,
                'is_sandbox'               => true,
                'supports_tracking'        => true,
                'supports_label_generation'=> true,
                'supports_pickup'          => true,
                'supports_international'   => true,
                'max_weight_kg'            => 30,
                'position'                 => 1,
            ],
            [
                'code'                     => 'dhl',
                'name'                     => 'DHL',
                'display_name'             => 'DHL Express',
                'description'              => 'DHL للشحن الدولي',
                'website'                  => 'https://www.dhl.com',
                'tracking_url_template'    => 'https://www.dhl.com/global-en/home/tracking.html?tracking-id={tracking_number}',
                'is_active'                => true,
                'is_sandbox'               => true,
                'supports_tracking'        => true,
                'supports_label_generation'=> true,
                'supports_pickup'          => true,
                'supports_international'   => true,
                'max_weight_kg'            => 70,
                'position'                 => 2,
            ],
            [
                'code'                     => 'smsa',
                'name'                     => 'SMSA Express',
                'display_name'             => 'سمسا',
                'description'              => 'شركة سمسا للشحن',
                'website'                  => 'https://www.smsaexpress.com',
                'tracking_url_template'    => 'https://www.smsaexpress.com/tracking.aspx?trackingnumbers={tracking_number}',
                'is_active'                => true,
                'is_sandbox'               => true,
                'supports_tracking'        => true,
                'supports_label_generation'=> false,
                'supports_pickup'          => true,
                'supports_international'   => false,
                'max_weight_kg'            => 25,
                'position'                 => 3,
            ],
            [
                'code'                     => 'manual',
                'name'                     => 'Manual Shipping',
                'display_name'             => 'شحن يدوي',
                'description'              => 'شحن يديره الفرع بنفسه',
                'website'                  => null,
                'tracking_url_template'    => null,
                'is_active'                => true,
                'is_sandbox'               => false,
                'supports_tracking'        => false,
                'supports_label_generation'=> false,
                'supports_pickup'          => false,
                'supports_international'   => false,
                'max_weight_kg'            => null,
                'position'                 => 99,
            ],
        ];

        foreach ($carriers as $carrier) {
            ShippingCarrier::firstOrCreate(
                ['code' => $carrier['code']],
                $carrier
            );
        }

        $this->command->info('✅ Shipping carriers: ' . ShippingCarrier::count());
    }
}