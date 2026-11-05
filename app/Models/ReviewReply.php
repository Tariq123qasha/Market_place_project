<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewReply extends Model
{
    protected $fillable = ['review_id', 'replier_type', 'replier_id', 'content', 'status'];

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}