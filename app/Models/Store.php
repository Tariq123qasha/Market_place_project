<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Store extends Model
{
    protected $fillable = [
        'branch_id',
        'slug',
        'name',
        'description',
        'short_description',
        'slogan',
        'logo_url',
        'cover_url',
        'favicon_url',
        'email',
        'phone',
        'whatsapp',
        'website',
        'country',
        'city',
        'address',
        'postal_code',
        'latitude',
        'longitude',
        'category_id',
        'categories',
        'facebook_url',
        'instagram_url',
        'twitter_url',
        'tiktok_url',
        'snapchat_url',
        'youtube_url',
        'commercial_registration_number',
        'tax_registration_number',
        'return_policy',
        'privacy_policy',
        'default_shipping_days',
        'free_shipping_minimum',
        'status',
        'is_verified',
        'is_featured',
        'featured_until',
        'meta_title',
        'meta_description',
        'last_name_change_at',
    ];

    protected $casts = [
        'categories' => 'array',
        'featured_until' => 'datetime',
        'last_name_change_at' => 'datetime',
        'is_verified' => 'boolean',
        'is_featured' => 'boolean',
        'free_shipping_minimum' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    protected static function booted(): void
    {
        static::creating(function (Store $store) {
            if (empty($store->slug)) {
                $store->slug = Str::slug($store->name);
            }
        });
    }

    /**
     * العلاقة مع الفرع
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }


public function featuredStore(): HasOne
{
    return $this->hasOne(\App\Models\FeaturedStore::class);
}

public function isFeatured(): bool
{
    return $this->featuredStore()
        ->where('is_active', true)
        ->where('starts_at', '<=', now())
        ->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
        })
        ->exists();
}

    /**
     * العلاقة مع التصنيف الرئيسي
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * الحصول على رابط المتجر
     */
   public function getUrlAttribute(): string
{
    return url('/stores/' . $this->slug);
}

    /**
     * التحقق من حالة المتجر
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * نطاق المتاجر النشطة
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * نطاق المتاجر المميزة
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }
}