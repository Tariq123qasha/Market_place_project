<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewReminder extends Model
{
    protected $fillable = [
        'order_item_id', 'customer_id', 'product_id',
        'reminder_count', 'last_reminder_at', 'review_completed'
    ];

    protected $casts = [
        'last_reminder_at' => 'datetime',
        'review_completed' => 'boolean',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}