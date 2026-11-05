<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewReport extends Model
{
    protected $fillable = [
        'review_id', 'reported_by', 'reason', 'reason_details',
        'status', 'handled_by', 'handled_at', 'action_taken'
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'reported_by');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}