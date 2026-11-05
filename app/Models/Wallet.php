<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'available_balance',
        'pending_balance',
        'frozen_balance',
        'total_deposited',
        'total_withdrawn',
        'total_earned',
        'total_spent',
        'status',
        'frozen_reason',
        'frozen_at',
        'last_transaction_at',
    ];

    protected $casts = [
        'available_balance' => 'decimal:2',
        'pending_balance' => 'decimal:2',
        'frozen_balance' => 'decimal:2',
        'total_deposited' => 'decimal:2',
        'total_withdrawn' => 'decimal:2',
        'total_earned' => 'decimal:2',
        'total_spent' => 'decimal:2',
        'frozen_at' => 'datetime',
        'last_transaction_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function getTotalBalanceAttribute(): float
    {
        return $this->available_balance + $this->pending_balance;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isFrozen(): bool
    {
        return $this->status === 'frozen';
    }

    public function hasSufficientBalance(float $amount): bool
    {
        return $this->available_balance >= $amount;
    }

    public function credit(float $amount, string $type = 'deposit'): void
    {
        $this->available_balance += $amount;
        $this->total_deposited += $amount;
        $this->last_transaction_at = now();
        $this->save();
    }

    public function debit(float $amount, string $type = 'withdrawal'): void
    {
        if (!$this->hasSufficientBalance($amount)) {
            throw new \Exception('رصيد غير كافٍ');
        }
        
        $this->available_balance -= $amount;
        $this->total_withdrawn += $amount;
        $this->last_transaction_at = now();
        $this->save();
    }

    public function freeze(?string $reason = null): void
    {
        $this->update([
            'status' => 'frozen',
            'frozen_reason' => $reason,
            'frozen_at' => now(),
        ]);
    }

    public function unfreeze(): void
    {
        $this->update([
            'status' => 'active',
            'frozen_reason' => null,
            'frozen_at' => null,
        ]);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}