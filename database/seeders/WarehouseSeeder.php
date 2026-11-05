<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WarehouseSeeder extends Seeder
{
    /**
     * 2 مخازن لكل فرع = 14 مخزن إجمالاً:
     *  - مخزن رئيسي (is_default=true)
     *  - مخزن احتياطي
     * يُحدَّث primary_warehouse_id للفرع ليشير للرئيسي.
     */
    public function run(): void
    {
        $branches = Branch::all();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No branches found');
            return;
        }

        // مدن لكل فرع
        $cityMap = [
            1 => ['الرياض', 'الرياض', 24.7136, 46.6753],
            2 => ['جدة',   'جدة',   21.4858, 39.1925],
            3 => ['الدمام','الدمام',26.4207, 50.0888],
            4 => ['مكة المكرمة', 'مكة', 21.3891, 39.8579],
            5 => ['المدينة المنورة', 'المدينة', 24.5247, 39.5692],
            6 => ['الرياض', 'الرياض', 24.7136, 46.6753],
            7 => ['الخبر',  'الخبر', 26.2172, 50.1971],
        ];

        DB::transaction(function () use ($branches, $cityMap) {
            foreach ($branches as $branch) {
                $cityInfo = $cityMap[$branch->id] ?? ['الرياض', 'الرياض', 24.7136, 46.6753];
                [$city, $cityShort, $lat, $lng] = $cityInfo;

                // ═══════════════════════════════════════════════════════
                // 1) Primary warehouse
                // ═══════════════════════════════════════════════════════
                $primary = Warehouse::firstOrCreate(
                    [
                        'branch_id'  => $branch->id,
                        'is_default' => true,
                    ],
                    [
                        'name'          => "المستودع الرئيسي - {$cityShort}",
                        'code'          => 'WH-P-' . str_pad($branch->id, 3, '0', STR_PAD_LEFT),
                        'description'   => "المستودع الرئيسي لفرع {$branch->id}",
                        'country'       => 'السعودية',
                        'city'          => $city,
                        'address'       => "المنطقة الصناعية - {$city}",
                        'postal_code'   => '1' . rand(1000, 9999),
                        'latitude'      => $lat + (rand(-100, 100) / 10000),
                        'longitude'     => $lng + (rand(-100, 100) / 10000),
                        'contact_name'  => $branch->user?->full_name,
                        'contact_email' => $branch->user?->email,
                        'contact_phone' => $branch->user?->phone,
                        'operating_hours' => [
                            'sun' => '08:00-18:00',
                            'mon' => '08:00-18:00',
                            'tue' => '08:00-18:00',
                            'wed' => '08:00-18:00',
                            'thu' => '08:00-18:00',
                            'fri' => 'closed',
                            'sat' => '10:00-16:00',
                        ],
                        'off_days'      => ['friday'],
                        'is_active'     => true,
                        'position'      => 1,
                    ]
                );

                // ═══════════════════════════════════════════════════════
                // 2) Secondary warehouse (overflow)
                // ═══════════════════════════════════════════════════════
                Warehouse::firstOrCreate(
                    [
                        'branch_id'  => $branch->id,
                        'code'       => 'WH-S-' . str_pad($branch->id, 3, '0', STR_PAD_LEFT),
                    ],
                    [
                        'name'          => "المستودع الاحتياطي - {$cityShort}",
                        'description'   => 'مخزن احتياطي للفائض',
                        'country'       => 'السعودية',
                        'city'          => $city,
                        'address'       => "منطقة التخزين الثانوية - {$city}",
                        'postal_code'   => '2' . rand(1000, 9999),
                        'latitude'      => $lat + (rand(-200, 200) / 10000),
                        'longitude'     => $lng + (rand(-200, 200) / 10000),
                        'contact_name'  => $branch->user?->full_name,
                        'contact_email' => $branch->user?->email,
                        'contact_phone' => $branch->user?->phone,
                        'is_default'    => false,
                        'is_active'     => true,
                        'position'      => 2,
                    ]
                );

                // ═══════════════════════════════════════════════════════
                // 3) Update branch primary_warehouse_id
                // ═══════════════════════════════════════════════════════
                if (!$branch->primary_warehouse_id) {
                    $branch->update(['primary_warehouse_id' => $primary->id]);
                }
            }
        });

        $this->command->info('✅ Warehouses: ' . Warehouse::count() . ' (2 per branch × ' . $branches->count() . ' branches)');
    }
}