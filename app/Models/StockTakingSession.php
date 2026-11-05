<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTakingSession extends Model
{
    protected $table = 'stock_taking_sessions';

    protected $fillable = [
        'warehouse_id',
        'title',
        'scope_type',
        'scope_data',
        'status',
        'started_at',
        'completed_at',
        'total_items_counted',
        'items_with_discrepancy',
        'total_discrepancy_value',
        'created_by',
        'completed_by',
        'notes',
    ];

    protected $casts = [
        'scope_data' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'total_discrepancy_value' => 'decimal:2',
        'total_items_counted' => 'integer',
        'items_with_discrepancy' => 'integer',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTakingItem::class, 'session_id');
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}