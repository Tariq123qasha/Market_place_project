<?php

namespace App\Services;

use App\Models\User;
use App\Models\BranchEarning;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
class WalletService
{
    /**
     * إضافة رصيد للمحفظة (إيداع/أرباح/استرداد).
     */
public function credit(Wallet $wallet, float $amount, string $type, array $metadata = []): WalletTransaction
{
    if ($amount <= 0) {
        throw new \InvalidArgumentException('المبلغ يجب أن يكون أكبر من صفر');
    }

    return DB::transaction(function () use ($wallet, $amount, $type, $metadata) {
        $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

        // ✅ تحديد الرصيد المستهدف
        $balanceType = $this->resolveBalanceTypeForCredit($type);

        if ($balanceType === 'pending') {
            $before = (float) $wallet->pending_balance;
            $wallet->increment('pending_balance', $amount);
            $wallet->refresh();
            $after = (float) $wallet->pending_balance;
        } else {
            $before = (float) $wallet->available_balance;
            $wallet->increment('available_balance', $amount);
                  $wallet->increment('total_earned', $amount); 
            $wallet->refresh();
            $after = (float) $wallet->available_balance;
        }

        if (in_array($type, ['deposit', 'bonus'])) {
            $wallet->increment('total_deposited', $amount);
        }

        $wallet->update(['last_transaction_at' => now()]);

        return WalletTransaction::create([
            'transaction_id'         => $this->generateTransactionId(),
            'wallet_id'              => $wallet->id,
            'type'                   => $type,
            'affects_balance_type'   => $balanceType,  // ✅ جديد
            'amount'                 => $amount,
            'balance_before'         => $before,
            'balance_after'          => $after,
            'status'                 => 'completed',
            'reference_type'         => $metadata['reference_type'] ?? null,
            'reference_id'           => $metadata['reference_id'] ?? null,
            'description'            => $metadata['description'] ?? null,
            'external_reference'     => $metadata['external_reference'] ?? null,
            'counterparty_wallet_id' => $metadata['counterparty_wallet_id'] ?? null,
            'created_by'             => $metadata['created_by'] ?? auth()->id(),
            'ip_address'             => request()->ip(),
        ]);
    });
}

/**
 * ✅ تحديد نوع الرصيد الذي سيتأثر عند credit
 */
private function resolveBalanceTypeForCredit(string $type): string
{
    return match ($type) {
        'earning' => 'pending',
        default   => 'available',
    };
}/**
 * ✅ عكس العمولة: من محفظة المنصة → محفظة الفرع
 *
 * متى يُستدعى:
 * - عند الإلغاء من العميل (Wallet/Card)
 * - عند رفض/إلغاء الفرع (Wallet/Card)
 * - عند إرجاع منتج بعد التسليم (جميع الطرق)
 *
 * المنطق:
 * 1) Idempotency: هل عُكست مسبقاً؟
 * 2) خصم من محفظة المنصة (available_balance)
 * 3) إيداع في محفظة الفرع (available_balance)
 * 4) تسجيل حركتين
 *
 * الحمايات:
 * - Row Locking
 * - Idempotency
 * - معالجة العجز (إن لم يكن للمنصة رصيد كاف)
 *
 * @param BranchEarning $earning
 * @return bool نجاح
 */
public function revertCommissionFromPlatform(BranchEarning $earning): bool
{
    $commissionAmount = (float) $earning->commission_amount;

    // ═══════════════════════════════════════════════════════
    // 1) فحوصات أولية
    // ═══════════════════════════════════════════════════════
    if ($commissionAmount <= 0) {
        Log::info("[Commission Reversal] Commission = 0 — skip", [
            'earning_id' => $earning->id,
        ]);
        return true;
    }

    // ═══════════════════════════════════════════════════════
    // 2) Idempotency: هل عُكست مسبقاً؟
    // ═══════════════════════════════════════════════════════
    if ($earning->commission_reversed) {
        Log::info("[Commission Reversal] Already reversed", [
            'earning_id' => $earning->id,
        ]);
        return true;
    }

    // ═══════════════════════════════════════════════════════
    // 3) جلب المحافظ
    // ═══════════════════════════════════════════════════════
    $branchWallet = $earning->wallet;
    if (!$branchWallet) {
        Log::error("[Commission Reversal] Branch wallet missing", [
            'earning_id' => $earning->id,
        ]);
        return false;
    }

    $platformWallet = $this->getOrCreatePlatformWallet();
    if (!$platformWallet) {
        Log::error("[Commission Reversal] Platform wallet missing");
        return false;
    }

    Log::warning("💸 [Commission Reversal] START", [
        'earning_id'        => $earning->id,
        'commission_amount' => $commissionAmount,
        'branch_wallet_id'  => $branchWallet->id,
        'platform_wallet_id' => $platformWallet->id,
    ]);

    // ═══════════════════════════════════════════════════════
    // 4) DB Transaction
    // ═══════════════════════════════════════════════════════
    return DB::transaction(function () use ($branchWallet, $platformWallet, $commissionAmount, $earning) {

        // ───────────────────────────────────────────────
        // 4.1) قفل المحافظ
        // ───────────────────────────────────────────────
        $branch = Wallet::where('id', $branchWallet->id)->lockForUpdate()->first();
        $platform = Wallet::where('id', $platformWallet->id)->lockForUpdate()->first();

        if (!$branch || !$platform) {
            Log::error("[Commission Reversal] Failed to lock wallets");
            return false;
        }

        // ───────────────────────────────────────────────
        // 4.2) خصم من محفظة المنصة
        // ───────────────────────────────────────────────
        $platformBefore = (float) $platform->available_balance;

        if ($platform->available_balance >= $commissionAmount) {
            $platform->decrement('available_balance', $commissionAmount);
            $actualDeducted = $commissionAmount;
        } else {
            // ⚠️ عجز — اخصم كل ما هو متاح
            $actualDeducted = (float) $platform->available_balance;
            $platform->update(['available_balance' => 0]);

            Log::warning("[Commission Reversal] Platform shortfall", [
                'required'  => $commissionAmount,
                'available' => $actualDeducted,
                'shortfall' => $commissionAmount - $actualDeducted,
            ]);
        }

        // ✅ خصم من total_earned
        if ($platform->total_earned >= $actualDeducted) {
            $platform->decrement('total_earned', $actualDeducted);
        } else {
            $platform->update(['total_earned' => 0]);
        }

        $platform->update(['last_transaction_at' => now()]);
        $platform->refresh();
// ═══════════════════════════════════════════════════════
// 4.3) تسجيل الحركة على المنصة
// ═══════════════════════════════════════════════════════
WalletTransaction::create([
    'transaction_id'       => 'WTX-CRV-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
    'wallet_id'            => $platform->id,
    'type'                 => 'commission_reversal',
    'affects_balance_type' => 'available',  // ✅ للمنصة: خصم من available_balance
    'amount'               => -$actualDeducted,
    'balance_before'       => $platformBefore,
    'balance_after'        => $platform->available_balance,
    'status'               => 'completed',
    'reference_type'       => 'commission_reversal',
    'reference_id'         => $earning->id,
    'description'          => "عكس عمولة — SubOrder #{$earning->sub_order_id}",
    'ip_address'           => request()?->ip(),
]);

        // ───────────────────────────────────────────────
        // 4.4) إيداع في محفظة الفرع
        // ───────────────────────────────────────────────
        $branchBefore = (float) $branch->available_balance;

        $branch->increment('available_balance', $actualDeducted);
        $branch->update(['last_transaction_at' => now()]);
        $branch->refresh();

       // ═══════════════════════════════════════════════════════
// 4.5) تسجيل الحركة على الفرع
// ═══════════════════════════════════════════════════════
WalletTransaction::create([
    'transaction_id'       => 'WTX-CRV-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
    'wallet_id'            => $branch->id,
    'type'                 => 'commission_refund',
    'affects_balance_type' => 'available',  // ✅ للفرع: إيداع في available_balance
    'amount'               => $actualDeducted,
    'balance_before'       => $branchBefore,
    'balance_after'        => $branch->available_balance,
    'status'               => 'completed',
    'reference_type'       => 'commission_reversal',
    'reference_id'         => $earning->id,
    'description'          => "استرداد عمولة — SubOrder #{$earning->sub_order_id}",
    'ip_address'           => request()?->ip(),
]);

        // ───────────────────────────────────────────────
        // 4.6) تحديث Earning (Idempotency)
        // ───────────────────────────────────────────────
        $earning->update([
            'commission_reversed' => true,
            'commission_reversed_at' => now(),
        ]);

        Log::warning("✅ [Commission Reversal] COMPLETE", [
            'earning_id'       => $earning->id,
            'amount_reverted'  => $actualDeducted,
            'platform_after'   => $platform->available_balance,
            'branch_after'     => $branch->available_balance,
        ]);

        return true;
    });
}
/**
 * ✅ تحويل مبلغ بين محفظتين — مع السماح بالرصيد السلبي
 *
 * يُستخدم في حالات التسويات المالية الإلزامية (استبدال، عكس عمولة)
 * حيث لا يمكن للطرف الامتناع عن الدفع.
 *
 * @param Wallet $from      المحفظة الدافعة
 * @param Wallet $to        المحفظة المستقبلة
 * @param float $amount     المبلغ (موجب)
 * @param string $typeFrom  نوع الحركة على الدافع
 * @param string $typeTo    نوع الحركة على المستقبل
 * @param array $metadata   بيانات إضافية
 */
public function transferWithNegative(
    Wallet $from,
    Wallet $to,
    float $amount,
    string $typeFrom,
    string $typeTo,
    array $metadata = []
): void {
    if ($amount <= 0) {
        throw new \InvalidArgumentException('المبلغ يجب أن يكون أكبر من صفر');
    }

    DB::transaction(function () use ($from, $to, $amount, $typeFrom, $typeTo, $metadata) {
        $from = Wallet::lockForUpdate()->find($from->id);
        $to = Wallet::lockForUpdate()->find($to->id);

        if (!$from || !$to) {
            throw new \Exception('محفظة غير موجودة');
        }

        // ✅ تسجيل الحالة قبل
        $fromBefore = (float) $from->available_balance;
        $toBefore = (float) $to->available_balance;

        // ✅ خصم بدون فحص (يسمح بالسالب)
        $from->decrement('available_balance', $amount);
        $from->refresh();

        // ✅ إضافة للطرف الآخر
        $to->increment('available_balance', $amount);
        $to->refresh();

        // ✅ تحديث total_spent للمحفظة الدافعة
        $from->increment('total_spent', $amount);

        // ✅ سجل الحركة على الدافع
        WalletTransaction::create([
            'transaction_id'         => $this->generateTransactionId(),
            'wallet_id'              => $from->id,
            'type'                   => $typeFrom,
            'affects_balance_type'   => 'available',
            'amount'                 => -$amount,
            'balance_before'         => $fromBefore,
            'balance_after'          => $from->available_balance,
            'status'                 => 'completed',
            'reference_type'         => $metadata['reference_type'] ?? null,
            'reference_id'           => $metadata['reference_id'] ?? null,
            'description'            => $metadata['description_from'] ?? null,
            'ip_address'             => request()?->ip(),
        ]);

        // ✅ سجل الحركة على المستقبل
        WalletTransaction::create([
            'transaction_id'         => $this->generateTransactionId(),
            'wallet_id'              => $to->id,
            'type'                   => $typeTo,
            'affects_balance_type'   => 'available',
            'amount'                 => $amount,
            'balance_before'         => $toBefore,
            'balance_after'          => $to->available_balance,
            'status'                 => 'completed',
            'reference_type'         => $metadata['reference_type'] ?? null,
            'reference_id'           => $metadata['reference_id'] ?? null,
            'description'            => $metadata['description_to'] ?? null,
            'ip_address'             => request()?->ip(),
        ]);

        // ⚠️ تنبيه إداري إذا الرصيد أصبح سالباً
        if ($from->available_balance < 0) {
            \Log::warning("⚠️ محفظة #{$from->id} أصبحت سالبة بعد التسوية", [
                'wallet_id'   => $from->id,
                'balance'     => $from->available_balance,
                'amount'      => $amount,
                'reference'   => $metadata['reference_id'] ?? null,
            ]);
        }
    });
}
    /**
     * خصم رصيد من المحفظة (سحب/شراء/رسوم).
     */
  public function debit(Wallet $wallet, float $amount, string $type, array $metadata = []): WalletTransaction
{
    if ($amount <= 0) {
        throw new \InvalidArgumentException('المبلغ يجب أن يكون أكبر من صفر');
    }

    return DB::transaction(function () use ($wallet, $amount, $type, $metadata) {
        $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

        if ($wallet->available_balance < $amount) {
            throw new \Exception('الرصيد المتاح غير كافٍ');
        }

        $before = (float) $wallet->available_balance;
        $wallet->decrement('available_balance', $amount);
        $wallet->refresh();
        $after = (float) $wallet->available_balance;

        if ($type === 'withdrawal') {
            $wallet->increment('total_withdrawn', $amount);
        }
        if ($type === 'spending') {
            $wallet->increment('total_spent', $amount);
        }

        $wallet->update(['last_transaction_at' => now()]);

        return WalletTransaction::create([
            'transaction_id'         => $this->generateTransactionId(),
            'wallet_id'              => $wallet->id,
            'type'                   => $type,
            'affects_balance_type'   => 'available',  // ✅ debit دائماً من available
            'amount'                 => -$amount,
            'balance_before'         => $before,
            'balance_after'          => $after,
            'status'                 => 'completed',
            'reference_type'         => $metadata['reference_type'] ?? null,
            'reference_id'           => $metadata['reference_id'] ?? null,
            'description'            => $metadata['description'] ?? null,
            'external_reference'     => $metadata['external_reference'] ?? null,
            'created_by'             => $metadata['created_by'] ?? auth()->id(),
            'ip_address'             => request()->ip(),
        ]);
    });
}

