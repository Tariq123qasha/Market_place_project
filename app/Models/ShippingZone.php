<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $fillable = [
        'branch_id', 'name', 'description',
        'countries', 'regions', 'cities', 'postal_codes',
        'is_active', 'position',
    ];

    protected $casts = [
        'countries' => 'array',
        'regions' => 'array',
        'cities' => 'array',
        'postal_codes' => 'array',
        'is_active' => 'boolean',
        'position' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
/**
 * ✅ المندوبون المُغطّون لهذه المنطقة.
 */
public function deliveryAgents(): BelongsToMany
{
    return $this->belongsToMany(
        DeliveryAgent::class,
        'delivery_agent_zones',
        'shipping_zone_id',
        'agent_id'
    )
        ->withPivot('priority', 'is_primary', 'is_active')
        ->withTimestamps();
}
    public function methods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class, 'shipping_zone_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }

    /**
     * التحقق من تطابق العنوان مع المنطقة.
     */
    public function matchesAddress(Address $address): bool
{
    $countries = $this->countries ?? [];
    $cities = $this->cities ?? [];
    $regions = $this->regions ?? [];
    $postalCodes = $this->postal_codes ?? [];

    // فحص الدولة أولاً
    if (!empty($countries) && !in_array($address->country_code, $countries) && !in_array($address->country, $countries)) {
        return false;
    }

    if (!empty($cities) && in_array($address->city, $cities)) return true;
    if (!empty($regions) && in_array($address->state_province, $regions)) return true;
    if (!empty($postalCodes) && in_array($address->postal_code, $postalCodes)) return true;

    // إذا لم تُحدد أي مدن/مناطق/رموز بريدية، تكون المنطقة عامة
    return empty($cities) && empty($regions) && empty($postalCodes);
}
}