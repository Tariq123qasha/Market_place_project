<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchEarning extends Model
{
    protected $fillable = [
        'branch_id',
        'wallet_id',
        'sub_order_id',
        'order_amount',
        'commission_rate',
        'commission_amount',
        'shipping_cost',
        'earning_amount',
        'total_cost',
        'profit_after_cost',
        'status',
        'is_cod',                       // ✅
        'wallet_credited',              // ✅
        'commission_reversed',          // ✅ جديد
        'commission_reversed_at',       // ✅ جديد
        'order_delivered_at',
        'holding_period_ends_at',
        'released_at',
        'wallet_transaction_id',
    ];

    protected $casts = [
        'order_amount'            => 'decimal:2',
        'commission_rate'         => 'decimal:2',
        'commission_amount'       => 'decimal:2',
        'shipping_cost'           => 'decimal:2',
        'earning_amount'          => 'decimal:2',
        'total_cost'              => 'decimal:2',
        'profit_after_cost'       => 'decimal:2',
        'is_cod'                  => 'boolean',      // ✅
        'wallet_credited'         => 'boolean',      // ✅
        'commission_reversed'     => 'boolean',      // ✅ جديد
        'commission_reversed_at'  => 'datetime',     // ✅ جديد
        'order_delivered_at'      => 'datetime',
        'holding_period_ends_at'  => 'datetime',
        'released_at'             => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}