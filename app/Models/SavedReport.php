<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedReport extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'report_type',
        'parameters',
        'file_name',
        'file_url',
        'file_size',
        'status',
        'error_message',
        'data_from',
        'data_to',
        'generated_at',
    ];

    protected $casts = [
        'parameters' => 'array',
        'data_from' => 'date',
        'data_to' => 'date',
        'generated_at' => 'datetime',
        'file_size' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}