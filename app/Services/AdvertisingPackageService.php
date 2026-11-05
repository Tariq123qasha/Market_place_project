<?php

namespace App\Services;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\PackageNotActiveException;
use App\Models\AdvertisingPackage;
use App\Models\FeaturedProduct;
use App\Models\FeaturedStore;
use App\Models\Branch;
use App\Services\Banner;
use App\Models\BranchAdPurchase;
use App\Models\WalletTransaction;
use App\Notifications\BranchAdPackagePurchased;
use App\Notifications\AdminAdPackagePurchased;
use Illuminate\Support\Facades\DB;

class AdvertisingPackageService
{
    /**
     * شراء باقة إعلانية وتفعيلها.
     *
     * @param Branch $branch
     * @param AdvertisingPackage $package
     * @param array $productIds
     * @return BranchAdPurchase
     */
    public function purchase(Branch $branch, AdvertisingPackage $package, array $productIds = []): BranchAdPurchase
    {
        // 1. التحقق من أن الباقة نشطة
        if (!$package->is_active) {
            throw new PackageNotActiveException('هذه الباقة غير نشطة حالياً');
        }

        // 2. التحقق من صحة السعر
        if (!$package->price || $package->price <= 0) {
            throw new \Exception('سعر الباقة غير صالح');
        }

        // 3. التحقق من وجود محفظة للفرع
        $branchWallet = $branch->user->wallet;
        if (!$branchWallet) {
            throw new \Exception('لا توجد محفظة للفرع');
        }

        // 4. التحقق من الرصيد الكافي
        if (!$branchWallet->hasSufficientBalance((float) $package->price)) {
            throw new InsufficientBalanceException('رصيد المحفظة غير كافٍ');
        }

        // 5. إذا كانت باقة منتجات، تحقق من وجود منتجات صالحة
        if ($package->type === 'featured_products' && empty($productIds)) {
            throw new \Exception('يجب اختيار منتج واحد على الأقل للتمييز');
        }

        return DB::transaction(function () use ($branch, $package, $productIds, $branchWallet) {
            // خصم المبلغ
            $branchWallet->debit((float) $package->price);
            WalletTransaction::record(
                $branchWallet,
                'spending',
                -(float) $package->price,
                'ad_purchase',
                $package->id,
                "شراء باقة إعلانية: {$package->name}"
            );

            // إنشاء عملية الشراء
            $purchase =BranchAdPurchase::create([
    'branch_id' => $branch->id,
    'package_id' => $package->id,
    'amount' => $package->price,
    'payment_method' => 'wallet',
    'starts_at' => now(),
    'expires_at' => now()->addDays($package->duration_days),
    'status' => 'active',
    'products_data' => $productIds,
    'max_banners' => $package->type === 'banner' ? ($package->max_banners ?? null) : null, // ✅ القيمة الصحيحة
]);

            // تفعيل التمييز أو الإعلان حسب نوع الباقة
            $this->activatePackage($branch, $package, $productIds, $purchase);

            // إرسال الإشعارات
            $branch->user->notify(new BranchAdPackagePurchased($purchase));

            $admins = \App\Models\User::where('user_type', 'super_admin')->get();
            foreach ($admins as $admin) {
                $admin->notify(new AdminAdPackagePurchased($purchase));
            }

            return $purchase;
        });
    }

