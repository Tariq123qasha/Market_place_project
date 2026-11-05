<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BannerStat extends Model
{
    protected $fillable = [
        'banner_id',
        'date',
        'impressions',
        'clicks',
        'orders_generated',
        'revenue_generated',
    ];

    protected $casts = [
        'date' => 'date',
        'impressions' => 'integer',
        'clicks' => 'integer',
        'orders_generated' => 'integer',
        'revenue_generated' => 'decimal:2',
    ];

    public function banner(): BelongsTo
    {
        return $this->belongsTo(Banner::class);
    }
}