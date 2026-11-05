<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportAgent extends Model
{
    protected $fillable = [
        'user_id', 'departments', 'status', 'is_active',
        'total_tickets_resolved', 'average_rating', 'average_response_time_minutes', 'last_active_at'
    ];

    protected $casts = [
        'departments' => 'array',
        'is_active' => 'boolean',
        'last_active_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}