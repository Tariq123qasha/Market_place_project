<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchBalance;
use App\Models\BranchEarning;
use App\Models\CommissionStructure;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BranchFinanceSeeder extends Seeder
{
    /**
     * إنشاء:
     *  - BranchBalance لكل فرع
     *  - BranchEarning لكل SubOrder
     *  - (CommissionStructure موجود بالفعل من Phase 1)
     */
    public function run(): void
    {
        $branches = Branch::all();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No branches found');
            return;
        }

        DB::transaction(function () use ($branches) {
            // ═══════════════════════════════════════════════════════════
            // 1) Branch balances
            // ═══════════════════════════════════════════════════════════
            foreach ($branches as $branch) {
                BranchBalance::firstOrCreate(
                    ['branch_id' => $branch->id],
                    [
                        'available_balance' => 1000.00,
                        'pending_balance'   => 500.00,
                        'total_earned'      => 0,
                        'total_withdrawn'   => 0,
                        'last_payout_at'    => null,
                    ]
                );
            }

            // ═══════════════════════════════════════════════════════════
            // 2) Branch earnings from existing sub-orders
            // ═══════════════════════════════════════════════════════════
            $subOrders = SubOrder::whereDoesntHave('branchEarning')->get();

            foreach ($subOrders as $subOrder) {
                $branch = $subOrder->branch;
                if (!$branch) continue;

                $walletId = $branch->user?->wallet?->id;

                $orderAmount = (float) $subOrder->grand_total;
                $commissionRate = (float) ($subOrder->commission_rate ?? 10.00);
                $commissionAmount = round($orderAmount * $commissionRate / 100, 2);
                $earningAmount = round($orderAmount - $commissionAmount, 2);

                // 85% pending, 15% available
                $status = rand(1, 100) <= 85 ? 'pending' : 'available';

                BranchEarning::create([
                    'branch_id'              => $branch->id,
                    'wallet_id'              => $walletId,
                    'sub_order_id'           => $subOrder->id,
                    'order_amount'           => $orderAmount,
                    'commission_rate'        => $commissionRate,
                    'commission_amount'      => $commissionAmount,
                    'shipping_cost'          => (float) $subOrder->shipping_total,
                    'earning_amount'         => $earningAmount,
                    'total_cost'             => 0,
                    'profit_after_cost'      => $earningAmount,
                    'status'                 => $status,
                    'is_cod'                 => $subOrder->order?->payment_method === 'cash_on_delivery',
                    'wallet_credited'        => false,
                    // 'commission_reversed'    => false,  // column not in DB
                    'order_delivered_at'     => null,
                    'holding_period_ends_at' => null,
                    'released_at'            => null,
                    'wallet_transaction_id'  => null,
                ]);
            }
        });

        $this->reportSummary();
    }

    private function reportSummary(): void
    {
        $this->command->info('✅ Branch finance seeded:');
        $this->command->table(
            ['Entity', 'Count', 'Total Amount'],
            [
                [
                    'Branch balances',
                    BranchBalance::count(),
                    number_format(BranchBalance::sum('available_balance'), 2) . ' SAR',
                ],
                [
                    'Branch earnings',
                    BranchEarning::count(),
                    number_format(BranchEarning::sum('earning_amount'), 2) . ' SAR',
                ],
                [
                    'Pending earnings',
                    BranchEarning::where('status', 'pending')->count(),
                    number_format(BranchEarning::where('status', 'pending')->sum('earning_amount'), 2) . ' SAR',
                ],
                [
                    'Available earnings',
                    BranchEarning::where('status', 'available')->count(),
                    number_format(BranchEarning::where('status', 'available')->sum('earning_amount'), 2) . ' SAR',
                ],
                [
                    'Commission structures',
                    CommissionStructure::count(),
                    '—',
                ],
            ]
        );
    }
}