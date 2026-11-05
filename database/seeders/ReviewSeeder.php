<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductRatingSummary;
use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReviewSeeder extends Seeder
{
    private array $positiveTitles = [
        'منتج ممتاز', 'جودة عالية', 'أفضل من توقعاتي', 'يستحق الشراء',
        'رائع جداً', 'تجربة ناجحة', 'أنصح به بشدة', 'منتج أصلي',
        'ممتاز والتوصيل سريع', 'سعيد بالشراء',
    ];

    private array $neutralTitles = [
        'منتج جيد', 'مقبول', 'لا بأس به', 'يؤدي الغرض',
        'جيد لكن هناك أفضل', 'تجربة متوسطة',
    ];

    private array $negativeTitles = [
        'لم يلبِّ توقعاتي', 'جودة أقل من المتوقع', 'توقعت أفضل',
        'لا أنصح به', 'منتج مخيب', 'ندمت على الشراء',
    ];

    private array $positiveContents = [
        'منتج ممتاز، الجودة عالية والتوصيل سريع. أنصح به بشدة.',
        'استلمته بحالة ممتازة، مطابق للوصف تماماً. سعيد بالشراء.',
        'جودة رائعة وسعر مناسب. سأكرر الشراء بالتأكيد.',
        'منتج أصلي 100%، تعامل البائع محترف.',
        'أفضل من توقعاتي، أنصح به لكل من يبحث عن الجودة.',
    ];

    private array $neutralContents = [
        'منتج جيد بشكل عام، لكن التغليف كان يمكن أن يكون أفضل.',
        'مقبول مقارنة بالسعر، لكن ينقصه بعض التحسينات.',
        'يؤدي الغرض، لكن ليس بجودة عالية.',
    ];

    private array $negativeContents = [
        'لم يعجبني، توقعت جودة أعلى من ذلك.',
        'المنتج أقل من التوقعات، لن أكرر الشراء.',
        'الجودة ضعيفة مقارنة بالسعر المدفوع.',
    ];

    /**
     * ~5-7 مراجعات لكل منتج = ~700-1000 مراجعة
     */
    public function run(): void
    {
        $products = Product::doesntHave('reviews')->get();
        $customers = Customer::all();

        if ($products->isEmpty()) {
            $this->command->info('ℹ️ All products already have reviews');
            return;
        }

        if ($customers->isEmpty()) {
            $this->command->error('❌ No customers found. Run DemoDataSeeder first.');
            return;
        }

        $totalCreated = 0;

        DB::transaction(function () use ($products, $customers, &$totalCreated) {
            foreach ($products as $product) {
                $reviewCount = rand(5, 7);
                $reviewers = $customers->random(min($reviewCount, $customers->count()));

                foreach ($reviewers as $customer) {
                    $this->createReview($product, $customer);
                    $totalCreated++;
                }

                // Aggregate summary
                $this->updateRatingSummary($product);
            }
        });

        $this->command->info('✅ Reviews: ' . Review::count() . " ({$totalCreated} new)");
        $this->command->info('✅ Rating summaries: ' . ProductRatingSummary::count());
        $this->command->info('✅ Products updated with avg ratings: ' . Product::where('total_reviews', '>', 0)->count());
    }

    private function createReview(Product $product, Customer $customer): void
    {
        // Weighted distribution: 65% positive, 20% neutral, 15% negative
        $random = rand(1, 100);

        if ($random <= 65) {
            $rating = rand(4, 5);
            $title = $this->positiveTitles[array_rand($this->positiveTitles)];
            $content = $this->positiveContents[array_rand($this->positiveContents)];
        } elseif ($random <= 85) {
            $rating = 3;
            $title = $this->neutralTitles[array_rand($this->neutralTitles)];
            $content = $this->neutralContents[array_rand($this->neutralContents)];
        } else {
            $rating = rand(1, 2);
            $title = $this->negativeTitles[array_rand($this->negativeTitles)];
            $content = $this->negativeContents[array_rand($this->negativeContents)];
        }

        Review::create([
            'product_id'           => $product->id,
            'customer_id'          => $customer->id,
            'order_item_id'        => null,
            'rating'               => $rating,
            'title'                => $title,
            'content'              => $content,
            'quality_rating'       => max(1, min(5, $rating + rand(-1, 1))),
            'value_rating'         => max(1, min(5, $rating + rand(-1, 1))),
            'accuracy_rating'      => max(1, min(5, $rating + rand(-1, 1))),
            'pros'                 => null,
            'cons'                 => null,
            'images'               => null,
            'is_verified_purchase' => rand(0, 1) === 1,
            'helpful_count'        => rand(0, 50),
            'not_helpful_count'    => rand(0, 10),
            'status'               => 'approved',
            'auto_approved'        => true,
            'approved_by'          => null,
            'approved_at'          => now(),
        ]);
    }

    private function updateRatingSummary(Product $product): void
    {
        $stats = Review::where('product_id', $product->id)
            ->where('status', 'approved')
            ->selectRaw('
                COUNT(*) as total,
                COALESCE(AVG(rating), 0) as avg_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one,
                SUM(CASE WHEN images IS NOT NULL THEN 1 ELSE 0 END) as with_images
            ')
            ->first();

        $total = (int) ($stats->total ?? 0);
        $avg = round((float) ($stats->avg_rating ?? 0), 2);

        $percent = fn(int $count): float => $total > 0 ? round(($count / $total) * 100, 2) : 0;

        ProductRatingSummary::updateOrCreate(
            ['product_id' => $product->id],
            [
                'average_rating'      => $avg,
                'total_reviews'       => $total,
                'total_ratings'       => $total,
                'five_star_count'     => (int) ($stats->five ?? 0),
                'five_star_percent'   => $percent((int) ($stats->five ?? 0)),
                'four_star_count'     => (int) ($stats->four ?? 0),
                'four_star_percent'   => $percent((int) ($stats->four ?? 0)),
                'three_star_count'    => (int) ($stats->three ?? 0),
                'three_star_percent'  => $percent((int) ($stats->three ?? 0)),
                'two_star_count'      => (int) ($stats->two ?? 0),
                'two_star_percent'    => $percent((int) ($stats->two ?? 0)),
                'one_star_count'      => (int) ($stats->one ?? 0),
                'one_star_percent'    => $percent((int) ($stats->one ?? 0)),
                'reviews_with_images' => (int) ($stats->with_images ?? 0),
                'last_updated_at'     => now(),
            ]
        );

        // Update product's denormalized fields
        $product->update([
            'average_rating' => $avg,
            'total_reviews'  => $total,
        ]);
    }
}