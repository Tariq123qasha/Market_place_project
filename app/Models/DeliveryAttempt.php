<?php

namespace App\Models;

use App\Enums\Delivery\AttemptResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAttempt extends Model
{
    protected $fillable = [
        'task_id', 'agent_id', 'attempt_number', 'result',
        'notes', 'photo_url', 'lat', 'lng',
        'next_attempt_at', 'reschedule_reason',
        'attempted_at', 'recorded_by',
    ];

    protected $casts = [
        'result'           => AttemptResult::class,
        'lat'              => 'decimal:7',
        'lng'              => 'decimal:7',
        'attempt_number'   => 'integer',
        'next_attempt_at'  => 'datetime',
        'attempted_at'     => 'datetime',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class, 'task_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isFinal(): bool
    {
        return $this->attempt_number >= config('delivery.max_attempts', 3);
    }
}