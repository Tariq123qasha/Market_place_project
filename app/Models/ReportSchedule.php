<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSchedule extends Model
{
    protected $fillable = [
        'user_id',
        'report_type',
        'report_name',
        'parameters',
        'frequency',
        'scheduled_time',
        'scheduled_day',
        'output_format',
        'email_to',
        'is_active',
        'last_generated_at',
        'next_generation_at',
    ];

    protected $casts = [
        'parameters' => 'array',
        'email_to' => 'array',
        'scheduled_time' => 'string',
        'last_generated_at' => 'datetime',
        'next_generation_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}