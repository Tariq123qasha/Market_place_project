<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'branch_id',
        'name',
        'code',
        'description',
        'country',
        'city',
        'address',
        'postal_code',
        'latitude',
        'longitude',
        'contact_name',
        'contact_email',
        'contact_phone',
        'operating_hours',
        'off_days',
        'is_default',
        'is_active',
        'position',
    ];

    protected $casts = [
        'operating_hours' => 'array',
        'off_days' => 'array',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'position' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function stockTakingSessions(): HasMany
    {
        return $this->hasMany(StockTakingSession::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }
    public function branchesAsPrimary(): HasMany
{
    return $this->hasMany(\App\Models\Branch::class, 'primary_warehouse_id');
}

public function deliveryTasksAsPickup(): HasMany
{
    return $this->hasMany(\App\Models\DeliveryTask::class, 'pickup_warehouse_id');
}

public function rtoReceived(): HasMany
{
    return $this->hasMany(\App\Models\DeliveryRto::class, 'rto_warehouse_id');
}
}