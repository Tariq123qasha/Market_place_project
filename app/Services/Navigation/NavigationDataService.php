<?php

namespace App\Services\Navigation;

use App\Models\Cart;
use App\Models\Compare;
use App\Models\Conversation;
use App\Models\Order;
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
                'cart'      => 0,
                'wishlist'  => 0,
                'compare'   => 0,
                'unread'    => 0,
                'messages'  => 0,
                'shipments' => 0,
            ];
        }

        return Cache::remember(
            "nav.counts.v4.{$user->id}",   // ← v4 (مفتاح جديد)
            5,
            fn () => $this->computeCounts($user)
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       🧮 حساب العدادات — Laravel Notifications للـ unread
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
        // ❤️ المفضلة — customer_id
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
        // 🔄 المقارنة — customer_id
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
        // 🔔 الإشعارات — ✅ Laravel Notifications (notifiable_*)
        // ═══════════════════════════════════════════════════════════
        // لا نحتاج import أي Notification model
        // $user->unreadNotifications() علاقة جاهزة من Notifiable trait
        $unread = 0;
        try {
            $unread = (int) $user->unreadNotifications()->count();
        } catch (\Throwable $e) {
            Log::warning('[Nav] Notifications failed', ['error' => $e->getMessage()]);
        }

        // ═══════════════════════════════════════════════════════════
        // 💬 الرسائل — Conversation (العدادات مخزّنة مسبقاً)
        // ═══════════════════════════════════════════════════════════
        // الموديل يحتوي على: unread_count_customer / unread_count_branch
        $messages = 0;
        if ($customer) {
            try {
                $messages = (int) Conversation::where('customer_id', $customer->id)
                    ->sum('unread_count_customer');
            } catch (\Throwable $e) {
                Log::warning('[Nav] Messages failed', ['error' => $e->getMessage()]);
            }
        }
        // للفرع: بديل
        elseif ($user->branch) {
            try {
                $messages = (int) Conversation::where('branch_id', $user->branch->id)
                    ->sum('unread_count_branch');
            } catch (\Throwable $e) {
                Log::warning('[Nav] Messages (branch) failed', ['error' => $e->getMessage()]);
            }
        }

        // ═══════════════════════════════════════════════════════════
        // 🚚 الشحنات — customer_id (Order)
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

        // ═══ تسجيل للتشخيص ═══
        Log::info('[Nav] Counts computed', [
            'user_id'   => $user->id,
            'cart'      => $cartCount,
            'wishlist'  => $wishlistCount,
            'compare'   => $compareCount,
            'unread'    => $unread,
            'messages'  => $messages,
            'shipments' => $shipments,
        ]);

        return [
            'cart'      => $cartCount,
            'wishlist'  => $wishlistCount,
            'compare'   => $compareCount,
            'unread'    => $unread,
            'messages'  => $messages,
            'shipments' => $shipments,
        ];
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔄 إبطال الكاش — يحذف كل الإصدارات القديمة
       ═══════════════════════════════════════════════════════════════════ */
    public static function bustCache(?int $userId = null): void
    {
        $userId ??= auth()->id();
        if (!$userId) return;

        // ✅ احذف كل الإصدارات (v2, v3, v4)
        Cache::forget("nav.counts.v4.{$userId}");
        Cache::forget("nav.counts.v3.{$userId}");
        Cache::forget("nav.counts.v2.{$userId}");
    }
}