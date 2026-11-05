<?php

namespace Database\Seeders;

use App\Models\SupportDepartment;
use Illuminate\Database\Seeder;

class SupportDepartmentsSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'الطلبات',     'code' => 'orders',    'description' => 'استفسارات ومشاكل الطلبات', 'is_active' => true, 'auto_assignment' => true],
            ['name' => 'المدفوعات',   'code' => 'payments',  'description' => 'مشاكل الدفع والاسترداد',   'is_active' => true, 'auto_assignment' => true],
            ['name' => 'الشحن',       'code' => 'shipping',  'description' => 'مشاكل الشحن والتوصيل',     'is_active' => true, 'auto_assignment' => true],
            ['name' => 'المنتجات',    'code' => 'products',  'description' => 'استفسارات عن المنتجات',    'is_active' => true, 'auto_assignment' => true],
            ['name' => 'تقني',        'code' => 'technical', 'description' => 'مشاكل تقنية في المنصة',    'is_active' => true, 'auto_assignment' => true],
            ['name' => 'عام',         'code' => 'general',   'description' => 'استفسارات عامة',           'is_active' => true, 'auto_assignment' => true],
            ['name' => 'اللوجستيات',  'code' => 'logistics', 'description' => 'بلاغات المندوبين اللوجستية','is_active' => true, 'auto_assignment' => true],
        ];

        foreach ($departments as $dept) {
            SupportDepartment::firstOrCreate(
                ['code' => $dept['code']],
                $dept
            );
        }

        $this->command->info('✅ Support departments: ' . SupportDepartment::count());
    }
}