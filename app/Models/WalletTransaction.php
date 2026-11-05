<?php
// app/Models/WalletTransaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{protected $fillable = [
    'transaction_id', 'wallet_id', 'type',
    'affects_balance_type',  // ✅ جديد
    'amount', 'balance_before', 'balance_after', 'status',
    'reference_type', 'reference_id', 'description',
    'external_reference', 'counterparty_wallet_id',
    'created_by', 'ip_address',
];

protected $casts = [
    'amount'         => 'decimal:2',
    'balance_before' => 'decimal:2',
    'balance_after'  => 'decimal:2',
];

/**
 * ✅ وصف نوع الرصيد المتأثر
 */
public function getBalanceTypeLabelAttribute(): string
{
    return match ($this->affects_balance_type) {
        'available' => 'الرصيد المتاح',
        'pending'   => 'الرصيد المعلق',
        'frozen'    => 'الرصيد المجمد',
        'none'      => 'معلوماتي',
        default     => 'الرصيد',
    };
}

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function counterpartyWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'counterparty_wallet_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function record(
        Wallet $wallet,
        string $type,
        float $amount,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null
    ): self {
        return self::create([
            'transaction_id' => 'WTX-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8)),
            'wallet_id' => $wallet->id,
            'type' => $type,
            'amount' => $amount,
            'balance_before' => $wallet->available_balance,
            'balance_after' => $wallet->available_balance + $amount,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'ip_address' => request()->ip(),
        ]);
    }
}