    /**
     * تحرير أرباح معلقة إلى رصيد متاح.
     */
    public function releaseEarnings(BranchEarning $earning): void
    {
        DB::transaction(function () use ($earning) {
            $wallet = Wallet::where('id', $earning->wallet_id)->lockForUpdate()->first();

            if ($earning->status !== 'pending') {
                return;
            }

            $wallet->decrement('pending_balance', $earning->earning_amount);
            $wallet->increment('available_balance', $earning->earning_amount);
            $wallet->increment('total_earned', $earning->earning_amount);
            $wallet->update(['last_transaction_at' => now()]);

            $earning->update([
                'status' => 'available',
                'released_at' => now(),
            ]);

            WalletTransaction::create([
                'transaction_id' => $this->generateTransactionId(),
                'wallet_id' => $wallet->id,
                'type' => 'earning_release',
                'amount' => $earning->earning_amount,
                'balance_before' => $wallet->available_balance - $earning->earning_amount,
                'balance_after' => $wallet->available_balance,
                'status' => 'completed',
                'reference_type' => 'sub_order',
                'reference_id' => $earning->sub_order_id,
                'description' => "تحرير أرباح الطلب #{$earning->sub_order_id}",
            ]);
        });
    }
/**
 * ✅ عكس أرباح (كلي أو جزئي) عند إلغاء/إرجاع الطلب — مُصحّح
 */
/**
 * ✅ عكس أرباح الفرع — كلي أو جزئي
 * يعمل مع pending_balance أو available_balance حسب حالة الأرباح.
 */
/**
 * ✅ عكس أرباح الفرع عند الإلغاء أو الإرجاع
 *
 * @param BranchEarning $earning
 * @param float|null $amount المبلغ المُعكَس (null = كامل)
 */
public function reverseEarnings(BranchEarning $earning, ?float $amount = null): void
{
    DB::transaction(function () use ($earning, $amount) {

        $wallet = Wallet::where('id', $earning->wallet_id)->lockForUpdate()->first();

        if (!$wallet) {
            throw new \Exception("محفظة الفرع غير موجودة: wallet_id={$earning->wallet_id}");
        }

        // ✅ تحديد الرصيد المستهدف من حالة BranchEarning
        $wasPending = $earning->status === 'pending';

        // ✅ المبلغ المُعكَس
        $reversalAmount = $amount ?? $earning->earning_amount;
        $reversalAmount = min($reversalAmount, $earning->earning_amount);

        if ($reversalAmount <= 0) return;

        $balanceBefore = $wasPending
            ? $wallet->pending_balance
            : $wallet->available_balance;

        // ✅ خصم من الرصيد الصحيح
        if ($wasPending) {
            $reversalAmount = min($reversalAmount, $wallet->pending_balance);
            $wallet->decrement('pending_balance', $reversalAmount);
            $balanceAfter = $wallet->pending_balance;
        } else {
            $reversalAmount = min($reversalAmount, $wallet->available_balance);
            $wallet->decrement('available_balance', $reversalAmount);
            $wallet->decrement('total_earned', $reversalAmount);
            $balanceAfter = $wallet->available_balance;
        }

        $wallet->update(['last_transaction_at' => now()]);

        // ✅ تسجيل الحركة
        WalletTransaction::create([
            'transaction_id' => $this->generateTransactionId(),
            'wallet_id' => $wallet->id,
            'type' => 'earning_reversal',
            'amount' => -$reversalAmount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'status' => 'completed',
            'reference_type' => 'sub_order',
            'reference_id' => $earning->sub_order_id,
            'description' => "عكس أرباح الطلب #{$earning->sub_order_id}",
        ]);

        \Illuminate\Support\Facades\Log::info("✅ تم عكس الأرباح", [
            'wallet_id' => $wallet->id,
            'was_pending' => $wasPending,
            'reversal_amount' => $reversalAmount,
        ]);
    });
}
/**
 * ✅ عكس ربح الفرع
 *
 * - Wallet/Card: pending → back to platform (خصم من pending)
 * - COD: لم يُضف لـ pending → لا شيء
 *
 * @param BranchEarning $earning
 * @param float $amount
 * @return bool
 */
public function reverseBranchEarning(BranchEarning $earning, float $amount): bool
{
    if ($amount <= 0) {
        $earning->update(['status' => 'reversed', 'reversed_at' => now()]);
        return true;
    }

    $wallet = $earning->wallet;
    if (!$wallet) return false;

    return DB::transaction(function () use ($wallet, $earning, $amount) {

        $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

        // ═══════════════════════════════════════════════════════
        // COD: لم يُضف لـ pending → لا شيء
        // ═══════════════════════════════════════════════════════
        if ($earning->is_cod) {
            // ✅ خصم من cod_total_earned (معلوماتي)
            if ($wallet->cod_total_earned >= $amount) {
                $wallet->decrement('cod_total_earned', $amount);
            } else {
                $wallet->update(['cod_total_earned' => 0]);
            }

            // خصم من total_earned
            if ($wallet->total_earned >= $amount) {
                $wallet->decrement('total_earned', $amount);
            }

            $earning->update([
                'status'      => 'reversed',
                'reversed_at' => now(),
            ]);

            \Illuminate\Support\Facades\Log::warning("✅ [Reverse] COD earning reversed (informational)", [
                'earning_id' => $earning->id,
                'amount'     => $amount,
            ]);

            return true;
        }

        // ═══════════════════════════════════════════════════════
        // Wallet/Card: خصم من pending أو available
        // ═══════════════════════════════════════════════════════
        $pendingBefore = (float) $wallet->pending_balance;
        $availableBefore = (float) $wallet->available_balance;

        $fromPending = min($amount, $wallet->pending_balance);
        $fromAvailable = $amount - $fromPending;

        if ($fromPending > 0) {
            $wallet->decrement('pending_balance', $fromPending);
        }
        if ($fromAvailable > 0) {
            $wallet->decrement('available_balance', $fromAvailable);
        }

        // خصم من total_earned
        if ($wallet->total_earned >= $amount) {
            $wallet->decrement('total_earned', $amount);
        }

        $wallet->update(['last_transaction_at' => now()]);
        $wallet->refresh();

        // تسجيل الحركة
      WalletTransaction::create([
    'transaction_id'         => 'WTX-RV-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
    'wallet_id'              => $wallet->id,
    'type'                   => 'earning_reversal',
    'affects_balance_type'   => 'pending',  // ✅ معظم العكس من pending
    'amount'                 => -$amount,
    
// ✅ الجديد
'balance_before' => $fromPending >= $fromAvailable ? $pendingBefore : $availableBefore,
'balance_after'  => $fromPending >= $fromAvailable
                        ? $wallet->pending_balance
                        : $wallet->available_balance,
    'status'               => 'completed',
    'reference_type'       => 'branch_earning',
    'reference_id'         => $earning->id,
    'description'          => "عكس أرباح — SubOrder #{$earning->sub_order_id}",
    'ip_address'           => request()?->ip(),
]);

        $earning->update([
            'status'      => 'reversed',
            'reversed_at' => now(),
        ]);

        \Illuminate\Support\Facades\Log::warning("✅ [Reverse] Earning reversed", [
            'earning_id'    => $earning->id,
            'from_pending'  => $fromPending,
            'from_available' => $fromAvailable,
        ]);

        return true;
    });
}


