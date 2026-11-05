<?php

namespace Database\Seeders;

use App\Models\AdvertisingPackage;
use Illuminate\Database\Seeder;

class AdvertisingPackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            // ═══════════════════════════════════════════════════════════
            // Featured Products
            // ═══════════════════════════════════════════════════════════
            [
                'name'          => 'تمييز 5 منتجات - أسبوع',
                'description'   => 'أبرز 5 منتجات في الصفحة الرئيسية وأعلى البحث',
                'type'          => 'featured_products',
                'price'         => 199.00,
                'duration_days' => 7,
                'max_products'  => 5,
                'max_banners'   => null,
                'features'      => ['home_page' => true, 'search_top' => true, 'badge' => 'مميز'],
                'is_active'     => true,
                'position'      => 1,
            ],
            [
                'name'          => 'تمييز 20 منتج - شهر',
                'description'   => 'تمييز حتى 20 منتجاً لمدة 30 يوماً',
                'type'          => 'featured_products',
                'price'         => 599.00,
                'duration_days' => 30,
                'max_products'  => 20,
                'max_banners'   => null,
                'features'      => ['home_page' => true, 'search_top' => true, 'badge' => 'مميز'],
                'is_active'     => true,
                'position'      => 2,
            ],
            [
                'name'          => 'تمييز غير محدود - 14 يوم',
                'description'   => 'تمييز عدد غير محدود من المنتجات',
                'type'          => 'featured_products',
                'price'         => 999.00,
                'duration_days' => 14,
                'max_products'  => null,
                'max_banners'   => null,
                'features'      => ['home_page' => true, 'search_top' => true, 'badge' => 'مميز'],
                'is_active'     => true,
                'position'      => 3,
            ],

            // ═══════════════════════════════════════════════════════════
            // Featured Store
            // ═══════════════════════════════════════════════════════════
            [
                'name'          => 'تمييز متجر - أسبوع',
                'description'   => 'اجعل متجرك يظهر في قسم المتاجر المميزة',
                'type'          => 'featured_store',
                'price'         => 299.00,
                'duration_days' => 7,
                'max_products'  => null,
                'max_banners'   => null,
                'features'      => ['featured_badge' => 'متجر مميز'],
                'is_active'     => true,
                'position'      => 4,
            ],
            [
                'name'          => 'تمييز متجر - شهر',
                'description'   => 'أولوية ظهور متجرك لمدة شهر',
                'type'          => 'featured_store',
                'price'         => 899.00,
                'duration_days' => 30,
                'max_products'  => null,
                'max_banners'   => null,
                'features'      => ['featured_badge' => 'متجر مميز', 'priority' => 'high'],
                'is_active'     => true,
                'position'      => 5,
            ],

            // ═══════════════════════════════════════════════════════════
            // Banner
            // ═══════════════════════════════════════════════════════════
            [
                'name'          => 'بانر رئيسي - أسبوع',
                'description'   => 'بانر في أعلى الصفحة الرئيسية',
                'type'          => 'banner',
                'price'         => 499.00,
                'duration_days' => 7,
                'max_products'  => null,
                'max_banners'   => 1,
                'features'      => ['placements' => ['home_hero'], 'sizes' => ['full_width']],
                'is_active'     => true,
                'position'      => 6,
            ],
            [
                'name'          => 'بانر جانبي - أسبوعين',
                'description'   => 'بانر في الشريط الجانبي',
                'type'          => 'banner',
                'price'         => 349.00,
                'duration_days' => 14,
                'max_products'  => null,
                'max_banners'   => 1,
                'features'      => ['placements' => ['sidebar'], 'sizes' => ['half_width', 'square']],
                'is_active'     => true,
                'position'      => 7,
            ],
            [
                'name'          => 'بانر شامل - شهر',
                'description'   => 'حتى 3 بانرات في مواضع متعددة',
                'type'          => 'banner',
                'price'         => 999.00,
                'duration_days' => 30,
                'max_products'  => null,
                'max_banners'   => 3,
                'features'      => [
                    'placements' => ['home_hero', 'sidebar', 'footer'],
                    'sizes'      => ['full_width', 'half_width', 'square', 'vertical', 'horizontal'],
                ],
                'is_active'     => true,
                'position'      => 8,
            ],

            // ═══════════════════════════════════════════════════════════
            // Search Priority
            // ═══════════════════════════════════════════════════════════
            [
                'name'          => 'أولوية بحث - أسبوع',
                'description'   => 'عزز ظهور 10 منتجات في نتائج البحث',
                'type'          => 'search_priority',
                'price'         => 249.00,
                'duration_days' => 7,
                'max_products'  => 10,
                'max_banners'   => null,
                'features'      => ['search_boost' => 20],
                'is_active'     => true,
                'position'      => 9,
            ],
            [
                'name'          => 'أولوية بحث - شهر',
                'description'   => 'حتى 30 منتجاً بقوة بحث عالية',
                'type'          => 'search_priority',
                'price'         => 799.00,
                'duration_days' => 30,
                'max_products'  => 30,
                'max_banners'   => null,
                'features'      => ['search_boost' => 50],
                'is_active'     => true,
                'position'      => 10,
            ],
        ];

        foreach ($packages as $package) {
            AdvertisingPackage::updateOrCreate(
                ['name' => $package['name']],
                $package
            );
        }

        $this->command->info('✅ Advertising packages: ' . AdvertisingPackage::count());
    }
}