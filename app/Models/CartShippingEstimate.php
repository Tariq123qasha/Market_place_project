<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartShippingEstimate extends Model
{
    protected $fillable = [
        'cart_id',
        'branch_id',
        'shipping_method_id',
        'shipping_method_name',
        'shipping_cost',
        'is_free_shipping',
        'estimated_days_min',
        'estimated_days_max',
        'address_id',
        'city',
    ];

    protected $casts = [
        'shipping_cost' => 'decimal:2',
        'is_free_shipping' => 'boolean',
        'estimated_days_min' => 'integer',
        'estimated_days_max' => 'integer',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }
}