    /**
     * تجميد محفظة.
     */
    public function freeze(Wallet $wallet, ?string $reason = null): void
    {
        $wallet->update([
            'status' => 'frozen',
            'frozen_reason' => $reason,
            'frozen_at' => now(),
        ]);
    }

    /**
     * فك تجميد محفظة.
     */
    public function unfreeze(Wallet $wallet): void
    {
        $wallet->update([
            'status' => 'active',
            'frozen_reason' => null,
            'frozen_at' => null,
        ]);
    }

    /**
     * تحويل بين محفظتين.
     */
    public function transfer(Wallet $from, Wallet $to, float $amount, ?string $description = null): void
    {
        DB::transaction(function () use ($from, $to, $amount, $description) {
            $from = Wallet::where('id', $from->id)->lockForUpdate()->first();

            if ($from->available_balance < $amount) {
                throw new \Exception('الرصيد غير كافٍ للتحويل');
            }

            $this->debit($from, $amount, 'transfer_out', [
                'description' => $description ?? 'تحويل صادر',
                'counterparty_wallet_id' => $to->id,
            ]);

            $this->credit($to, $amount, 'transfer_in', [
                'description' => $description ?? 'تحويل وارد',
                'counterparty_wallet_id' => $from->id,
            ]);
        });
    }

