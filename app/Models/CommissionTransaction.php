<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionTransaction extends Model
{
    protected $fillable = [
        'sub_order_id',
        'branch_id',
        'commission_structure_id',
        'commission_type',
        'commission_rate',
        'commission_amount',
        'order_subtotal',
        'order_discount',
        'taxable_amount',
        'status',
        'wallet_transaction_id',
        'collected_at',
        'reversed_at',
        'reversal_amount',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'order_subtotal' => 'decimal:2',
        'order_discount' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'reversal_amount' => 'decimal:2',
        'collected_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function structure(): BelongsTo
    {
        return $this->belongsTo(CommissionStructure::class, 'commission_structure_id');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}