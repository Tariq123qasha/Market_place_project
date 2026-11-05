<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Banner extends Model
{
  protected $fillable = [
    'title', 'subtitle', 'description',
    'image_url_desktop', 'image_url_tablet', 'image_url_mobile', 'image_alt_text',
    'link_url', 'link_type', 'link_target',
    'button_text', 'button_style',
    'placement', 'position', 'size',
    'starts_at', 'expires_at', 'is_active',
    'target_countries', 'target_cities', 'target_devices', 'target_customer_segments',
    'max_impressions', 'max_clicks',
    'impressions_count', 'clicks_count',
    'created_by',
    'branch_ad_purchase_id', // ✅ أضف هذا السطر
];

    protected $casts = [
        'target_countries' => 'array',
        'target_cities' => 'array',
        'target_devices' => 'array',
        'target_customer_segments' => 'array',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'max_impressions' => 'integer',
        'max_clicks' => 'integer',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
        'position' => 'integer',
    ];

    public function stats(): HasMany
    {
        return $this->hasMany(BannerStat::class);
    }
public function branchAdPurchase()
{
    return $this->belongsTo(BranchAdPurchase::class, 'branch_ad_purchase_id');
}
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });
    }

    public function scopePlacement($query, string $placement)
    {
        return $query->where('placement', $placement)->orderBy('position');
    }
}