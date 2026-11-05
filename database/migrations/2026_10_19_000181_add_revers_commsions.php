<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ إعادة حساب balance_before/after لكل حركة
        //    بناءً على نوع الرصيد المتأثر + الحركات التراكمية

        $wallets = DB::table('wallets')->pluck('id');

        foreach ($wallets as $walletId) {
            $transactions = DB::table('wallet_transactions')
                ->where('wallet_id', $walletId)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            // ✅ تتبع رصيدين منفصلين
            $availableBalance = 0;
            $pendingBalance   = 0;

            foreach ($transactions as $tx) {
                $type = $tx->affects_balance_type ?? 'available';
                $amount = (float) $tx->amount;

                if ($type === 'pending') {
                    $before = $pendingBalance;
                    $pendingBalance += $amount;
                    $after = $pendingBalance;
                } elseif ($type === 'available') {
                    $before = $availableBalance;
                    $availableBalance += $amount;
                    $after = $availableBalance;
                } else {
                    // none — لا نعدّل
                    $before = null;
                    $after = null;
                }

                DB::table('wallet_transactions')
                    ->where('id', $tx->id)
                    ->update([
                        'balance_before' => $before ?? $tx->balance_before,
                        'balance_after'  => $after ?? $tx->balance_after,
                    ]);
            }
        }
    }

    public function down(): void
    {
        // لا شيء
    }
};