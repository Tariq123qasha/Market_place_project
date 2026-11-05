<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
 use App\Models\Notification;

class WishlistService
{
    /**
     * الحصول على القائمة الافتراضية للعميل (أو إنشاؤها)
     */
    public function getDefaultWishlist(Customer $customer): Wishlist
    {
        $wishlist = $customer->wishlists()->default()->first();

        if (!$wishlist) {
            $wishlist = $customer->wishlists()->create([
                'name' => 'المفضلة',
                'slug' => 'default',
                'is_default' => true,
                'is_active' => true,
            ]);
        }

        return $wishlist;
    }

    /**
     * إضافة / إزالة منتج من قائمة الرغبات (تبديل Toggle)
     */
    public function toggle(Customer $customer, Product $product, ?ProductVariant $variant = null): array
    {
        $wishlist = $this->getDefaultWishlist($customer);

        $item = $wishlist->items()
            ->where('product_id', $product->id)
            ->where('variant_id', $variant?->id)
            ->first();

        if ($item) {
            $item->delete();
            $wishlist->updateStats();
            return ['added' => false, 'message' => 'تمت إزالة المنتج من المفضلة'];
        }

        // تحديد السعر الحالي وحالة المخزون
        $price = $variant ? $variant->price : $product->price;
        $stock = $variant ? $variant->quantity : ($product->variants->first()?->quantity ?? 0);
        $stockStatus = $stock > 0 ? 'in_stock' : 'out_of_stock';

        $wishlist->items()->create([
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'price_when_added' => $price,
            'current_price' => $price,
            'stock_status' => $stockStatus,
            'is_available' => $stock > 0,
        ]);

        $wishlist->updateStats();

        return ['added' => true, 'message' => 'تمت إضافة المنتج إلى المفضلة'];
    }

    /**
     * إزالة عنصر من قائمة الرغبات
     */
    public function removeItem(WishlistItem $item): void
    {
        $wishlist = $item->wishlist;
        $item->delete();
        $wishlist->updateStats();
    }
    /**
 * إنشاء قائمة رغبات جديدة
 */

/**
 * فحص تغيرات الأسعار والتوفر وإرسال إشعارات داخلية
 */
public function checkPriceAndAvailabilityChanges(): void
{
    WishlistItem::with(['wishlist.customer.user', 'product', 'variant'])->chunk(100, function ($items) {
        foreach ($items as $item) {
            $currentPrice = $item->variant ? $item->variant->price : $item->product->price;
            $stock = $item->variant ? $item->variant->quantity : ($item->product->variants->first()?->quantity ?? 0);
            $stockStatus = $stock > 0 ? 'in_stock' : 'out_of_stock';

            $changes = [];

            // تغير السعر
            if ($item->notify_on_price_drop && $item->current_price !== null && $currentPrice < $item->current_price) {
                $diff = $item->current_price - $currentPrice;
                $percent = $item->current_price > 0 ? round(($diff / $item->current_price) * 100) : 0;
                // تجنب الإشعار المتكرر لنفس السعر
                if ($item->last_notified_price !== $currentPrice) {
                    $changes[] = [
                        'type' => 'price_drop',
                        'title' => 'انخفاض سعر المنتج!',
                        'body' => "انخفض سعر {$item->product->name} من {$item->current_price} إلى {$currentPrice} ريال (خصم {$percent}%)",
                    ];
                    $item->last_notified_price = $currentPrice;
                }
            }

            // عودة التوفر
            if ($item->notify_on_back_in_stock && $item->stock_status === 'out_of_stock' && $stockStatus === 'in_stock') {
                $changes[] = [
                    'type' => 'back_in_stock',
                    'title' => 'المنتج متوفر من جديد!',
                    'body' => "المنتج {$item->product->name} الذي كنت تنتظره أصبح متوفرًا الآن.",
                ];
            }

            // تحديث الحالة الحالية
            $item->update([
                'current_price' => $currentPrice,
                'stock_status' => $stockStatus,
                'is_available' => $stock > 0,
                'last_notified_price' => $item->last_notified_price ?? $currentPrice,
            ]);

            // إنشاء إشعارات
            $user = $item->wishlist->customer->user ?? null;
            if ($user && !empty($changes)) {
                foreach ($changes as $change) {
                    Notification::create([
                        'user_id' => $user->id,
                        'type' => $change['type'],
                        'title' => $change['title'],
                        'body' => $change['body'],
                        'action_url' => route('products.show', $item->product),
                        'data' => ['product_id' => $item->product_id, 'variant_id' => $item->variant_id],
                    ]);
                }
            }
        }
    });
}
public function createWishlist(Customer $customer, array $data): Wishlist
{
    $data['slug'] = Str::slug($data['name']);
    $data['customer_id'] = $customer->id;
    if (!empty($data['is_public'])) {
        $data['public_token'] = Str::random(40);
    }
    return $customer->wishlists()->create($data);
}

/**
 * تحديث قائمة رغبات
 */
public function updateWishlist(Wishlist $wishlist, array $data): Wishlist
{
    if (isset($data['name'])) {
        $data['slug'] = Str::slug($data['name']);
    }
    $wishlist->update($data);
    return $wishlist;
}

/**
 * حذف قائمة رغبات (مع منع حذف الافتراضية)
 */
public function deleteWishlist(Wishlist $wishlist): bool
{
    if ($wishlist->is_default) {
        return false;
    }
    $wishlist->delete();
    return true;
}

/**
 * الحصول على جميع قوائم العميل
 */
public function getAllWishlists(Customer $customer)
{
    return $customer->wishlists()->withCount('items')->orderBy('is_default', 'desc')->get();
}

    /**
     * نقل عنصر إلى السلة (يُستخدم لاحقاً مع CartService)
     */
    public function moveToCart(WishlistItem $item): void
    {
        // سيتم استدعاء CartService هنا في المراحل القادمة
        $this->removeItem($item);
    }

    /**
     * تحديث أسعار ومخزون جميع عناصر المفضلة (يُستخدم في Cron)
     */
    public function refreshPrices(): void
    {
        WishlistItem::with('product', 'variant')->chunk(100, function ($items) {
            foreach ($items as $item) {
                $price = $item->variant ? $item->variant->price : $item->product->price;
                $stock = $item->variant ? $item->variant->quantity : ($item->product->variants->first()?->quantity ?? 0);
                $stockStatus = $stock > 0 ? 'in_stock' : 'out_of_stock';

                $item->update([
                    'current_price' => $price,
                    'stock_status' => $stockStatus,
                    'is_available' => $stock > 0,
                ]);
            }
        });
    }
}