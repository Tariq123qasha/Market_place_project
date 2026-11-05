<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvertisingPackage extends Model
{
    protected $fillable = [
        'name',
        'description',
        'type',
        'price',
        'duration_days',
        'max_products','max_banners',
        'features',
        'is_active',
        'position',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'duration_days' => 'integer',
        'max_products' => 'integer',
        'features' => 'array',
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    public function purchases(): HasMany
    {
        return $this->hasMany(BranchAdPurchase::class, 'package_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }
    /**
 * بناء snapshot كامل للعنوان (يُخزَّن في Order/Shipment)
 */
public function toSnapshot(): array
{
    return [
        // ═══ الإحداثيات ✅ ═══
        'latitude'  => $this->latitude ? (float) $this->latitude : null,
        'longitude' => $this->longitude ? (float) $this->longitude : null,

        // ═══ الاسم والاتصال ═══
        'full_name' => $this->full_name,
        'phone'     => $this->phone,
        'phone_alternate' => $this->phone_alternate,

        // ═══ العنوان الكامل ═══
        'country'      => $this->country,
        'country_code' => $this->country_code,
        'city'         => $this->city,
        'state_province' => $this->state_province,
        'district'     => $this->district,
        'street'       => $this->street,
        'building_number'  => $this->building_number,
        'apartment_number' => $this->apartment_number,
        'floor_number' => $this->floor_number,
        'postal_code'  => $this->postal_code,
        'additional_directions' => $this->additional_directions,

        // ═══ Metadata ═══
        'address_id' => $this->id,
        'label'      => $this->label,
        'type'       => $this->type,
    ];
}

/**
 * هل العنوان له إحداثيات صحيحة؟
 */
public function hasCoordinates(): bool
{
    return $this->latitude && $this->longitude
        && $this->latitude != 0 && $this->longitude != 0;
}
}