    /**
     * عرض كشف حساب المحفظة.
     */
    public function getStatement(Wallet $wallet, array $filters = [])
{
    return WalletTransaction::where('wallet_id', $wallet->id)
        ->when($filters['type'] ?? null,
            fn($q) => $q->where('type', $filters['type']))
        ->when($filters['affects_balance_type'] ?? null,       // ✅ جديد
            fn($q) => $q->where('affects_balance_type', $filters['affects_balance_type']))
        ->when($filters['date_from'] ?? null,
            fn($q) => $q->whereDate('created_at', '>=', $filters['date_from']))
        ->when($filters['date_to'] ?? null,
            fn($q) => $q->whereDate('created_at', '<=', $filters['date_to']))
        ->when($filters['min_amount'] ?? null,
            fn($q) => $q->where('amount', '>=', $filters['min_amount']))
        ->when($filters['max_amount'] ?? null,
            fn($q) => $q->where('amount', '<=', $filters['max_amount']))
        ->latest()
        ->paginate(20)
        ->withQueryString();
}

    /**
     * إنشاء محفظة لمستخدم (إذا لم تكن موجودة).
     */
    public function createWallet(User $user): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'available_balance' => 0,
                'pending_balance' => 0,
                'frozen_balance' => 0,
                'status' => 'active',
            ]
        );
    }

    /**
     * توليد رقم حركة فريد.
     */
    private function generateTransactionId(): string
    {
        return 'WTX-' . date('Ymd') . '-' . strtoupper(Str::random(8));
    }
    
    ///////////////////
    /**
 * ✅ خصم العمولة من محفظة الفرع وتسجيلها للمنصة
 *
 * المنطق:
 * 1) خصم من available_balance (إذا كافٍ)
 * 2) وإلا: خصم من pending_balance
 * 3) تسجيل في محفظة المنصة
 * 4) تسجيل حركتي محفظة
 *
 * @param BranchEarning $earning
 * @param float $commissionAmount
 * @return bool نجاح
 */
