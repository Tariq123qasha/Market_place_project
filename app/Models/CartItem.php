<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CartItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'cart_id', 'product_id', 'variant_id', 'branch_id',
        'product_name', 'product_image', 'variant_details', 'sku',
        'unit_price', 'compare_at_price', 'total_price',
        'tax_rate', 'tax_amount', 'discount_amount', 'discount_type', 'discount_reference',
        'quantity', 'estimated_shipping',
        'is_available', 'availability_message',
        'fulfillment_type', 'expected_availability_date',
        'saved_for_later',
        'is_gift',
        'notes',
    ];

    protected $casts = [
        'variant_details' => 'array',
        'unit_price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'estimated_shipping' => 'decimal:2',
        'is_available' => 'boolean',
        'saved_for_later' => 'boolean',
        'is_gift' => 'boolean',
        'quantity' => 'integer',
        'expected_availability_date' => 'date',
    ];

    // ==================== Relations ====================

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    // ==================== Scopes ====================

    public function scopeActive($query)
    {
        return $query->where('saved_for_later', false);
    }

    public function scopeSaved($query)
    {
        return $query->where('saved_for_later', true);
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    public function scopeForBranch($query, int $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    // ==================== Methods ====================

    public function updateQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
        $this->total_price = $this->unit_price * $quantity;
        $this->tax_amount = ($this->total_price * $this->tax_rate) / 100;
        $this->save();
    }

    public function updatePrice(float $newPrice): void
    {
        if ((float) $this->unit_price === $newPrice) return;

        $this->unit_price = $newPrice;
        $this->total_price = $newPrice * $this->quantity;
        $this->tax_amount = ($this->total_price * $this->tax_rate) / 100;
        $this->save();
    }

    public function saveForLater(): void
    {
        $this->update(['saved_for_later' => true]);
    }

    public function moveToCart(): void
    {
        $this->update(['saved_for_later' => false]);
    }

    public function markUnavailable(string $reason): void
    {
        $this->update([
            'is_available' => false,
            'availability_message' => $reason,
        ]);
    }

    // ==================== Accessors ====================

    public function getEffectivePriceAttribute(): float
    {
        return (float) $this->unit_price;
    }

    public function getDiscountPercentageAttribute(): ?int
    {
        if (!$this->compare_at_price || $this->compare_at_price <= $this->unit_price) {
            return null;
        }

        return (int) round(
            ((float) $this->compare_at_price - (float) $this->unit_price)
            / (float) $this->compare_at_price * 100
        );
    }

    public function isPreOrder(): bool
    {
        return $this->fulfillment_type === 'pre_order';
    }

    public function isBackorder(): bool
    {
        return $this->fulfillment_type === 'backorder';
    }
}