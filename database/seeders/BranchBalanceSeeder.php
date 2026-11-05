<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchBalance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BranchBalanceSeeder extends Seeder
{
    /**
     * يُنشئ رصيد فرع لكل فرع نشط
     * (مستقل عن DemoDataSeeder — يعمل في الإنتاج أيضاً)
     */
    public function run(): void
    {
        $branches = Branch::where('status', 'active')->get();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No active branches');
            return;
        }

        $created = 0;
        $updated = 0;

        foreach ($branches as $branch) {
            $existing = BranchBalance::where('branch_id', $branch->id)->first();

            if ($existing) {
                $updated++;
                continue;
            }

            BranchBalance::create([
                'branch_id'         => $branch->id,
                'available_balance' => 0.00,
                'pending_balance'   => 0.00,
                'total_earned'      => 0.00,
                'total_withdrawn'   => 0.00,
                'last_payout_at'    => null,
            ]);

            $created++;
        }

        $this->command->info('');
        $this->command->info("✅ Branch balances: {$created} new, {$updated} existing");
        $this->command->info('   Total: ' . BranchBalance::count());
    }
}