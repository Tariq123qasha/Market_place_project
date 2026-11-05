<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionStructure extends Model
{
    protected $fillable = [
        'scope_type',
        'scope_id',
        'name',
        'description',
        'type',
        'percentage_rate',
        'fixed_amount',
        'tiers',
        'priority',
        'starts_at',
        'expires_at',
        'is_active',
        'apply_to_shipping',
        'created_by',
    ];

    protected $casts = [
        'tiers' => 'array',
        'percentage_rate' => 'decimal:2',
        'fixed_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'apply_to_shipping' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}