<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WishlistItem extends Model
{
    protected $fillable = [
        'wishlist_id',
        'product_id',
        'variant_id',
        'note',
        'priority',
        'notify_on_price_drop',
        'notify_on_back_in_stock',
        'notify_on_promotion',
        'price_when_added',
        'last_notified_price',
        'last_notification_at',
        'is_available',
        'current_price',
        'stock_status',
    ];

    protected $casts = [
        'notify_on_price_drop' => 'boolean',
        'notify_on_back_in_stock' => 'boolean',
        'notify_on_promotion' => 'boolean',
        'price_when_added' => 'decimal:2',
        'last_notified_price' => 'decimal:2',
        'last_notification_at' => 'datetime',
        'is_available' => 'boolean',
        'current_price' => 'decimal:2',
    ];

    /**
     * القائمة التي ينتمي إليها العنصر
     */
    public function wishlist(): BelongsTo
    {
        return $this->belongsTo(Wishlist::class);
    }

    /**
     * المنتج المرتبط
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * المتغير المرتبط (إن وجد)
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}