public function transferCommissionToPlatform(BranchEarning $earning, float $commissionAmount): bool
{
    if ($commissionAmount <= 0) return true;

    $branchWallet = $earning->wallet;
    if (!$branchWallet) {
        Log::error("[WalletService] Branch wallet not found", ['earning_id' => $earning->id]);
        return false;
    }

    $platformWallet = $this->getOrCreatePlatformWallet();
    if (!$platformWallet) {
        Log::error("[WalletService] Platform wallet not found");
        return false;
    }

    return DB::transaction(function () use ($branchWallet, $platformWallet, $commissionAmount, $earning) {

        // ✅ Idempotency
        $existing = WalletTransaction::where('reference_type', 'commission')
            ->where('reference_id', $earning->id)
            ->exists();

        if ($existing) {
            Log::info("[WalletService] Commission already transferred", [
                'earning_id' => $earning->id,
            ]);
            return true;
        }

        // ───────────────────────────────────────────────
        // 1) خصم من محفظة الفرع
        // ───────────────────────────────────────────────
        $wallet = Wallet::where('id', $branchWallet->id)->lockForUpdate()->first();
        if (!$wallet) return false;

        $availableBefore = $wallet->available_balance;
        $pendingBefore = $wallet->pending_balance;

        $fromAvailable = min($commissionAmount, $wallet->available_balance);
        $fromPending = $commissionAmount - $fromAvailable;

        if ($fromAvailable > 0) {
            $wallet->decrement('available_balance', $fromAvailable);
        }
        if ($fromPending > 0) {
            $wallet->decrement('pending_balance', $fromPending);
        }

        // ✅ إذا لم يكفي الرصيد
        if ($fromAvailable + $fromPending < $commissionAmount) {
            Log::warning("[WalletService] Insufficient balance for commission", [
                'required' => $commissionAmount,
                'available' => $fromAvailable + $fromPending,
                'shortfall' => $commissionAmount - $fromAvailable - $fromPending,
            ]);
        }

        $wallet->refresh();
// ✅ تسجيل الحركة على الفرع
WalletTransaction::create([
    'transaction_id'       => 'WTX-CM-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
    'wallet_id'            => $wallet->id,
    'type'                 => 'commission_charge',
    'affects_balance_type' => $fromAvailable >= $fromPending ? 'available' : 'pending',
    'amount'               => -$commissionAmount,
    'balance_before'       => $fromAvailable >= $fromPending
                                ? $availableBefore
                                : $pendingBefore,
    'balance_after'        => $fromAvailable >= $fromPending
                                ? $wallet->available_balance
                                : $wallet->pending_balance,
    'status'               => 'completed',
    'reference_type'       => 'commission',
    'reference_id'         => $earning->id,
    'description'          => "عمولة المنصة — {$earning->sub_order_id}",
    'ip_address'           => request()?->ip(),
]);

        // ───────────────────────────────────────────────
        // 2) إيداع في محفظة المنصة
        // ───────────────────────────────────────────────
        $platformWallet = Wallet::where('id', $platformWallet->id)->lockForUpdate()->first();

        $platformBefore = $platformWallet->available_balance;
        $platformWallet->increment('available_balance', $commissionAmount);
        $platformWallet->increment('total_earned', $commissionAmount);
        $platformWallet->refresh();

        WalletTransaction::create([
            'transaction_id' => 'WTX-CM-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'wallet_id'      => $platformWallet->id,
            'type'           => 'commission_credit',
            'amount'         => $commissionAmount,
            'balance_before' => $platformBefore,
            'balance_after'  => $platformWallet->available_balance,
            'status'         => 'completed',
            'reference_type' => 'commission',
            'reference_id'   => $earning->id,
            'description'    => "عمولة من الطلب {$earning->sub_order_id}",
            'ip_address'     => request()?->ip(),
        ]);

        Log::warning("✅ Commission transferred to platform", [
            'earning_id' => $earning->id,
            'amount'     => $commissionAmount,
            'branch_wallet' => $wallet->id,
            'platform_wallet' => $platformWallet->id,
        ]);

        return true;
    });
}