    /**
     * توجيه التفعيل حسب نوع الباقة.
     */
    private function activatePackage(Branch $branch, AdvertisingPackage $package, array $productIds, BranchAdPurchase $purchase): void
    {
        match ($package->type) {
            'featured_products' => $this->activateFeaturedProducts($branch, $package, $productIds, $purchase),
            'featured_store' => $this->activateFeaturedStore($branch, $package),
            'banner' => $this->activateBannerPackage($branch, $package, $purchase),
            'search_priority' => $this->activateSearchPriority($branch, $package, $productIds, $purchase),
            default => throw new \Exception('نوع باقة غير معروف'),
        };
    }
/**
 * تجديد باقة إعلانية (تمديد الحالية أو إنشاء جديدة).
 *
 * @param BranchAdPurchase $purchase
 * @return BranchAdPurchase
 */
public function renew(BranchAdPurchase $purchase): BranchAdPurchase
{
    $branch = $purchase->branch;
    $package = $purchase->package;
    $branchWallet = $branch->user->wallet;

    if (!$branchWallet || !$branchWallet->hasSufficientBalance((float) $package->price)) {
        throw new InsufficientBalanceException('رصيد المحفظة غير كافٍ للتجديد');
    }

    return DB::transaction(function () use ($branch, $package, $purchase, $branchWallet) {
        // خصم المبلغ
        $branchWallet->debit((float) $package->price);
        WalletTransaction::record(
            $branchWallet,
            'spending',
            -(float) $package->price,
            'ad_renewal',
            $purchase->id,
            "تجديد باقة إعلانية: {$package->name}"
        );

        // تحديث نفس السجل بحالة نشطة وتمديد الفترة
        $newExpiresAt = now()->addDays($package->duration_days);
        $purchase->update([
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => $newExpiresAt,
        ]);

        // ✅ حذف السجلات القديمة المرتبطة بالباقة لتفادي التكرار
        $this->clearPreviousItems($purchase);

        // ✅ إعادة تفعيل العناصر باستخدام نفس منطق الشراء
        $this->activatePackage(
            $branch,
            $package,
            $purchase->products_data ?? [],
            $purchase
        );

        // إشعار التجديد
        $branch->user->notify(new BranchAdPackagePurchased($purchase));

        return $purchase;
    });
}
private function reactivatePurchaseItems(BranchAdPurchase $purchase, $newExpiresAt): void
{
    match ($purchase->package->type) {
        'featured_products', 'search_priority' => $this->reactivateProducts($purchase, $newExpiresAt),
        'featured_store' => $this->reactivateStore($purchase, $newExpiresAt),
        'banner' => Banner::where('branch_ad_purchase_id', $purchase->id)
            ->update(['is_active' => true, 'expires_at' => $newExpiresAt]),
        default => null,
    };
}

private function reactivateProducts(BranchAdPurchase $purchase, $newExpiresAt): void
{
    $productIds = $purchase->products_data ?? [];

    // حذف السجلات القديمة المرتبطة بالباقة (لتفادي التكرار)
    FeaturedProduct::where('transaction_id', $purchase->id)->delete();

    foreach ($productIds as $productId) {
        $product = \App\Models\Product::find($productId);
        if (!$product || $product->branch_id !== $purchase->branch_id || $product->status !== 'active') {
            continue;
        }

        FeaturedProduct::create([
            'product_id' => $productId,
            'branch_id' => $purchase->branch_id,
            'type' => $purchase->package->type === 'search_priority' ? 'search_priority' : 'branch_paid',
            'starts_at' => now(),
            'expires_at' => $newExpiresAt,
            'package_name' => $purchase->package->name,
            'package_cost' => $purchase->package->price,
            'transaction_id' => $purchase->id,
            'featured_label' => $purchase->package->name,
            'is_active' => true,
        ]);
    }
}

private function reactivateStore(BranchAdPurchase $purchase, $newExpiresAt): void
{
    FeaturedStore::where('branch_id', $purchase->branch_id)
        ->update(['is_active' => true, 'expires_at' => $newExpiresAt]);
}
/**
 * إضافة منتجات إلى باقة نشطة (منتجات مميزة أو أولوية بحث).
 */
public function addProductsToPurchase(BranchAdPurchase $purchase, array $productIds): void
{
    if (!in_array($purchase->package->type, ['featured_products', 'search_priority'])) {
        throw new \Exception('هذه الباقة لا تدعم إضافة منتجات');
    }

    if ($purchase->status !== 'active') {
        throw new \Exception('لا يمكن إضافة منتجات إلى باقة غير نشطة');
    }

    $max = $purchase->package->max_products;
    $currentIds = $purchase->products_data ?? [];
    $newIds = array_unique(array_merge($currentIds, $productIds));

    if ($max !== null && count($newIds) > $max) {
        throw new \Exception("الحد الأقصى للمنتجات هو {$max}");
    }

    DB::transaction(function () use ($purchase, $productIds) {
        foreach ($productIds as $productId) {
            $product = \App\Models\Product::find($productId);
            if (!$product || $product->branch_id !== $purchase->branch_id || $product->status !== 'active') {
                continue;
            }

            // تجنب التكرار إذا كان السجل موجوداً
            $exists = FeaturedProduct::where('transaction_id', $purchase->id)
                ->where('product_id', $productId)
                ->exists();

            if (!$exists) {
                FeaturedProduct::create([
                    'product_id' => $productId,
                    'branch_id' => $purchase->branch_id,
                    'type' => $purchase->package->type === 'search_priority' ? 'search_priority' : 'branch_paid',
                    'starts_at' => now(),
                    'expires_at' => $purchase->expires_at,
                    'package_name' => $purchase->package->name,
                    'package_cost' => $purchase->package->price,
                    'transaction_id' => $purchase->id,
                    'featured_label' => $purchase->package->name,
                    'is_active' => true,
                ]);
            }
        }

        // تحديث products_data في سجل الشراء
        $purchase->update(['products_data' => array_unique(array_merge($purchase->products_data ?? [], $productIds))]);
    });
}
/**
 * تمديد صلاحية العناصر المرتبطة بالباقة النشطة.
 */
private function extendPurchaseItems(BranchAdPurchase $purchase, $newExpiresAt): void
{
    match ($purchase->package->type) {
        'featured_products', 'search_priority' => FeaturedProduct::where('transaction_id', $purchase->id)
            ->update(['expires_at' => $newExpiresAt]),
        'featured_store' => FeaturedStore::where('branch_id', $purchase->branch_id)
            ->where('is_active', true)
            ->update(['expires_at' => $newExpiresAt]),
        'banner' => Banner::where('branch_ad_purchase_id', $purchase->id)
            ->update(['expires_at' => $newExpiresAt]),
        default => null,
    };
}
    /**
     * تفعيل باقة تمييز منتجات.
     */
 private function activateFeaturedProducts(Branch $branch, AdvertisingPackage $package, array $productIds, BranchAdPurchase $purchase): void
{
    if ($package->max_products !== null && count($productIds) > $package->max_products) {
        throw new \Exception("الحد الأقصى للمنتجات هو {$package->max_products}");
    }

    foreach ($productIds as $productId) {
        $product = \App\Models\Product::find($productId);
        if (!$product || $product->branch_id !== $branch->id || $product->status !== 'active') {
            continue;
        }

        FeaturedProduct::updateOrCreate(
            [
                'product_id' => $productId,
                'branch_id' => $branch->id,
                'transaction_id' => $purchase->id,
            ],
            [
                'type' => 'branch_paid',
                'starts_at' => now(),
                'expires_at' => $purchase->expires_at,
                'package_name' => $package->name,
                'package_cost' => $package->price,
                'featured_label' => $package->name,
                'is_active' => true,
            ]
        );
    }
}

