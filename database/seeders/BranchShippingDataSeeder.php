<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Branch;
use App\Models\ShippingZone;
use App\Models\ShippingMethod;
use App\Models\ShippingCarrier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BranchShippingDataSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::all();

        if ($branches->isEmpty()) {
            $this->command->error('لا توجد فروع في قاعدة البيانات! قم بتشغيل Seeders الفروع أولاً.');
            return;
        }

        // 1. التأكد من وجود شركة شحن (حتى نربط بها طرق الشحن)
        $carrier = ShippingCarrier::firstOrCreate(
            ['code' => 'default_carrier'],
            [
                'name' => 'شركة التوصيل السريع',
                'display_name' => 'التوصيل السريع',
                'is_active' => true,
                'supports_tracking' => true,
            ]
        );

        // 2. المدن المشتركة (3 مدن موجودة في كل منطقة)
        $overlappingCities = ['الرياض', 'جدة', 'الدمام'];

        // 3. تعريف المناطق الثلاث لكل فرع
        $zonesData = [
            [
                'name'   => 'المنطقة الوسطى والغربية',
                'cities' => array_merge($overlappingCities, ['مكة المكرمة', 'المدينة المنورة', 'الطائف', 'أبها'])
            ],
            [
                'name'   => 'المنطقة الشرقية',
                'cities' => array_merge($overlappingCities, ['الخبر', 'الظهران', 'الجبيل', 'حائل'])
            ],
            [
                'name'   => 'المنطقة الشمالية والجنوبية',
                'cities' => array_merge($overlappingCities, ['تبوك', 'بريدة', 'نجران', 'جازان'])
            ]
        ];

        // 4. تعريف طرق الشحن الأربعة لكل منطقة
        $methodsData = [
            [
                'name'            => 'شحن عادي',
                'code'            => 'standard',
                'pricing_type'    => 'flat_rate',
                'base_cost'       => 25.00,
                'estimated_days_min' => 3,
                'estimated_days_max' => 5,
                'is_active'       => true,
            ],
            [
                'name'            => 'شحن سريع',
                'code'            => 'express',
                'pricing_type'    => 'weight_based',
                'base_cost'       => 35.00,
                'cost_per_kg'     => 5.00,
                'estimated_days_min' => 1,
                'estimated_days_max' => 2,
                'is_active'       => true,
            ],
            [
                'name'            => 'شحن مجاني',
                'code'            => 'free_shipping',
                'pricing_type'    => 'flat_rate',
                'base_cost'       => 0,
                'free_shipping_enabled' => true,
                'free_shipping_min_amount' => 200.00,
                'estimated_days_min' => 4,
                'estimated_days_max' => 7,
                'is_active'       => true,
            ],
            [
                'name'            => 'شحن الدفع عند الاستلام (COD)',
                'code'            => 'cod_shipping',
                'pricing_type'    => 'flat_rate',
                'base_cost'       => 15.00,
                'estimated_days_min' => 3,
                'estimated_days_max' => 6,
                'is_active'       => true,
            ],
        ];

        $this->command->info("جاري إنشاء مناطق وطرق الشحن لـ {$branches->count()} فرع...");

        DB::beginTransaction();

        try {
            foreach ($branches as $branch) {
                // حذف المناطق القديمة لهذا الفرع لتجنب التكرار إذا تم تشغيل الـ Seeder مرتين
                // (يمكنك إزالة هذا السطر إذا كنت لا تريد حذف البيانات القديمة)
                $branch->shippingZones()->delete();

                foreach ($zonesData as $zoneItem) {
                    // إنشاء المنطقة
                    $zone = ShippingZone::create([
                        'branch_id'    => $branch->id,
                        'name'         => $zoneItem['name'] . ' - ' . $branch->user->first_name,
                        'description'  => 'تغطي هذه المنطقة ' . count($zoneItem['cities']) . ' مدن سعودية',
                        'countries'    => ['SA'],
                        'cities'       => $zoneItem['cities'],
                        'is_active'    => true,
                    ]);

                    // إضافة طرق الشحن الأربعة للمنطقة
                    foreach ($methodsData as $methodItem) {
                        $zone->methods()->create(array_merge($methodItem, [
                            'carrier_id' => $carrier->id,
                        ]));
                    }
                }
            }

            DB::commit();
            $this->command->info('✅ تم إنشاء 3 مناطق و 4 طرق شحن و 7 مدن لكل منطقة بنجاح لجميع الفروع!');

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('BranchShippingDataSeeder Failed: ' . $e->getMessage());
            $this->command->error('❌ حدث خطأ أثناء إنشاء البيانات: ' . $e->getMessage());
        }
    }
}