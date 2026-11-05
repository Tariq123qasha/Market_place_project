<?php

namespace App\Models;

use App\Enums\Delivery\CommissionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryCommission extends Model
{
    protected $fillable = [
        'agent_id', 'task_id', 'wallet_transaction_id',
        'type', 'amount', 'description', 'calculation_meta',
        'status', 'approved_at', 'approved_by', 'paid_at',
        'period_from', 'period_to', 'released_at',
    ];

    protected $casts = [
        'type'             => CommissionType::class,
        'calculation_meta' => 'array',
        'amount'           => 'decimal:2',
        'approved_at'      => 'datetime',
        'paid_at'          => 'datetime',
        'released_at'      => 'datetime',
        'period_from'      => 'date',
        'period_to'        => 'date',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class, 'task_id');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }

    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }

    public function scopePaid($q)
    {
        return $q->where('status', 'paid');
    }

    public function scopeForPeriod($q, string $from, string $to)
    {
        return $q->whereBetween('created_at', [$from, $to]);
    }

    public function isReadyToRelease(int $holdingDays = 7): bool
    {
        return $this->status === 'approved'
            && $this->created_at->diffInDays(now()) >= $holdingDays;
    }
}