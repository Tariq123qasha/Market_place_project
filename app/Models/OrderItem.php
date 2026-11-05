<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'sub_order_id',
        'order_id',
        'product_id',
        'variant_id',
        'product_name',
        'product_sku',
        'product_image',
        'variant_details',
        'unit_price',
        'compare_at_price',
        'quantity',
        'total_price',
        'tax_rate',
        'tax_amount',
        'discount_amount',
        'discount_type',
        'line_total',
        'status',
    ];

    protected $casts = [
        'variant_details' => 'array',
        'unit_price' => 'decimal:2',
        'compare_at_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
        'quantity' => 'integer',
    ];

    /**
     * الطلب الفرعي
     */
    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class, 'sub_order_id');
    }

    /**
     * الطلب الرئيسي
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
public function review()
{
    return $this->hasOne(Review::class, 'order_item_id');
}
    /**
     * المنتج
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * المتغير
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}