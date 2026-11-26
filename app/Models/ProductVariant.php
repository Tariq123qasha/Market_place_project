<?php
// app/Models/ProductVariant.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'label',
        'barcode',
        'price',
        'compare_at_price',
        'cost_price',
        'wholesale_price',   // ✅ جديد
        'quantity',
        'low_stock_threshold',
        'weight',
        'length',
        'width',
        'height',
        'image_url',
        'is_active',
        'position',
    ];

    protected $casts = [
        'price'           => 'decimal:2',
        'compare_at_price'=> 'decimal:2',
        'cost_price'      => 'decimal:2',
        'wholesale_price' => 'decimal:2',   // ✅ جديد
        'is_active'       => 'boolean',
        'quantity'        => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductOptionValue::class, 'product_variant_options', 'variant_id', 'option_value_id');
    }

    public function getOptionSummaryAttribute(): string
    {
        return $this->optionValues->pluck('value')->implode(' / ');
    }

    public function isInStock(): bool
    {
        return $this->quantity > 0;
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(Inventory::class, 'variant_id');
    }

    public function hasInventoryMovements(): bool
    {
        return $this->inventory()->exists();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}