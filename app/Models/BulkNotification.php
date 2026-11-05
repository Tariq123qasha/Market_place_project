<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkNotification extends Model
{
    protected $fillable = [
        'title',
        'body',
        'action_url',
        'action_text',
        'image_url',
        'target_audience',
        'target_data',
        'channels',
        'scheduled_at',
        'sent_at',
        'status',
        'total_recipients',
        'sent_count',
        'read_count',
        'created_by',
    ];

    protected $casts = [
        'target_data' => 'array',
        'channels' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'total_recipients' => 'integer',
        'sent_count' => 'integer',
        'read_count' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}