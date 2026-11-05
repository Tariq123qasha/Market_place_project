<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        // ═══════════════════════════════════════════════════════════
        // 1) Header Menu
        // ═══════════════════════════════════════════════════════════
        $header = Menu::firstOrCreate(
            ['code' => 'header'],
            [
                'name'        => 'القائمة الرئيسية',
                'description' => 'قائمة التنقل العلوية',
                'is_active'   => true,
            ]
        );

        $headerItems = [
            ['title' => 'الرئيسية',       'url' => '/',           'position' => 1],
            ['title' => 'المنتجات',        'url' => '/products',   'position' => 2],
            ['title' => 'المتاجر',         'url' => '/stores',     'position' => 3],
            ['title' => 'العروض',          'url' => '/coupons',    'position' => 4],
            ['title' => 'المدونة',         'url' => '/blog',       'position' => 5],
            ['title' => 'تواصل معنا',     'url' => '/contact',    'position' => 6],
        ];

        foreach ($headerItems as $item) {
            MenuItem::firstOrCreate(
                [
                    'menu_id' => $header->id,
                    'title'   => $item['title'],
                ],
                [
                    'type'     => 'link',
                    'url'      => $item['url'],
                    'target'   => '_self',
                    'position' => $item['position'],
                    'is_active'=> true,
                ]
            );
        }

        // ═══════════════════════════════════════════════════════════
        // 2) Footer Menu
        // ═══════════════════════════════════════════════════════════
        $footer = Menu::firstOrCreate(
            ['code' => 'footer'],
            [
                'name'        => 'قائمة التذييل',
                'description' => 'روابط التذييل',
                'is_active'   => true,
            ]
        );

        $footerItems = [
            ['title' => 'من نحن',           'url' => '/pages/about',            'position' => 1],
            ['title' => 'اتصل بنا',         'url' => '/pages/contact',          'position' => 2],
            ['title' => 'سياسة الخصوصية',  'url' => '/pages/privacy',          'position' => 3],
            ['title' => 'الشروط والأحكام', 'url' => '/pages/terms',            'position' => 4],
            ['title' => 'سياسة الشحن',     'url' => '/pages/shipping-policy',  'position' => 5],
            ['title' => 'سياسة الاسترجاع', 'url' => '/pages/return-policy',    'position' => 6],
            ['title' => 'الأسئلة الشائعة',  'url' => '/faq',                    'position' => 7],
        ];

        foreach ($footerItems as $item) {
            MenuItem::firstOrCreate(
                [
                    'menu_id' => $footer->id,
                    'title'   => $item['title'],
                ],
                [
                    'type'     => 'link',
                    'url'      => $item['url'],
                    'target'   => '_self',
                    'position' => $item['position'],
                    'is_active'=> true,
                ]
            );
        }

        $this->command->info('✅ Menus: ' . Menu::count());
        $this->command->info('✅ Menu items: ' . MenuItem::count());
    }
}