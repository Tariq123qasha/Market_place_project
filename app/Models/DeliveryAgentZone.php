<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeliveryAgentZone extends Model
{
   use HasFactory;
 protected $fillable = [
    'agent_id',
    'shipping_zone_id',   // ✅ جديد
    'name',
    'zone_type',
    'coverage',
    'priority',
    'is_primary',
    'is_active',
    'starts_at',
    'expires_at',
    'notes',
];

    protected $casts = [
        'coverage'   => 'array',
        'is_primary' => 'boolean',
        'is_active'  => 'boolean',
        'priority'   => 'integer',
        'starts_at'  => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }
    
/**
 * ✅ منطقة الشحن (من الفرع).
 */
public function shippingZone(): BelongsTo
{
    return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
}

/**
 * ✅ التحقق من التغطية — يستخدم shipping_zone أولاً.
 */
public function coversLocation(float $lat, float $lng, ?string $city = null): bool
{
    // 1. إذا مرتبطة بمنطقة شحن حقيقية → استخدم منطقها
    if ($this->shippingZone) {
        return $this->shippingZone->matchesAddress(
            new \App\Models\Address([
                'city' => $city,
                'latitude' => $lat,
                'longitude' => $lng,
            ])
        );
    }

    // 2. وإلا استخدم JSON coverage
    $coverage = $this->coverage ?? [];

    return match ($this->zone_type) {
        'city'    => $city && ($coverage['city'] ?? null) === $city,
        'radius'  => $this->withinRadius($lat, $lng, $coverage),
        'polygon' => $this->withinPolygon($lat, $lng, $coverage['points'] ?? []),
        default   => false,
    };
}

    public function scopeActive($q)
    {
        return $q->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }
use HasFactory;

protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
{
    return \Database\Factories\Delivery\DeliveryAgentZoneFactory::new();
}
  
    private function withinRadius(float $lat, float $lng, array $coverage): bool
    {
        if (!isset($coverage['lat'], $coverage['lng'], $coverage['radius_km'])) return false;

        $earthKm = 6371;
        $dLat = deg2rad($lat - $coverage['lat']);
        $dLng = deg2rad($lng - $coverage['lng']);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($coverage['lat'])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
        $distanceKm = 2 * $earthKm * asin(sqrt($a));

        return $distanceKm <= $coverage['radius_km'];
    }

    private function withinPolygon(float $lat, float $lng, array $points): bool
    {
        if (count($points) < 3) return false;
        $inside = false;
        $n = count($points);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $points[$i][0]; $yi = $points[$i][1];
            $xj = $points[$j][0]; $yj = $points[$j][1];
            if ((($yi > $lng) !== ($yj > $lng))
                && ($lat < ($xj - $xi) * ($lng - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
        }
        return $inside;
    }
}


