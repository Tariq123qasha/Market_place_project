<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTakingItem extends Model
{
    protected $table = 'stock_taking_items';

    protected $fillable = [
        'session_id',
        'inventory_id',
        'system_quantity',
        'counted_quantity',
        'discrepancy',
        'status',
        'counted_by',
        'counted_at',
        'notes',
        'adjusted_by',
        'adjusted_at',
        'adjustment_reason',
    ];

    protected $casts = [
        'system_quantity' => 'integer',
        'counted_quantity' => 'integer',
        'discrepancy' => 'integer',
        'counted_at' => 'datetime',
        'adjusted_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(StockTakingSession::class, 'session_id');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function countedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function adjustedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}