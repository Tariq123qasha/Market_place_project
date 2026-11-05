<?php
// app/Models/ShippingCarrier.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class ShippingCarrier extends Model
{
    protected $fillable = [
        'name', 'code', 'display_name', 'description', 'logo_url',
        'website', 'tracking_url_template', 'api_class',
        'api_key', 'api_secret', 'api_endpoint', 'api_sandbox_endpoint',
        'is_sandbox', 'is_active', 'supports_tracking',
        'supports_label_generation', 'supports_pickup', 'supports_international',
        'max_weight_kg', 'max_dimensions_cm', 'position',
    ];

    protected $casts = [
        'is_sandbox' => 'boolean',
        'is_active' => 'boolean',
        'supports_tracking' => 'boolean',
        'supports_label_generation' => 'boolean',
        'supports_pickup' => 'boolean',
        'supports_international' => 'boolean',
        'max_weight_kg' => 'decimal:2',
        'position' => 'integer',
    ];

    protected $hidden = ['api_key', 'api_secret'];

    public function shippingMethods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class, 'carrier_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'carrier_id');
    }

    public function getDecryptedApiKey(): ?string
    {
        return $this->api_key ? Crypt::decryptString($this->api_key) : null;
    }

    public function getTrackingUrl(string $trackingNumber): ?string
    {
        if (!$this->tracking_url_template) return null;
        return str_replace('{tracking_number}', $trackingNumber, $this->tracking_url_template);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }
}