    /**
     * تفعيل باقة تمييز متجر.
     */
 private function activateFeaturedStore(Branch $branch, AdvertisingPackage $package): void
{
    if (!$branch->store) {
        throw new \Exception('الفرع لا يملك متجراً لتمييزه');
    }

    FeaturedStore::updateOrCreate(
        ['store_id' => $branch->store->id],
        [
            'branch_id' => $branch->id,
            'starts_at' => now(),
            'expires_at' => now()->addDays($package->duration_days),
            'featured_label' => $package->name,
            'is_active' => true,
        ]
    );
}

    /**
     * تفعيل باقة بانر (تخزين معرف الشراء لإنشاء البانر لاحقاً).
     */
    private function activateBannerPackage(Branch $branch, AdvertisingPackage $package, BranchAdPurchase $purchase): void
    {
        session(['pending_banner_purchase_id' => $purchase->id]);
    }

    /**
     * تفعيل باقة أولوية البحث (تخزين المنتجات المعززة).
     */
private function activateSearchPriority(Branch $branch, AdvertisingPackage $package, array $productIds, BranchAdPurchase $purchase): void
{
    foreach ($productIds as $productId) {
        $product = \App\Models\Product::find($productId);
        if (!$product || $product->branch_id !== $branch->id || $product->status !== 'active') {
            continue;
        }

        FeaturedProduct::updateOrCreate(
            [
                'product_id' => $productId,
                'branch_id' => $branch->id,
                'transaction_id' => $purchase->id,
            ],
            [
                'type' => 'search_priority',
                'starts_at' => now(),
                'expires_at' => $purchase->expires_at,
                'package_name' => $package->name,
                'package_cost' => $package->price,
                'featured_label' => 'أولوية بحث',
                'is_active' => true,
            ]
        );
    }
}
/**
 * مسح السجلات القديمة المرتبطة بالباقة قبل إعادة التفعيل.
 *
 * @param BranchAdPurchase $purchase
 * @return void
 */
private function clearPreviousItems(BranchAdPurchase $purchase): void
{
    match ($purchase->package->type) {
        'featured_products', 'search_priority' => FeaturedProduct::where('transaction_id', $purchase->id)->delete(),
        'featured_store' => FeaturedStore::where('branch_id', $purchase->branch_id)->delete(),
        'banner' => Banner::where('branch_ad_purchase_id', $purchase->id)->update(['is_active' => false]),
        default => null,
    };
}

}