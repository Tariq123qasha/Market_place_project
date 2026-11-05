<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'label',
        'type',
        'full_name',
        'phone',
        'phone_alternate',
        'country',
        'country_code',
        'city',
        'state_province',
        'district',
        'street',
        'building_number',
        'apartment_number',
        'floor_number',
        'postal_code',
        'additional_directions',
        'latitude',
        'longitude',
        'is_default_shipping',
        'is_default_billing',
        'is_verified',
        'is_active',
    ];

    protected $casts = [
        'is_default_shipping' => 'boolean',
        'is_default_billing' => 'boolean',
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];
/**
 * Snapshot نصي/مصفوفي للعنوان لحفظه مع الطلب
 * حتى لو تغيّر العنوان لاحقًا يبقى الطلب محتفظًا بنسخة وقت الشراء.
 */
public function toSnapshot(): array
{
    return [
        'id'            => $this->id,
        'label'         => $this->label           ?? null,
        'recipient_name'=> $this->recipient_name  ?? $this->name ?? null,
        'phone'         => $this->phone           ?? $this->recipient_phone ?? null,

        // استخدم اسم العمود الفعلي عندك
        'city'          => $this->address_city    ?? $this->city     ?? null,
        'state'         => $this->address_state   ?? $this->state    ?? null,
        'country'       => $this->address_country ?? $this->country  ?? null,
        'district'      => $this->district        ?? $this->address_district ?? null,
        'street'        => $this->street          ?? $this->address_street   ?? null,
        'building'      => $this->building        ?? null,
        'postal_code'   => $this->postal_code     ?? null,
        'details'       => $this->details         ?? null,

        'latitude'      => $this->latitude  ?? null,
        'longitude'     => $this->longitude ?? null,

        'snapshot_at'   => now()->toIso8601String(),
    ];
}
    // ==================== العلاقات ====================

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
/**
 * هل العنوان يحتوي على إحداثيات جغرافية صالحة؟
 */
public function hasCoordinates(): bool
{
    return !is_null($this->latitude)
        && !is_null($this->longitude)
        && $this->latitude  !== ''
        && $this->longitude !== ''
        && (float) $this->latitude  !== 0.0
        && (float) $this->longitude !== 0.0;
}
    // ==================== الدوال المساعدة ====================

    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->country,
            $this->city,
            $this->district,
            $this->street,
            $this->building_number ? 'مبنى ' . $this->building_number : null,
            $this->apartment_number ? 'شقة ' . $this->apartment_number : null,
        ]);

        return implode('، ', $parts);
    }

    public function makeDefaultShipping(): void
    {
        $this->customer->addresses()->update(['is_default_shipping' => false]);
        $this->update(['is_default_shipping' => true]);
    }

    public function makeDefaultBilling(): void
    {
        $this->customer->addresses()->update(['is_default_billing' => false]);
        $this->update(['is_default_billing' => true]);
    }

    // ==================== Scopes ====================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default_shipping', true);
    }
}