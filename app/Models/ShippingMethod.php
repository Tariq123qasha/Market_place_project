<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingMethod extends Model
{
    protected $fillable = [
        'shipping_zone_id', 'carrier_id', 'name', 'code', 'description',
        'pricing_type', 'base_cost', 'cost_per_kg', 'cost_percentage',
        'max_cost', 'free_shipping_enabled', 'free_shipping_min_amount',
        'free_shipping_min_weight', 'estimated_days_min', 'estimated_days_max',
        'min_weight_kg', 'max_weight_kg', 'min_order_amount', 'max_order_amount',
        'is_active', 'position',
    ];

    protected $casts = [
        'base_cost' => 'decimal:2',
        'cost_per_kg' => 'decimal:2',
        'cost_percentage' => 'decimal:2',
        'max_cost' => 'decimal:2',
        'free_shipping_enabled' => 'boolean',
        'free_shipping_min_amount' => 'decimal:2',
        'free_shipping_min_weight' => 'decimal:2',
        'min_weight_kg' => 'decimal:2',
        'max_weight_kg' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_order_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(ShippingCarrier::class, 'carrier_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }

    /**
     * حساب تكلفة الشحن بناءً على الوزن والسعر.
     */
    public function calculateCost(float $weight, float $price): float
    {
        // 1. الشحن المجاني أولاً
        if ($this->free_shipping_enabled) {
            if ($this->free_shipping_min_amount && $price >= $this->free_shipping_min_amount) {
                return 0;
            }
            if ($this->free_shipping_min_weight && $weight >= $this->free_shipping_min_weight) {
                return 0;
            }
            if (!$this->free_shipping_min_amount && !$this->free_shipping_min_weight) {
                return 0;
            }
        }

        $cost = $this->base_cost ?? 0;

        // 2. التسعير حسب الوزن
        if ($this->pricing_type === 'weight_based' && $this->cost_per_kg) {
            $cost += $weight * $this->cost_per_kg;
        }

        // 3. التسعير حسب السعر (نسبة مئوية)
        if ($this->pricing_type === 'price_based' && $this->cost_percentage) {
            $cost += $price * ($this->cost_percentage / 100);
        }

        // 4. تطبيق الحد الأقصى
        if ($this->max_cost) {
            $cost = min($cost, $this->max_cost);
        }

        return round($cost, 2);
    }
}