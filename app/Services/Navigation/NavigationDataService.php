<?php

namespace App\Services\Navigation;

use App\Models\Cart;
use App\Models\Compare;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;         // ✅ جديد
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NavigationDataService
{
    /* ═══════════════════════════════════════════════════════════════════
       🎯 العدادات — Cache قصير (5s)
       ═══════════════════════════════════════════════════════════════════ */
    public function getCounts(?User $user = null): array
    {
        $user ??= auth()->user();

        if (!$user) {
            return [
                'cart'         => 0,
                'wishlist'     => 0,
                'compare'      => 0,
                'unread'       => 0,
                'messages'     => 0,
                'shipments'    => 0,
                'missing_cost' => 0,   // ✅ جديد
            ];
        }

        return Cache::remember(
            "nav.counts.v5.{$user->id}",   // ← v5 (مفتاح جديد — يُجبر إعادة الحساب)
            5,
            fn () => $this->computeCounts($user)
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       🧮 حساب العدادات
       ═══════════════════════════════════════════════════════════════════ */
    protected function computeCounts(User $user): array
    {
        $customer = $user->customer;

        // ═══════════════════════════════════════════════════════════
        // 🛒 السلة — user_id
        // ═══════════════════════════════════════════════════════════
        $cartCount = 0;
        try {
            $cartCount = (int) Cart::where('user_id', $user->id)
                ->withCount(['items' => fn ($q) => $q->where('saved_for_later', false)])
                ->first()?->items_count;
        } catch (\Throwable $e) {
            Log::warning('[Nav] Cart failed', ['error' => $e->getMessage()]);
        }

        // ═══════════════════════════════════════════════════════════
        // ❤️ المفضلة
        // ═══════════════════════════════════════════════════════════
        $wishlistCount = 0;
        if ($customer) {
            try {
                $wishlistCount = (int) Wishlist::where('customer_id', $customer->id)
                    ->withCount('items')
                    ->get()
                    ->sum('items_count');
            } catch (\Throwable $e) {
                Log::warning('[Nav] Wishlist failed', ['error' => $e->getMessage()]);
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 🔄 المقارنة
        // ═══════════════════════════════════════════════════════════
        $compareCount = 0;
        if ($customer) {
            try {
                $compareCount = (int) Compare::where('customer_id', $customer->id)
                    ->withCount('items')
                    ->first()?->items_count;
            } catch (\Throwable $e) {
                Log::warning('[Nav] Compare failed', ['error' => $e->getMessage()]);
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 🔔 الإشعارات — Laravel Notifications
        // ═══════════════════════════════════════════════════════════
        $unread = 0;
        try {
            $unread = (int) $user->unreadNotifications()->count();
        } catch (\Throwable $e) {
            Log::warning('[Nav] Notifications failed', ['error' => $e->getMessage()]);
        }

        // ═══════════════════════════════════════════════════════════
        // 💬 الرسائل
        // ═══════════════════════════════════════════════════════════
        $messages = 0;
        if ($customer) {
            try {
                $messages = (int) Conversation::where('customer_id', $customer->id)
                    ->sum('unread_count_customer');
            } catch (\Throwable $e) {
                Log::warning('[Nav] Messages failed', ['error' => $e->getMessage()]);
            }
        } elseif ($user->branch) {
            try {
                $messages = (int) Conversation::where('branch_id', $user->branch->id)
                    ->sum('unread_count_branch');
            } catch (\Throwable $e) {
                Log::warning('[Nav] Messages (branch) failed', ['error' => $e->getMessage()]);
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 🚚 الشحنات
        // ═══════════════════════════════════════════════════════════
        $shipments = 0;
        if ($customer) {
            try {
                $shipments = (int) Order::where('customer_id', $customer->id)
                    ->whereIn('status', ['shipped', 'out_for_delivery', 'processing'])
                    ->count();
            } catch (\Throwable $e) {
                Log::warning('[Nav] Shipments failed', ['error' => $e->getMessage()]);
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 🏷️ منتجات بدون سعر تكلفة — للبائع فقط (تنبيه لإدارة الأسعار)
        // ═══════════════════════════════════════════════════════════
        $missingCost = 0;
        if ($user->isBranch() && $user->branch) {
            try {
                $missingCost = (int) Product::where('branch_id', $user->branch->id)
                    ->where(function ($q) {
                        // (أ) منتج بسيط بدون متغيرات → cost_price مفقود
                        $q->where(function ($sub) {
                            $sub->whereDoesntHave('variants')
                                ->where(function ($c) {
                                    $c->whereNull('cost_price')->orWhere('cost_price', 0);
                                });
                        })
                        // (ب) منتج بمتغيرات → متغير واحد على الأقل مفقود
                        ->orWhereHas('variants', function ($v) {
                            $v->where(function ($c) {
                                $c->whereNull('cost_price')->orWhere('cost_price', 0);
                            });
                        });
                    })
                    ->count();
            } catch (\Throwable $e) {
                Log::warning('[Nav] MissingCost failed', ['error' => $e->getMessage()]);
            }
        }

        // ═══ تسجيل للتشخيص ═══
        Log::info('[Nav] Counts computed', [
            'user_id'      => $user->id,
            'cart'         => $cartCount,
            'wishlist'     => $wishlistCount,
            'compare'      => $compareCount,
            'unread'       => $unread,
            'messages'     => $messages,
            'shipments'    => $shipments,
            'missing_cost' => $missingCost,
        ]);

        return [
            'cart'         => $cartCount,
            'wishlist'     => $wishlistCount,
            'compare'      => $compareCount,
            'unread'       => $unread,
            'messages'     => $messages,
            'shipments'    => $shipments,
            'missing_cost' => $missingCost,   // ✅ جديد
        ];
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔄 إبطال الكاش — يحذف كل الإصدارات القديمة
       ═══════════════════════════════════════════════════════════════════ */
    public static function bustCache(?int $userId = null): void
    {
        $userId ??= auth()->id();
        if (!$userId) return;

        Cache::forget("nav.counts.v5.{$userId}");   // ✅ جديد
        Cache::forget("nav.counts.v4.{$userId}");
        Cache::forget("nav.counts.v3.{$userId}");
        Cache::forget("nav.counts.v2.{$userId}");
    }
}