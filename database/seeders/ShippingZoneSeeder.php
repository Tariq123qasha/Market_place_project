<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\ShippingCarrier;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShippingZoneSeeder extends Seeder
{
    /**
     * منطقة شحن رئيسية لكل فرع + 3 طرق شحن:
     *  - standard (قياسي)
     *  - express (سريع)
     *  - cod (دفع عند الاستلام)
     */
    public function run(): void
    {
        $branches = Branch::all();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No branches found');
            return;
        }

        // Get carriers (created by ShippingCarriersSeeder)
        $carrierSmsa    = ShippingCarrier::where('code', 'smsa')->first();
        $carrierAramex  = ShippingCarrier::where('code', 'aramex')->first();
        $carrierManual  = ShippingCarrier::where('code', 'manual')->first();

        DB::transaction(function () use ($branches, $carrierSmsa, $carrierAramex, $carrierManual) {
            foreach ($branches as $branch) {
                // ═══════════════════════════════════════════════════════
                // 1) Create default zone (covers all SA)
                // ═══════════════════════════════════════════════════════
                $zone = ShippingZone::firstOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'name'      => 'المنطقة الافتراضية - السعودية',
                    ],
                    [
                        'description' => 'تغطي المنطقة الافتراضية جميع مدن المملكة',
                        'countries'   => ['SA'],
                        'cities'      => [],
                        'regions'     => [],
                        'postal_codes'=> [],
                        'is_active'   => true,
                        'position'    => 1,
                    ]
                );

                // ═══════════════════════════════════════════════════════
                // 2) Standard shipping method
                // ═══════════════════════════════════════════════════════
                ShippingMethod::firstOrCreate(
                    [
                        'shipping_zone_id' => $zone->id,
                        'code'             => 'standard',
                    ],
                    [
                        'carrier_id'              => $carrierSmsa?->id,
                        'name'                    => 'شحن قياسي',
                        'description'             => 'توصيل خلال 3-5 أيام عمل',
                        'pricing_type'            => 'flat_rate',
                        'base_cost'               => 25.00,
                        'cost_per_kg'             => 0,
                        'cost_percentage'         => 0,
                        'max_cost'                => null,
                        'free_shipping_enabled'   => true,
                        'free_shipping_min_amount'=> 200.00,
                        'free_shipping_min_weight'=> null,
                        'estimated_days_min'      => 3,
                        'estimated_days_max'      => 5,
                        'min_weight_kg'           => 0,
                        'max_weight_kg'           => 30,
                        'min_order_amount'        => 0,
                        'max_order_amount'        => null,
                        'is_active'               => true,
                        'position'                => 1,
                    ]
                );

                // ═══════════════════════════════════════════════════════
                // 3) Express shipping method
                // ═══════════════════════════════════════════════════════
                ShippingMethod::firstOrCreate(
                    [
                        'shipping_zone_id' => $zone->id,
                        'code'             => 'express',
                    ],
                    [
                        'carrier_id'              => $carrierAramex?->id,
                        'name'                    => 'شحن سريع',
                        'description'             => 'توصيل خلال 1-2 يوم عمل',
                        'pricing_type'            => 'flat_rate',
                        'base_cost'               => 50.00,
                        'cost_per_kg'             => 0,
                        'cost_percentage'         => 0,
                        'max_cost'                => null,
                        'free_shipping_enabled'   => false,
                        'free_shipping_min_amount'=> null,
                        'estimated_days_min'      => 1,
                        'estimated_days_max'      => 2,
                        'min_weight_kg'           => 0,
                        'max_weight_kg'           => 30,
                        'min_order_amount'        => 0,
                        'is_active'               => true,
                        'position'                => 2,
                    ]
                );

                // ═══════════════════════════════════════════════════════
                // 4) COD delivery method
                // ═══════════════════════════════════════════════════════
                ShippingMethod::firstOrCreate(
                    [
                        'shipping_zone_id' => $zone->id,
                        'code'             => 'cod_delivery',
                    ],
                    [
                        'carrier_id'              => $carrierManual?->id,
                        'name'                    => 'توصيل مع الدفع عند الاستلام',
                        'description'             => 'ادفع نقداً عند استلام الطلب (رسوم إضافية 10 ر.س)',
                        'pricing_type'            => 'flat_rate',
                        'base_cost'               => 35.00,
                        'free_shipping_enabled'   => false,
                        'estimated_days_min'      => 3,
                        'estimated_days_max'      => 7,
                        'min_order_amount'        => 50.00,
                        'max_order_amount'        => 5000.00,
                        'is_active'               => true,
                        'position'                => 3,
                    ]
                );
            }
        });

        $this->command->info('✅ Shipping zones: ' . ShippingZone::count());
        $this->command->info('✅ Shipping methods: ' . ShippingMethod::count());
    }
}