/**
 * ✅ إيداع الأرباح — مع مراعاة COD
 *
 * للـ COD:
 * - لا يُضاف لـ available_balance أو pending_balance
 * - يُضاف لـ cod_total_earned (معلوماتي)
 * - WalletTransaction بـ affects_balance = false
 *
 * للـ Wallet/Card:
 * - يُضاف لـ pending_balance (كالمعتاد)
 */
public function creditBranchEarning(BranchEarning $earning): bool
{
    $wallet = $earning->wallet;
    if (!$wallet) return false;

    if ($earning->wallet_credited) {
        Log::info("[WalletService] Earning already credited", ['earning_id' => $earning->id]);
        return true;
    }

    return DB::transaction(function () use ($wallet, $earning) {

        $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();
        $amount = (float) $earning->earning_amount;

        // ═══════════════════════════════════════════════════
        // COD → معلوماتي فقط
        // ═══════════════════════════════════════════════════
        if ($earning->is_cod) {
            $before = $wallet->cod_total_earned;
            $wallet->increment('cod_total_earned', $amount);
            $wallet->increment('total_earned', $amount); // العداد العام
            $wallet->refresh();


            $earning->update(['wallet_credited' => true]);

            Log::warning("✅ COD earning recorded (informational)", [
                'earning_id' => $earning->id,
                'amount'     => $amount,
            ]);

            return true;
        }

        // ═══════════════════════════════════════════════════
        // Wallet/Card → عادي
        // ═══════════════════════════════════════════════════
        $before = $wallet->pending_balance;
        $wallet->increment('pending_balance', $amount);
        $wallet->increment('total_earned', $amount);
        $wallet->refresh();

        WalletTransaction::create([
            'transaction_id' => 'WTX-ERN-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'wallet_id'      => $wallet->id,
            'type'           => 'earning',
            'amount'         => $amount,
            'balance_before' => $before,
            'balance_after'  => $wallet->pending_balance,
            'status'         => 'completed',
            'reference_type' => 'branch_earning',
            'reference_id'   => $earning->id,
            'description'    => "أرباح — SubOrder #{$earning->sub_order_id}",
        ]);

        $earning->update(['wallet_credited' => true]);

        Log::warning("✅ Earning credited to pending_balance", [
            'earning_id' => $earning->id,
            'amount'     => $amount,
        ]);

        return true;
    });
}

