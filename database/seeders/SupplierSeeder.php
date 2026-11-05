<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::where('status', 'active')->get();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No branches found');
            return;
        }

        $supplierNames = [
            ['name' => 'شركة الإمداد الأولى', 'company' => 'First Supply Co.'],
            ['name' => 'مؤسسة التوريد الحديثة', 'company' => 'Modern Supply Est.'],
            ['name' => 'شركة النخبة للتوريدات', 'company' => 'Elite Supply Co.'],
        ];

        $created = 0;

        foreach ($branches as $branch) {
            foreach ($supplierNames as $idx => $data) {
                Supplier::firstOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'name'      => $data['name'],
                    ],
                    [
                        'company_name'    => $data['company'],
                        'email'           => 'supplier' . ($idx + 1) . '.branch' . $branch->id . '@supplier.test',
                        'phone'           => '+9665600000' . str_pad($branch->id * 10 + $idx, 2, '0', STR_PAD_LEFT),
                        'phone_alternate' => null,
                        'country'         => 'السعودية',
                        'city'            => 'الرياض',
                        'address'         => 'المنطقة الصناعية',
                        'contact_person'  => 'مسؤول التوريد',
                        'contact_position'=> 'مدير المبيعات',
                        'tax_number'      => '3' . rand(10000000000000, 99999999999999),
                        'payment_terms'   => '30 يوم',
                        'notes'           => null,
                        'is_active'       => true,
                    ]
                );
                $created++;
            }
        }

        $this->command->info("✅ Suppliers: {$created} new, " . Supplier::count() . " total");
    }
}