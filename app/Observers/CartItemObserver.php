<?php

namespace App\Observers;

use App\Models\CartItem;
use Illuminate\Support\Facades\Cache;

class CartItemObserver
{
    /**
     * عند إنشاء أو تحديث أي CartItem → تحديث إجماليات السلة + إبطال الكاش
     */
    public function saved(CartItem $item): void
    {
        $this->refreshCartTotals($item);
    }

    public function deleted(CartItem $item): void
    {
        $this->refreshCartTotals($item);
    }

    public function restored(CartItem $item): void
    {
        $this->refreshCartTotals($item);
    }

    public function forceDeleted(CartItem $item): void
    {
        $this->refreshCartTotals($item);
    }

    /**
     * تحديث إجماليات السلة بأمان (بدون حلقة لانهائية)
     */
    protected function refreshCartTotals(CartItem $item): void
    {
        // ✅ نستخدم cart_id مباشرة (حتى لو تم حذف العلاقة مؤقتاً)
        $cartId = $item->cart_id;

        if (! $cartId) {
            return;
        }

        $cart = $item->cart;

        if (! $cart) {
            return;
        }

        // 1️⃣ تحديث إجماليات السلة
        $cart->updateTotals();

        // 2️⃣ إبطال كاش العدّادات (navbar + mobile-nav)
        $this->invalidateNavCounts($cart);

        // 3️⃣ إبطال كاش قائمة المستخدم (تحتوي badge السلة)
        if ($cart->user_id) {
            Cache::forget("nav.menu.v3.{$cart->user_id}");
        }
    }

    /**
     * إبطال كاش العدّادات للمستخدم أو الجلسة
     */
    protected function invalidateNavCounts($cart): void
    {
        try {
            if ($cart->user_id) {
                Cache::forget("nav.counts.u{$cart->user_id}");
            }

            if ($cart->session_id) {
                Cache::forget("nav.counts.g{$cart->session_id}");
            }
        } catch (\Throwable $e) {
            // لا نُفشل العملية الأساسية بسبب الكاش
            \Log::warning('CartItemObserver: failed to invalidate nav counts', [
                'error' => $e->getMessage(),
                'cart_id' => $cart->id ?? null,
            ]);
        }
    }
}