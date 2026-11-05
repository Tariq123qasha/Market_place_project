<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WithdrawalRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawalRequestSeeder extends Seeder
{
    /**
     * طلبات سحب من محافظ الفروع
     */
    public function run(): void
    {
        $branchWallets = Wallet::whereHas('user', function ($q) {
            $q->where('user_type', 'branch');
        })->take(5)->get();

        if ($branchWallets->isEmpty()) {
            $this->command->warn('⏭️ No branch wallets');
            return;
        }

        $statuses = ['pending', 'processing', 'completed', 'completed', 'cancelled'];
        $created = 0;

        foreach ($branchWallets as $idx => $wallet) {
            // Skip if wallet already has withdrawal requests
            if (WithdrawalRequest::where('wallet_id', $wallet->id)->exists()) {
                continue;
            }

            // Only request if wallet has enough balance
            if ($wallet->available_balance < 500) continue;

            DB::transaction(function () use ($wallet, $idx, $statuses, &$created) {
                $branch = Branch::where('user_id', $wallet->user_id)->first();
                if (!$branch) return;

                $status = $statuses[$idx % count($statuses)];
                $amount = rand(300, 1000);
                $fee = round($amount * 0.02, 2);
                $netAmount = round($amount - $fee, 2);
                $createdAt = now()->subDays(rand(1, 20));

                // Process based on status
                $reviewedBy = null;
                $reviewedAt = null;
                $processedAt = null;
                $externalRef = null;

                if (in_array($status, ['processing', 'completed'], true)) {
                    $reviewedBy = User::where('user_type', 'super_admin')->value('id');
                    $reviewedAt = $createdAt->copy()->addHours(24);
                }

                if ($status === 'completed') {
                    $processedAt = $reviewedAt->copy()->addHours(48);
                    $externalRef = 'TRF-OUT-' . strtoupper(Str::random(10));
                }

                WithdrawalRequest::create([
                    'withdrawal_number' => 'WTH-' . $createdAt->format('Ymd') . '-' . strtoupper(Str::random(6)),
                    'wallet_id'         => $wallet->id,
                    'branch_id'         => $branch->id,
                    'amount'            => $amount,
                    'fee'               => $fee,
                    'net_amount'        => $netAmount,
                    'method'            => 'bank_transfer',
                    'bank_name'         => $branch->bank_name ?? 'الراجحي',
                    'bank_iban'         => $branch->bank_iban ?? 'SA0000000000000000000000',
                    'bank_account_name' => $branch->bank_account_name ?? $branch->user?->full_name,
                    'bank_swift_code'   => 'RJHISARI',
                    'status'            => $status,
                    'reviewed_by'       => $reviewedBy,
                    'reviewed_at'       => $reviewedAt,
                    'review_notes'      => $status === 'completed' ? 'تم التحويل بنجاح' : null,
                    'external_reference'=> $externalRef,
                    'processed_at'      => $processedAt,
                    'failure_reason'    => $status === 'cancelled' ? 'طلب من الفرع' : null,
                    'created_at'        => $createdAt,
                    'updated_at'        => $processedAt ?? $reviewedAt ?? $createdAt,
                ]);

                // Adjust wallet if completed (freeze amount during processing, deduct on complete)
                if ($status === 'completed') {
                    $wallet->decrement('available_balance', $amount);
                    $wallet->increment('total_withdrawn', $amount);
                } elseif (in_array($status, ['pending', 'processing'], true)) {
                    // Freeze (but keep available for simplicity in seed)
                }

                $created++;
            });
        }

        $this->command->info('');
        $this->command->info("✅ Withdrawal requests: {$created} new, " . WithdrawalRequest::count() . " total");
    }
}