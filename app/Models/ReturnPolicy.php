<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnPolicy extends Model
{
    protected $fillable = [
        'scope_type',
        'scope_id',
        'return_window_days',
        'allow_change_of_mind',
        'change_of_mind_fee',
        'must_be_unopened',
        'must_have_original_packaging',
        'policy_text',
        'is_active',
    ];

    protected $casts = [
        'return_window_days' => 'integer',
        'allow_change_of_mind' => 'boolean',
        'must_be_unopened' => 'boolean',
        'must_have_original_packaging' => 'boolean',
        'is_active' => 'boolean',
        'change_of_mind_fee' => 'decimal:2',
    ];
}