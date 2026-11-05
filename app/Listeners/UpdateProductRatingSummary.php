<?php

namespace App\Listeners;

use App\Events\ReviewCreated;
use App\Models\ProductRatingSummary;
use App\Models\Review;
use Illuminate\Contracts\Queue\ShouldQueue;

class UpdateProductRatingSummary implements ShouldQueue
{
    public function handle(ReviewCreated $event): void
    {
        $this->update($event->review->product_id);
    }

    public function update(int $productId): void
    {
        $stats = Review::where('product_id', $productId)
            ->approved()
            ->selectRaw('
                COUNT(*) as total_reviews,
                AVG(rating) as average_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star,
                SUM(CASE WHEN images IS NOT NULL AND images != "[]" THEN 1 ELSE 0 END) as with_images
            ')
            ->first();

        $total = $stats->total_reviews ?: 1;

        ProductRatingSummary::updateOrCreate(
            ['product_id' => $productId],
            [
                'average_rating' => round($stats->average_rating ?? 0, 2),
                'total_reviews' => $stats->total_reviews,
                'five_star_count' => $stats->five_star,
                'five_star_percent' => round(($stats->five_star / $total) * 100, 2),
                'four_star_count' => $stats->four_star,
                'four_star_percent' => round(($stats->four_star / $total) * 100, 2),
                'three_star_count' => $stats->three_star,
                'three_star_percent' => round(($stats->three_star / $total) * 100, 2),
                'two_star_count' => $stats->two_star,
                'two_star_percent' => round(($stats->two_star / $total) * 100, 2),
                'one_star_count' => $stats->one_star,
                'one_star_percent' => round(($stats->one_star / $total) * 100, 2),
                'reviews_with_images' => $stats->with_images,
                'last_updated_at' => now(),
            ]
        );

        \App\Models\Product::where('id', $productId)->update([
            'average_rating' => round($stats->average_rating ?? 0, 2),
            'total_reviews' => $stats->total_reviews,
        ]);
    }
}