/**
 * ✅ تحرير الأرباح — مع استثناء COD
 */
public function easeBranchEarning(BranchEarning $earning): bool
{
    if ($earning->status === 'reversed') return false;

    // ✅ COD: لا تحرير (معلوماتي فقط)
    if ($earning->is_cod) {
        $earning->update([
            'status' => 'available',
            'released_at' => now(),
        ]);

        Log::warning("⏭️ COD earning marked as released (informational)", [
            'earning_id' => $earning->id,
        ]);

        return true;
    }

    return DB::transaction(function () use ($earning) {

        $wallet = Wallet::where('id', $earning->wallet_id)->lockForUpdate()->first();
        if (!$wallet) return false;

        $amount = (float) $earning->earning_amount;

        if ($amount <= 0) return false;

        $pendingBefore = $wallet->pending_balance;
        $availableBefore = $wallet->available_balance;

        $wallet->decrement('pending_balance', min($amount, $wallet->pending_balance));
        $wallet->increment('available_balance', $amount);
        $wallet->refresh();

        WalletTransaction::create([
    'transaction_id'         => 'WTX-REL-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
    'wallet_id'              => $wallet->id,
    'type'                   => 'earning_release',
    'affects_balance_type'   => 'available',  // ✅ ينتهي في available
    'amount'                 => $amount,
   'balance_before' => $pendingBefore,          // الرصيد قبل من pending
'balance_after'  => $wallet->available_balance,  // الرصيد بعد من available  // إلى available
            'status'         => 'completed',
            'reference_type' => 'branch_earning',
            'reference_id'   => $earning->id,
            'description'    => "تحرير أرباح — SubOrder #{$earning->sub_order_id}",
        ]);

        $earning->update([
            'status' => 'available',
            'released_at' => now(),
        ]);

        Log::warning("✅ Earning released", [
            'earning_id' => $earning->id,
            'amount'     => $amount,
        ]);

        return true;
    });
}

/**
 * ✅ جلب/إنشاء محفظة المنصة
 */
private function getOrCreatePlatformWallet(): ?Wallet
{
    $platformUser = \App\Models\User::where('user_type', 'super_admin')->first();
    if (!$platformUser) return null;
    return $this->createWallet($platformUser);
}
}