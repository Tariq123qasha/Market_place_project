<?php
// app/Models/BranchShippingSettings.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchShippingSettings extends Model
{
    protected $fillable = [
        'branch_id', 'handling_days_min', 'handling_days_max',
        'cut_off_time', 'packaging_weight_grams',
        'default_box_length_cm', 'default_box_width_cm', 'default_box_height_cm',
        'international_shipping_enabled', 'international_countries',
        'cod_enabled', 'cod_fee', 'shipping_policy',
    ];

    protected $casts = [
        'handling_days_min' => 'integer',
        'handling_days_max' => 'integer',
        'cut_off_time' => 'string',
        'packaging_weight_grams' => 'integer',
        'international_shipping_enabled' => 'boolean',
        'international_countries' => 'array',
        'cod_enabled' => 'boolean',
        'cod_fee' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}