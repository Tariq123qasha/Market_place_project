<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompareItem extends Model
{
    protected $fillable = [
        'compare_id',
        'product_id',
        'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    /**
     * قائمة المقارنة
     */
    public function compare(): BelongsTo
    {
        return $this->belongsTo(Compare::class);
    }

    /**
     * المنتج
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}