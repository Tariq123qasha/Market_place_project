<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportDepartment extends Model
{
    protected $fillable = [
        'name', 'code', 'description', 'manager_id', 'is_active', 'auto_assignment'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'auto_assignment' => 'boolean',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }
}