<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    protected $fillable = [
        'product_id', 'customer_id', 'order_item_id', 'rating',
        'title', 'content', 'quality_rating', 'value_rating', 'accuracy_rating',
        'pros', 'cons', 'images', 'is_verified_purchase',
        'helpful_count', 'not_helpful_count', 'status', 'rejection_reason',
        'approved_by', 'approved_at', 'auto_approved', 'edited_at'
    ];

    protected $casts = [
        'images' => 'array',
        'rating' => 'integer',
        'is_verified_purchase' => 'boolean',
        'auto_approved' => 'boolean',
        'approved_at' => 'datetime',
        'edited_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ReviewVote::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ReviewReply::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ReviewReport::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', ReviewStatus::APPROVED->value);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified_purchase', true);
    }
}