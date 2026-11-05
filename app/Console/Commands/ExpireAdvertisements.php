<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\FeaturedProduct;
use App\Models\FeaturedStore;
use App\Models\BranchAdPurchase;
use App\Notifications\BranchAdPackageExpired;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ExpireAdvertisements extends Command
{
    protected $signature = 'advertisements:expire';
    protected $description = 'تعطيل البنرات والمنتجات والمتاجر المميزة والباقات الإعلانية المنتهية';

    public function handle(): int
    {
        $expiredBanners = $this->expireBanners();
        $expiredFeaturedProducts = $this->expireFeaturedProducts();
        $expiredFeaturedStores = $this->expireFeaturedStores();
        $expiredPackages = $this->expirePackages();

        if (($expiredBanners + $expiredFeaturedProducts + $expiredFeaturedStores + $expiredPackages) > 0) {
            Cache::flush();
        }

        $this->info("تم تعطيل: {$expiredBanners} بنر، {$expiredFeaturedProducts} منتج مميز، {$expiredFeaturedStores} متجر مميز، {$expiredPackages} باقة إعلانية.");

        return self::SUCCESS;
    }

    /**
     * تعطيل البنرات المنتهية.
     */
    private function expireBanners(): int
    {
        return Banner::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);
    }

    /**
     * تعطيل المنتجات المميزة المنتهية.
     */
    private function expireFeaturedProducts(): int
    {
        return FeaturedProduct::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);
    }

    /**
     * تعطيل المتاجر المميزة المنتهية.
     */
    private function expireFeaturedStores(): int
    {
        return FeaturedStore::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['is_active' => false]);
    }

    /**
     * تعطيل الباقات الإعلانية المنتهية وإرسال الإشعارات.
     */
    private function expirePackages(): int
    {
        $expiredPackages = BranchAdPurchase::with(['package', 'branch.user'])
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->get();

        if ($expiredPackages->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($expiredPackages) {
            $count = 0;
            foreach ($expiredPackages as $purchase) {
                // ✅ تعطيل العناصر المرتبطة بالباقة حسب النوع
                $this->deactivatePurchaseItems($purchase);

                // تحديث حالة الشراء
                $purchase->update(['status' => 'expired']);

                // إرسال إشعار للفرع
                if ($purchase->branch?->user) {
                    $purchase->branch->user->notify(new BranchAdPackageExpired($purchase));
                }

                $count++;
            }
            return $count;
        });
    }

    /**
     * تعطيل العناصر المرتبطة بالباقة حسب نوعها.
     */
    private function deactivatePurchaseItems(BranchAdPurchase $purchase): void
    {
        match ($purchase->package->type) {
            'featured_products', 'search_priority' => FeaturedProduct::where('transaction_id', $purchase->id)
                ->update(['is_active' => false]),
            'featured_store' => FeaturedStore::where('branch_id', $purchase->branch_id)
                ->where('is_active', true)
                ->update(['is_active' => false]),
            'banner' => Banner::where('branch_ad_purchase_id', $purchase->id)
                ->update(['is_active' => false]),
            default => null,
        };
    }
}