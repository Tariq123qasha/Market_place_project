<?php

namespace App\Services;

use App\Models\FeaturedProduct;
use Illuminate\Support\Collection;

class FeaturedProductsService
{
    /**
     * الحصول على المنتجات المميزة للصفحة الرئيسية مع الشارة.
     *
     * @param int $limit
     * @return Collection<Product>
     */
public function getForHomePage(int $limit = 12): Collection
{
    $featuredProducts = FeaturedProduct::query()
        ->with([
            'product' => function ($query) {
                $query->with([
                    'images',
                    'branch',
                    'variants',
                ]);

                // ✅ subquery واحد لحساب المبيعات (بدل 24 استعلاماً)
                $query->withSum(['orderItems as delivered_sales_sum' => function ($q) {
                    $q->whereHas('subOrder', fn($sq) => $sq->where('status', 'delivered'));
                }], 'quantity');
            }
        ])
        ->active()
        ->whereHas('product', fn($q) => $q->where('status', 'active'))
        ->orderBy('position')
        ->take($limit)
        ->get();

    return $featuredProducts->map(function ($featured) {
        if (! is_object($featured) || ! method_exists($featured, 'product')) {
            return null;
        }

        $product = $featured->product;
        if ($product) {
            $product->featured_label = $featured->featured_label;
            $product->featured_type  = $featured->type;
        }
        return $product;
    })->filter()->values();
}

    /**
     * إلغاء تمييز المنتجات المنتهية.
     *
     * @return int
     */
    public function expireFeatured(): int
    {
        return FeaturedProduct::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);
    }

    /**
     * مسح كاش المنتجات المميزة.
     * لا حاجة لها الآن، لكن أبقيناها فارغة للتوافق.
     */
    public function flushCache(): void
    {
        // لا تفعل شيئاً
    }
}