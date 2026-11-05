<?php

namespace Database\Seeders;

use App\Models\SettingGroup;
use Illuminate\Database\Seeder;

class SettingGroupsSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['name' => 'عام',           'code' => 'general',  'icon' => 'fa-cog',          'description' => 'الإعدادات العامة للمنصة', 'position' => 1],
            ['name' => 'متجر',          'code' => 'store',    'icon' => 'fa-store',        'description' => 'إعدادات المتجر والسلة', 'position' => 2],
            ['name' => 'ضرائب',         'code' => 'tax',      'icon' => 'fa-receipt',      'description' => 'إعدادات الضرائب', 'position' => 3],
            ['name' => 'شحن',           'code' => 'shipping', 'icon' => 'fa-truck',        'description' => 'إعدادات الشحن', 'position' => 4],
            ['name' => 'دفع',           'code' => 'payment',  'icon' => 'fa-credit-card',  'description' => 'إعدادات الدفع', 'position' => 5],
            ['name' => 'بريد إلكتروني', 'code' => 'email',    'icon' => 'fa-envelope',     'description' => 'إعدادات البريد الإلكتروني', 'position' => 6],
            ['name' => 'أمان',          'code' => 'security', 'icon' => 'fa-shield-alt',   'description' => 'إعدادات الأمان', 'position' => 7],
            ['name' => 'التوصيل',       'code' => 'delivery', 'icon' => 'fa-motorcycle',   'description' => 'إعدادات نظام التوصيل', 'position' => 8],
            ['name' => 'المندوبون',     'code' => 'agent',    'icon' => 'fa-user-tie',     'description' => 'إعدادات المندوبين', 'position' => 9],
            ['name' => 'الفروع',        'code' => 'branch',   'icon' => 'fa-store-alt',    'description' => 'إعدادات الفروع', 'position' => 10],
        ];

        foreach ($groups as $group) {
            SettingGroup::firstOrCreate(
                ['code' => $group['code']],
                $group
            );
        }

        $this->command->info('✅ Setting groups: ' . SettingGroup::count());
    }
}