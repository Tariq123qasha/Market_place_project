<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'session_id',
        'total_items',
        'total_quantity',
        'subtotal',
        'tax_total',
        'shipping_total',
        'discount_total',
        'grand_total',
        'currency',
        'applied_coupon_code',
        'notes',
        'last_activity_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'shipping_total' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'total_items' => 'integer',
        'total_quantity' => 'integer',
        'last_activity_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function shippingEstimates(): HasMany
    {
        return $this->hasMany(CartShippingEstimate::class);
    }

    /**
     * تحديث الإجماليات مع مراعاة الخصومات.
     */
    public function updateTotals(): void
    {
        $this->load('items');

        $this->total_items = $this->items->count();
        $this->total_quantity = $this->items->sum('quantity');
        $this->subtotal = $this->items->sum('total_price');
        $this->tax_total = $this->items->sum('tax_amount');
        $this->shipping_total = $this->shippingEstimates()->sum('shipping_cost');

        // ✅ الضريبة تُحسب بعد الخصم (BR-PROMO-003)
        $discountRatio = $this->subtotal > 0 ? ($this->discount_total / $this->subtotal) : 0;
        $this->tax_total = round($this->tax_total * (1 - $discountRatio), 2);

        $this->grand_total = $this->subtotal + $this->tax_total + $this->shipping_total - $this->discount_total;
        $this->last_activity_at = now();
        $this->save();
    }

    public function clear(): void
    {
        $this->items()->delete();
        $this->shippingEstimates()->delete();
        $this->update([
            'discount_total' => 0,
            'applied_coupon_code' => null,
        ]);
        $this->updateTotals();
    }
}