<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    /**
     * الخصائص القابلة للتعبئة.
     */
    protected $fillable = [
        'name',
        'rate',
        'country_code',
        'state_province',
        'city',
        'is_default',
        'is_active',
        'applies_to_shipping',
        'applies_to_digital_products',
    ];

    /**
     * التحويلات.
     */
    protected $casts = [
        'rate' => 'decimal:2',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'applies_to_shipping' => 'boolean',
        'applies_to_digital_products' => 'boolean',
    ];

    /**
     * نطاق المعدلات النشطة.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * نطاق المعدل الافتراضي.
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * نطاق حسب الدولة.
     */
    public function scopeForCountry($query, ?string $countryCode)
    {
        return $query->where(function ($q) use ($countryCode) {
            $q->whereNull('country_code')
              ->orWhere('country_code', $countryCode);
        });
    }

    /**
     * حساب مبلغ الضريبة.
     */
    public function calculateTax(float $amount): float
    {
        return round($amount * ($this->rate / 100), 2);
    }

    /**
     * الحصول على النسبة المئوية كنص.
     */
    public function getRatePercentageAttribute(): string
    {
        return number_format($this->rate, 2) . '%';
    }
}