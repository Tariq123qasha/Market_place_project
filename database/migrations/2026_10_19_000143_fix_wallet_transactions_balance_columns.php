<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        $wallets = DB::table('wallets')->pluck('id');

        $fixedCount = 0;
        $warnings   = [];

        foreach ($wallets as $walletId) {

            $transactions = DB::table('wallet_transactions')
                ->where('wallet_id', $walletId)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            // ✅ رصيدان منفصلان يتراكمان
            $availableBalance = 0;
            $pendingBalance   = 0;

            foreach ($transactions as $tx) {

                $type   = $tx->affects_balance_type ?: $this->inferBalanceType($tx->type);
                $amount = (float) $tx->amount;

                // ═══════════════════════════════════════════════════════
                // الحالات:
                //  - earning_release: يخرج من pending، يدخل إلى available
                //  - الباقي: يُطبَّق على رصيد واحد
                // ═══════════════════════════════════════════════════════

                if ($tx->type === 'earning_release') {
                    // ✅ خروج من pending
                    $pendingBalance -= $amount;
                    // ✅ دخول إلى available
                    $before = $availableBalance;
                    $availableBalance += $amount;
                    $after = $availableBalance;
                    $type = 'available';

                } elseif ($type === 'pending') {
                    $before = $pendingBalance;
                    $pendingBalance += $amount;
                    $after = $pendingBalance;

                } elseif ($type === 'available') {
                    $before = $availableBalance;
                    $availableBalance += $amount;
                    $after = $availableBalance;

                } else {
                    // none / frozen — لا نُعدّل
                    $before = $tx->balance_before;
                    $after  = $tx->balance_after;
                }

                DB::table('wallet_transactions')
                    ->where('id', $tx->id)
                    ->update([
                        'affects_balance_type' => $type,
                        'balance_before'       => round($before, 2),
                        'balance_after'        => round($after, 2),
                    ]);

                $fixedCount++;
            }

            // ✅ تحقق نهائي: هل آخر رصيد يُطابق wallet?
            $wallet = DB::table('wallets')->where('id', $walletId)->first();

            if (abs($availableBalance - (float) $wallet->available_balance) > 0.01) {
                $warnings[] = "⚠️ Wallet #{$walletId}: available — محسوب: {$availableBalance} | فعلي: {$wallet->available_balance}";
            }

            if (abs($pendingBalance - (float) $wallet->pending_balance) > 0.01) {
                $warnings[] = "⚠️ Wallet #{$walletId}: pending — محسوب: {$pendingBalance} | فعلي: {$wallet->pending_balance}";
            }
        }

        // ✅ تسجيل النتائج
        Log::info("✅ Wallet transactions fixed: {$fixedCount} حركة");

        if (!empty($warnings)) {
            foreach ($warnings as $warning) {
                Log::warning($warning);
            }
        }
    }

    public function down(): void
    {
        // لا شيء
    }

    // ═══════════════════════════════════════════════════════════════
    // ✅ خريطة استنتاج affects_balance_type من type
    // ═══════════════════════════════════════════════════════════════
    private function inferBalanceType(string $type): string
    {
        return match ($type) {
            // ═══ Pending ═══
            'earning' => 'pending',

            // ═══ معلوماتي فقط ═══
            'cod_earning_info' => 'none',

            // ═══ Frozen ═══
            'withdrawal_freeze' => 'frozen',

            // ═══ Available (الافتراضي) ═══
            'deposit',
            'withdrawal',
            'refund',
            'spending',
            'bonus',
            'adjustment',
            'transfer_in',
            'transfer_out',
            'earning_release',      // يُعالج بشكل خاص أعلاه
            'earning_reversal',     // يُعالج بشكل خاص أدناه
            'commission_charge',
            'commission_refund',
            'commission_credit',
            'commission_reversal',
            'return_shipping',
            'cod_collection',
            'platform_credit',
            'platform_debit' => 'available',

            default => 'available',
        };
    }
};