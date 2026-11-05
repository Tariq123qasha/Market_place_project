<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductRatingSummary extends Model
{
  protected $table = 'product_rating_summary';
    protected $primaryKey = 'product_id';
    public $incrementing = false;

    protected $fillable = [
        'product_id', 'average_rating', 'total_reviews', 'total_ratings',
        'five_star_count', 'five_star_percent',
        'four_star_count', 'four_star_percent',
        'three_star_count', 'three_star_percent',
        'two_star_count', 'two_star_percent',
        'one_star_count', 'one_star_percent',
        'reviews_with_images', 'last_updated_at'
    ];

    protected $casts = [
        'average_rating' => 'decimal:2',
        'last_updated_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}