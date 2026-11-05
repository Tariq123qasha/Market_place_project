<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\CommissionStructure;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommissionStructureSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('user_type', 'super_admin')->first()?->id;

        // ═══════════════════════════════════════════════════════════
        // 1) Platform default (fallback)
        // ═══════════════════════════════════════════════════════════
        CommissionStructure::firstOrCreate(
            [
                'scope_type' => 'platform',
                'scope_id'   => null,
                'type'       => 'percentage',
            ],
            [
                'name'              => 'العمولة الافتراضية للمنصة',
                'description'       => '10% على جميع الطلبات',
                'percentage_rate'   => 10.00,
                'fixed_amount'      => 0,
                'tiers'             => null,
                'priority'          => 0,
                'is_active'         => true,
                'apply_to_shipping' => false,
                'created_by'        => $adminId,
            ]
        );

        // ═══════════════════════════════════════════════════════════
        // 2) Per-branch structures (8% for premium, 12% for basic)
        // ═══════════════════════════════════════════════════════════
        foreach (Branch::all() as $branch) {
            $rate = $branch->plan === 'premium' ? 8.00 : 12.00;

            CommissionStructure::firstOrCreate(
                [
                    'scope_type' => 'branch',
                    'scope_id'   => $branch->id,
                    'type'       => 'percentage',
                ],
                [
                    'name'              => "عمولة فرع #{$branch->id} ({$branch->plan})",
                    'description'       => "عمولة مخصصة للفرع - {$rate}%",
                    'percentage_rate'   => $rate,
                    'fixed_amount'      => 0,
                    'tiers'             => null,
                    'priority'          => 10,
                    'is_active'         => true,
                    'apply_to_shipping' => false,
                    'created_by'        => $adminId,
                ]
            );
        }

        $this->command->info('✅ Commission structures: ' . CommissionStructure::count());
    }
}