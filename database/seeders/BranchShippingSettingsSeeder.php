<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchShippingSettings;
use Illuminate\Database\Seeder;

class BranchShippingSettingsSeeder extends Seeder
{
    /**
     * إعدادات الشحن لكل فرع:
     *  - مدة التجهيز
     *  - وزن التغليف
     *  - أبعاد الصندوق
     *  - COD
     */
    public function run(): void
    {
        $branches = Branch::all();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No branches found');
            return;
        }

        foreach ($branches as $branch) {
            // Varied settings per branch plan
            $isPremium = $branch->plan === 'premium';

            BranchShippingSettings::firstOrCreate(
                ['branch_id' => $branch->id],
                [
                    'handling_days_min'              => $isPremium ? 1 : 2,
                    'handling_days_max'              => $isPremium ? 2 : 4,
                    'cut_off_time'                   => '14:00',
                    'packaging_weight_grams'         => 200,
                    'default_box_length_cm'          => 30,
                    'default_box_width_cm'           => 20,
                    'default_box_height_cm'          => 15,
                    'international_shipping_enabled' => $isPremium,
                    'international_countries'        => $isPremium ? ['AE', 'KW', 'QA', 'BH', 'OM'] : null,
                    'cod_enabled'                    => true,
                    'cod_fee'                        => 10.00,
                    'shipping_policy'                => 'يتم التوصيل خلال 3-5 أيام عمل. الشحن مجاني للطلبات فوق 200 ريال.',
                ]
            );
        }

        $this->command->info('✅ Branch shipping settings: ' . BranchShippingSettings::count());
    }
}