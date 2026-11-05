<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductImageSeeder extends Seeder
{
    /**
     * 3 صور placeholder لكل منتج = 140 × 3 = 420 صورة
     */
    public function run(): void
    {
        $products = Product::doesntHave('images')->get();

        if ($products->isEmpty()) {
            $this->command->info('ℹ️ All products already have images');
            return;
        }

        $colors = ['4f46e5', '10b981', 'f59e0b', 'ef4444', '8b5cf6', '06b6d4', 'ec4899'];

        DB::transaction(function () use ($products, $colors) {
            foreach ($products as $product) {
                $text = urlencode(mb_substr($product->name, 0, 15));

                for ($i = 1; $i <= 3; $i++) {
                    $color = $colors[($product->id + $i) % count($colors)];

                    ProductImage::create([
                        'product_id'    => $product->id,
                        'variant_id'    => null,
                        'original_url'  => "https://placehold.co/1200x1200/{$color}/ffffff?text={$text}-{$i}",
                        'large_url'     => "https://placehold.co/900x900/{$color}/ffffff?text={$text}-{$i}",
                        'medium_url'    => "https://placehold.co/600x600/{$color}/ffffff?text={$text}-{$i}",
                        'thumbnail_url' => "https://placehold.co/300x300/{$color}/ffffff?text={$text}-{$i}",
                        'alt_text'      => "{$product->name} - صورة {$i}",
                        'title'         => $product->name,
                        'file_size'     => rand(50000, 300000),
                        'width'         => 1200,
                        'height'        => 1200,
                        'position'      => $i,
                        'is_primary'    => $i === 1,
                    ]);
                }
            }
        });

        $this->command->info('✅ Product images: ' . ProductImage::count()
            . ' (' . Product::has('images')->count() . ' products with images)');
    }
}