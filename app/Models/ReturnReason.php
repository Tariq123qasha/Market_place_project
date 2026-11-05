<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnReason extends Model
{
    protected $fillable = [
        'reason_ar',
        'reason_en',
        'category',
        'requires_images',
        'requires_inspection',
        'refund_shipping',
        'return_shipping_paid_by',
        'is_active',
        'max_days_from_delivery',
        'position',
    ];

    protected $casts = [
        'requires_images' => 'boolean',
        'requires_inspection' => 'boolean',
        'refund_shipping' => 'boolean',
        'is_active' => 'boolean',
        'max_days_from_delivery' => 'integer',
        'position' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('position');
    }
}