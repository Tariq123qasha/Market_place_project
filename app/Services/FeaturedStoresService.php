<?php

namespace App\Services;

use App\Models\FeaturedStore;
use Illuminate\Support\Collection;

class FeaturedStoresService
{
    /**
     * الحصول على المتاجر المميزة للصفحة الرئيسية مع الشارة.
     *
     * @param int $limit
     * @return Collection<Store>
     */
    public function getForHomePage(int $limit = 10): Collection
    {
        $featuredStores = FeaturedStore::with('store.category', 'branch')
            ->active()
            ->whereHas('store', fn($q) => $q->where('status', 'active'))
            ->orderBy('position')
            ->take($limit)
            ->get();

        $stores = $featuredStores->map(function ($featured) {
            if (!is_object($featured) || !method_exists($featured, 'store')) {
                return null;
            }

            $store = $featured->store;
            if ($store) {
                $store->featured_label = $featured->featured_label;
            }
            return $store;
        })->filter();

        return $stores->values();
    }

    /**
     * إلغاء تمييز المتاجر المنتهية.
     *
     * @return int
     */
    public function expireFeatured(): int
    {
        return FeaturedStore::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);
    }

    /**
     * مسح كاش المتاجر المميزة.
     * لا حاجة لها الآن، لكن أبقيناها فارغة للتوافق.
     */
    public function flushCache(): void
    {
        // لا تفعل شيئاً
    }
}