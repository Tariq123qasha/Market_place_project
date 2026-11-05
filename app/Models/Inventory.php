<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = [
        'warehouse_id',
        'product_id',
        'variant_id',
        'quantity',
        'reserved_quantity',
        'incoming_quantity',
        'low_stock_threshold',
        'notify_on_low_stock',
        'last_low_stock_notification_at',
        'last_stock_in_at',
        'last_stock_out_at',
        'last_counted_at',
        'is_active',
        'allow_backorder',
        'backorder_availability_days',
    ];

    protected $casts = [
        'last_low_stock_notification_at' => 'datetime',
        'last_stock_in_at' => 'datetime',
        'last_stock_out_at' => 'datetime',
        'last_counted_at' => 'datetime',
        'notify_on_low_stock' => 'boolean',
        'is_active' => 'boolean',
        'allow_backorder' => 'boolean',
        'quantity' => 'integer',
        'reserved_quantity' => 'integer',
        'incoming_quantity' => 'integer',
        'low_stock_threshold' => 'integer',
        'backorder_availability_days' => 'integer',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(InventoryAlert::class);
    }

    // الكمية المتاحة = الكمية - المحجوز
    public function getAvailableQuantityAttribute(): int
    {
        return $this->quantity - $this->reserved_quantity;
    }

    public function isLowStock(): bool
    {
        return $this->low_stock_threshold !== null && $this->available_quantity <= $this->low_stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        return $this->available_quantity <= 0;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock($query)
    {
        return $query->whereNotNull('low_stock_threshold')
            ->whereRaw('(quantity - reserved_quantity) <= low_stock_threshold');
    }
}