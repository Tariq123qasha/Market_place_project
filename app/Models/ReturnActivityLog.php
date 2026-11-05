<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnActivityLog extends Model
{
  protected $table = 'return_activity_log';
    protected $fillable = [
        'return_request_id',
        'user_id',
        'action',
        'old_status',
        'new_status',
        'comment',
    ];

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}