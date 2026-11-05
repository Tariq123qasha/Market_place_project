<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Customer extends Model
{
    protected $fillable = [
        'user_id',
        'date_of_birth',
        'gender',
        'preferred_language',
        'preferred_currency',
        'newsletter_subscribed',
        'marketing_emails',
        'sms_notifications',
        'push_notifications',
        'show_real_name_in_reviews',
        'share_activity_for_recommendations',
        'total_orders',
        'total_spent',
        'average_order_value',
        'last_order_at',
        'first_order_at',
        'loyalty_points',
        'loyalty_points_expiring_next',
        'loyalty_tier',
        'loyalty_tier_updated_at',
        'status',
        'suspended_reason',
        'suspended_at',
        'tags',
        'customer_segment',
        'referred_by',
        'referral_code',
        'last_active_at',
        'last_purchase_at',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'last_order_at' => 'datetime',
        'first_order_at' => 'datetime',
        'loyalty_tier_updated_at' => 'datetime',
        'suspended_at' => 'datetime',
        'last_active_at' => 'datetime',
        'last_purchase_at' => 'datetime',
        'newsletter_subscribed' => 'boolean',
        'marketing_emails' => 'boolean',
        'sms_notifications' => 'boolean',
        'push_notifications' => 'boolean',
        'show_real_name_in_reviews' => 'boolean',
        'share_activity_for_recommendations' => 'boolean',
        'loyalty_points_expiring_next' => 'array',
        'tags' => 'array',
        'total_spent' => 'decimal:2',
        'average_order_value' => 'decimal:2',
        'total_orders' => 'integer',
        'loyalty_points' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            if (empty($customer->referral_code)) {
                $customer->referral_code = strtoupper(Str::random(8));
            }
        });
    }

    // ==================== العلاقات ====================
public function addLoyaltyPoints(int $points, string $reason): void
{
    $this->increment('loyalty_points', $points);
}
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Customer::class, 'referred_by');
    }
/**
 * طلبات العميل
 */
public function orders(): HasMany
{
    return $this->hasMany(Order::class);
}
    // ==================== الدوال المساعدة ====================

    public function getDefaultShippingAddressAttribute()
    {
        return $this->addresses()->where('is_default_shipping', true)->first()
            ?? $this->addresses()->first();
    }

    public function getDefaultBillingAddressAttribute()
    {
        return $this->addresses()->where('is_default_billing', true)->first()
            ?? $this->default_shipping_address;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isVip(): bool
    {
        return in_array($this->loyalty_tier, ['gold', 'platinum']);
    }

    // ==================== Scopes ====================

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
/**
 * قوائم الرغبات الخاصة بالعميل
 */
public function wishlists(): HasMany
{
    return $this->hasMany(Wishlist::class);
}
public function deliveryRatings(): HasMany
{
    return $this->hasMany(\App\Models\DeliveryAgentRating::class);
}
/**
 * قائمة المقارنة للعميل
 */
public function compare(): HasOne
{
    return $this->hasOne(Compare::class);
}
    public function scopeBySegment($query, string $segment)
    {
        return $query->where('customer_segment', $segment);
    }

    public function scopeHighValue($query)
    {
        return $query->where('total_spent', '>=', 5000);
    }
}