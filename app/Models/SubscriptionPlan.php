<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'billing_cycle',
        'trial_days',
        'max_products',
        'commission_discount',
        'features',
        'is_active',
        'position',
    ];

    protected $casts = [
        'features' => 'array',
        'price' => 'decimal:2',
        'commission_discount' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}