<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAgentLocation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'agent_id', 'task_id', 'lat', 'lng',
        'accuracy_m', 'speed_kmh', 'heading', 'battery_percent',
        'source', 'recorded_at',
    ];

    protected $casts = [
        'lat'             => 'decimal:7',
        'lng'             => 'decimal:7',
        'accuracy_m'      => 'integer',
        'speed_kmh'       => 'decimal:2',
        'heading'         => 'decimal:2',
        'battery_percent' => 'integer',
        'recorded_at'     => 'datetime',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'agent_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class, 'task_id');
    }

    public function scopeRecent($q, int $minutes = 30)
    {
        return $q->where('recorded_at', '>=', now()->subMinutes($minutes));
    }

    public function scopeForTask($q, int $taskId)
    {
        return $q->where('task_id', $taskId);
    }
}