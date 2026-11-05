<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletTransactionSeeder extends Seeder
{
    /**
     * يُنشئ معاملات محفظة واقعية لكل مستخدم له محفظة:
     *  - إيداع افتتاحي
     *  - رصيد بدئي
     *  - معاملات من الطلبات (شراء/استرداد)
     *  - معاملات من الأرباح (للأفرع)
     */
    public function run(): void
    {
        $wallets = Wallet::all();

        if ($wallets->isEmpty()) {
            $this->command->warn('⏭️ No wallets found. Run DemoDataSeeder first.');
            return;
        }

        $created = 0;

        foreach ($wallets as $wallet) {
            // Skip if wallet already has transactions
            if (WalletTransaction::where('wallet_id', $wallet->id)->exists()) {
                continue;
            }

            try {
                DB::transaction(function () use ($wallet, &$created) {
                    $this->seedWalletTransactions($wallet, $created);
                });
            } catch (\Throwable $e) {
                $this->command->error("  ❌ Wallet #{$wallet->id}: {$e->getMessage()}");
            }
        }

        $this->reportSummary($created);
    }

    private function seedWalletTransactions(Wallet $wallet, int &$created): void
    {
        $user = $wallet->user;
        if (!$user) return;

        $balance = 0.00;
        $totalCredited = 0.00;
        $totalDebited = 0.00;
        $totalEarned = 0.00;
        $totalSpent = 0.00;
        $totalWithdrawn = 0.00;

        // ═══════════════════════════════════════════════════════════
        // Customer wallet transactions
        // ═══════════════════════════════════════════════════════════
        if ($user->user_type === 'customer') {
            $transactions = $this->buildCustomerTransactions($user);
        }
        // ═══════════════════════════════════════════════════════════
        // Branch wallet transactions
        // ═══════════════════════════════════════════════════════════
        elseif ($user->user_type === 'branch') {
            $transactions = $this->buildBranchTransactions($user);
        }
        // ═══════════════════════════════════════════════════════════
        // Delivery agent wallet transactions
        // ═══════════════════════════════════════════════════════════
        elseif ($user->user_type === 'delivery_agent') {
            $transactions = $this->buildAgentTransactions($user);
        }
        else {
            $transactions = [];
        }

        // ═══════════════════════════════════════════════════════════
        // Insert transactions chronologically
        // ═══════════════════════════════════════════════════════════
        usort($transactions, fn($a, $b) => $a['created_at'] <=> $b['created_at']);

        foreach ($transactions as $tx) {
            $balanceBefore = $balance;
            $balanceAfter = round($balance + $tx['amount'], 2);
            if ($balanceAfter < 0) $balanceAfter = 0; // Prevent negative

            WalletTransaction::create([
                'transaction_id'       => $tx['transaction_id'],
                'wallet_id'            => $wallet->id,
                'type'                 => $tx['type'],
                'affects_balance_type' => $tx['affects_balance_type'] ?? 'available',
                'amount'               => $tx['amount'],
                'balance_before'       => $balanceBefore,
                'balance_after'        => $balanceAfter,
                'status'               => 'completed',
                'reference_type'       => $tx['reference_type'] ?? null,
                'reference_id'         => $tx['reference_id'] ?? null,
                'description'          => $tx['description'],
                'external_reference'   => $tx['external_reference'] ?? null,
                'counterparty_wallet_id' => $tx['counterparty_wallet_id'] ?? null,
                'created_by'           => null,
                'ip_address'           => '127.0.0.1',
                'created_at'           => $tx['created_at'],
                'updated_at'           => $tx['created_at'],
            ]);

            $balance = $balanceAfter;

            if ($tx['amount'] > 0) {
                $totalCredited += $tx['amount'];
            } else {
                $totalDebited += abs($tx['amount']);
            }

            if (in_array($tx['type'], ['deposit', 'earning', 'refund', 'bonus', 'commission_refund'])) {
                $totalEarned += max(0, $tx['amount']);
            }
            if (in_array($tx['type'], ['spending', 'withdrawal', 'commission_charge', 'penalty'])) {
                $totalSpent += abs($tx['amount']);
            }
            if ($tx['type'] === 'withdrawal') {
                $totalWithdrawn += abs($tx['amount']);
            }

            $created++;
        }

        // ═══════════════════════════════════════════════════════════
        // Update wallet balances to match
        // ═══════════════════════════════════════════════════════════
        $wallet->update([
            'available_balance'   => round($balance, 2),
            'total_deposited'     => round($totalCredited, 2),
            'total_withdrawn'     => round($totalWithdrawn, 2),
            'total_earned'        => round($totalEarned, 2),
            'total_spent'         => round($totalSpent, 2),
            'last_transaction_at' => now(),
        ]);
    }

    // ══════════════════════════════════════════════════════════════
    // Customer transactions (deposits + purchases + refunds)
    // ══════════════════════════════════════════════════════════════
    private function buildCustomerTransactions(User $user): array
    {
        $transactions = [];

        // 1) Initial deposit
        $initialAmount = rand(500, 1500);
        $transactions[] = [
            'transaction_id' => 'WTX-DEP-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'type'           => 'deposit',
            'amount'         => $initialAmount,
            'description'    => 'إيداع افتتاحي للمحفظة',
            'reference_type' => 'deposit',
            'created_at'     => now()->subDays(rand(30, 60)),
        ];

        // 2) Sample spending transactions
        $spendingCount = rand(0, 3);
        for ($i = 0; $i < $spendingCount; $i++) {
            $amount = rand(50, 500);
            $transactions[] = [
                'transaction_id' => 'WTX-SPN-' . date('Ymd') . '-' . strtoupper(Str::random(6)) . $i,
                'type'           => 'spending',
                'amount'         => -$amount,
                'description'    => 'دفع مقابل طلب',
                'reference_type' => 'order',
                'reference_id'   => null,
                'created_at'     => now()->subDays(rand(1, 29))->subHours(rand(0, 23)),
            ];
        }

        // 3) Occasional refund
        if (rand(0, 1)) {
            $amount = rand(50, 300);
            $transactions[] = [
                'transaction_id' => 'WTX-RFD-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                'type'           => 'refund',
                'amount'         => $amount,
                'description'    => 'استرداد مبلغ طلب',
                'reference_type' => 'refund',
                'created_at'     => now()->subDays(rand(1, 20)),
            ];
        }

        return $transactions;
    }

    // ══════════════════════════════════════════════════════════════
    // Branch transactions (earnings + withdrawals)
    // ══════════════════════════════════════════════════════════════
    private function buildBranchTransactions(User $user): array
    {
        $transactions = [];

        // 1) Initial deposit
        $transactions[] = [
            'transaction_id' => 'WTX-DEP-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'type'           => 'deposit',
            'amount'         => rand(2000, 5000),
            'description'    => 'رصيد افتتاحي للفرع',
            'reference_type' => 'deposit',
            'created_at'     => now()->subDays(rand(30, 60)),
        ];

        // 2) Earnings from orders
        $earningsCount = rand(2, 5);
        for ($i = 0; $i < $earningsCount; $i++) {
            $amount = rand(100, 800);
            $transactions[] = [
                'transaction_id' => 'WTX-ERN-' . date('Ymd') . '-' . strtoupper(Str::random(6)) . $i,
                'type'           => 'earning',
                'amount'         => $amount,
                'affects_balance_type' => 'pending',
                'description'    => 'أرباح من طلب',
                'reference_type' => 'branch_earning',
                'created_at'     => now()->subDays(rand(1, 29))->subHours(rand(0, 23)),
            ];
        }

        // 3) Commission charges
        $commissionCount = rand(1, 3);
        for ($i = 0; $i < $commissionCount; $i++) {
            $amount = rand(10, 100);
            $transactions[] = [
                'transaction_id' => 'WTX-CM-' . date('Ymd') . '-' . strtoupper(Str::random(6)) . $i,
               'type'           => 'spending',
                'amount'         => -$amount,
                'description'    => 'عمولة المنصة',
                'reference_type' => 'commission',
                'created_at'     => now()->subDays(rand(1, 25)),
            ];
        }

        // 4) Occasional withdrawal
        if (rand(0, 1)) {
            $transactions[] = [
                'transaction_id' => 'WTX-WTH-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                'type'           => 'withdrawal',
                'amount'         => -rand(200, 800),
                'description'    => 'طلب سحب أرباح',
                'reference_type' => 'withdrawal',
                'created_at'     => now()->subDays(rand(1, 15)),
            ];
        }

        return $transactions;
    }

    // ══════════════════════════════════════════════════════════════
    // Agent transactions (commissions + withdrawals)
    // ══════════════════════════════════════════════════════════════
    private function buildAgentTransactions(User $user): array
    {
        $transactions = [];

        // 1) Initial deposit
        $transactions[] = [
            'transaction_id' => 'WTX-DEP-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'type'           => 'deposit',
            'amount'         => rand(100, 500),
            'description'    => 'رصيد افتتاحي للمندوب',
            'reference_type' => 'deposit',
            'created_at'     => now()->subDays(rand(15, 30)),
        ];

        // 2) Commissions from deliveries
        $commissionsCount = rand(3, 8);
        for ($i = 0; $i < $commissionsCount; $i++) {
            $amount = rand(10, 30);
            $transactions[] = [
                'transaction_id' => 'WTX-ERN-' . date('Ymd') . '-' . strtoupper(Str::random(6)) . $i,
                'type'           => 'earning',
                'amount'         => $amount,
                'affects_balance_type' => 'pending',
                'description'    => "عمولة توصيل #{$i}",
                'reference_type' => 'delivery_commission',
                'created_at'     => now()->subDays(rand(1, 20))->subHours(rand(0, 23)),
            ];
        }

        // 3) Released earnings (available)
        $releasedCount = rand(1, 3);
        for ($i = 0; $i < $releasedCount; $i++) {
            $amount = rand(50, 200);
            $transactions[] = [
                'transaction_id' => 'WTX-REL-' . date('Ymd') . '-' . strtoupper(Str::random(6)) . $i,
                'type'           => 'earning_release',
                'amount'         => $amount,
                'description'    => 'تحرير أرباح معلقة',
                'reference_type' => 'delivery_commission',
                'created_at'     => now()->subDays(rand(1, 10)),
            ];
        }

        return $transactions;
    }

    private function reportSummary(int $created): void
    {
        $this->command->info('');
        $this->command->info("✅ Wallet transactions: {$created} new, " . WalletTransaction::count() . " total");
        $this->command->table(
            ['Type', 'Count'],
            WalletTransaction::selectRaw('type, COUNT(*) as total')
                ->groupBy('type')
                ->orderByDesc('total')
                ->get()
                ->map(fn($r) => [$r->type, $r->total])
                ->toArray()
        );
    }
}