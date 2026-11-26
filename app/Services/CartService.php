<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class CartService
{
    public function __construct(
        protected PromotionEngine $promotionEngine,
        protected SettingsService $settingsService
    ) {}

    /**
     * الحصول على سلة المستخدم الحالي.
     */
    public function getCart(): Cart
    {
        // العملة الافتراضية من الإعدادات
        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');

        if (Auth::check()) {
            $cart = Cart::firstOrCreate(
                ['user_id' => Auth::id()],
                ['currency' => $defaultCurrency]
            );
        } else {
            // التحقق من السماح بالدفع كزائر
            $guestCheckout = $this->settingsService->get('store', 'guest_checkout', true);
            if (!$guestCheckout) {
                throw new \Exception('يجب تسجيل الدخول لإتمام عملية الشراء');
            }

            $sessionId = Session::getId();
            session(['cart_session_id' => $sessionId]);

            // حذف السلات القديمة للزوار حسب الإعداد
            $this->cleanupExpiredGuestCarts($sessionId);

            $cart = Cart::firstOrCreate(
                ['session_id' => $sessionId],
                ['currency' => $defaultCurrency]
            );
        }

        return $cart;
    }

    /**
     * حذف سلات الزوار المنتهية.
     */
    protected function cleanupExpiredGuestCarts(string $currentSessionId): void
    {
        $expiryHours = $this->settingsService->get('store', 'cart_expiry_hours', 24);

        Cart::whereNull('user_id')
            ->where('session_id', '!=', $currentSessionId)
            ->where('updated_at', '<', now()->subHours($expiryHours))
            ->delete();
    }

    /**
     * إضافة منتج للسلة مع ضمان وجود variant_id.
     */
    public function addItem(Product $product, ?ProductVariant $variant, int $quantity = 1): Cart
    {
        $cart = $this->getCart();

        // إذا لم يمرر variant، نجلب أول متغير نشط للمنتج
        if (!$variant && $product->has_variants) {
            $variant = $product->variants()->where('is_active', true)->first();
        }

        DB::transaction(function () use ($cart, $product, $variant, $quantity) {
            $price = $variant ? $variant->price : $product->price;
            $availableQuantity = $variant ? $variant->quantity : ($product->variants->first()?->quantity ?? 0);

            if ($quantity > $availableQuantity) {
                throw new \Exception("الكمية المطلوبة غير متوفرة. المتاح: {$availableQuantity}");
            }

            // التحقق من الحد الأقصى للكمية للمنتج
            $maxOrderQuantity = $product->max_order_quantity ?? null;
            $variantId = $variant?->id;

            // ✅ البحث عن أي سجل (حتى المحذوف soft delete)
            $existingItem = $cart->items()
                ->withTrashed()
                ->where('product_id', $product->id)
                ->where('variant_id', $variantId)
                ->first();

            if ($existingItem) {
                // ✅ إذا كان محذوفاً → أعد إحياءه وحدّث بياناته بالكامل
                if ($existingItem->trashed()) {
                    $existingItem->restore();
                    $existingItem->update([
                        'saved_for_later' => false,
                        'is_available' => true,
                        'availability_message' => null,
                        'quantity' => $quantity,
                        'unit_price' => $price,
                        'compare_at_price' => $product->compare_at_price,
                        'total_price' => $price * $quantity,
                        'tax_rate' => $product->tax_rate ?? 0,
                        'tax_amount' => ($price * $quantity * ($product->tax_rate ?? 0)) / 100,
                        'product_name' => $product->name,
                        'product_image' => $variant?->image_url ?? $product->primary_image_url,
                        'variant_details' => $variant ? $variant->optionValues->pluck('value', 'option.name') : null,
                        'sku' => $variant?->sku ?? $product->sku,
                        'branch_id' => $product->branch_id,
                    ]);
                } else {
                    // ✅ موجود ونشط → زد الكمية
                    $newQuantity = $existingItem->quantity + $quantity;

                    if ($maxOrderQuantity && $newQuantity > $maxOrderQuantity) {
                        throw new \Exception("الحد الأقصى لكمية هذا المنتج هو {$maxOrderQuantity}");
                    }

                    $existingItem->updateQuantity($newQuantity);
                }
            } else {
                // ✅ سجل جديد تماماً
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'variant_id' => $variantId,
                    'branch_id' => $product->branch_id,
               'product_name' => $variant
    ? $product->name . ' - ' . $variant->optionValues
        ->map(fn ($optionValue) => $optionValue->value)
        ->implode(' - ')
    : $product->name,
                    'product_image' => $variant?->image_url ?? $product->primary_image_url,
                    'variant_details' => $variant ? $variant->optionValues->pluck('value', 'option.name') : null,
                    'sku' => $variant?->sku ?? $product->sku,
                    'unit_price' => $price,
                    'compare_at_price' => $product->compare_at_price,
                    'total_price' => $price * $quantity,
                    'quantity' => $quantity,
                    'tax_rate' => $product->tax_rate ?? 0,
                    'tax_amount' => ($price * $quantity * ($product->tax_rate ?? 0)) / 100,
                ]);
            }

            $cart->updateTotals();

            // التحقق من الحد الأقصى للطلب
            $this->validateMaxOrderAmount($cart);
        });

        return $cart->fresh(['items']);
    }

    /**
     * التحقق من الحد الأقصى لقيمة الطلب.
     */
    protected function validateMaxOrderAmount(Cart $cart): void
    {
        $maxOrderAmount = $this->settingsService->get('store', 'max_order_amount', null);

        if ($maxOrderAmount && $cart->subtotal > $maxOrderAmount) {
            throw new \Exception("الحد الأقصى لقيمة الطلب هو {$maxOrderAmount} ريال");
        }
    }

    /**
     * التحقق من الحد الأدنى للطلب.
     */
    public function validateMinOrderAmount(Cart $cart): void
    {
        $minOrderAmount = $this->settingsService->get('store', 'min_order_amount', 0);

        if ($cart->subtotal < $minOrderAmount) {
            throw new \Exception("الحد الأدنى لقيمة الطلب هو {$minOrderAmount} ريال");
        }
    }

    /**
     * التحقق من صحة عناصر السلة وتحديث الأسعار والكميات.
     */
    public function validateCart(Cart $cart): array
    {
        $messages = [];

        foreach ($cart->items as $item) {
            $product = $item->product;
            $variant = $item->variant;

            if (!$product || $product->status !== 'active') {
                $item->delete();
                $messages[] = "تمت إزالة {$item->product_name} لأنه لم يعد متاحًا.";
                continue;
            }

            $currentPrice = $variant ? $variant->price : $product->price;
            $currentStock = $variant
                ? $variant->quantity
                : ($product->variants->first()?->quantity ?? 0);

            if ($item->unit_price != $currentPrice) {
                $item->update([
                    'unit_price' => $currentPrice,
                    'compare_at_price' => $product->compare_at_price,
                ]);
                $messages[] = "تم تحديث سعر {$item->product_name} إلى {$currentPrice} ريال.";
            }

            if ($currentStock <= 0) {
                $item->delete();
                $messages[] = "تمت إزالة {$item->product_name} لأنه غير متوفر حاليًا.";
                continue;
            }

            if ($item->quantity > $currentStock) {
                $item->updateQuantity($currentStock);
                $messages[] = "تم تخفيض كمية {$item->product_name} إلى {$currentStock} (الحد الأقصى المتاح).";
            }

            $item->update([
                'is_available' => $currentStock > 0,
                'availability_message' => $currentStock > 0 ? 'متوفر' : 'غير متوفر',
            ]);
        }

        $cart->updateTotals();

        return $messages;
    }

    /**
     * تطبيق كوبون على السلة.
     */
  /**
 * ✅ تطبيق كوبون على السلة (مع رسائل خطأ محسّنة)
 */


    /**
     * إزالة الكوبون من السلة.
     */
   /**
 * ✅ إزالة الكوبون
 */
public function removeCoupon(): Cart
{
    $cart = $this->getCart();

    $cart->update([
        'applied_coupon_code' => null,
    ]);

    // ✅ إعادة الحساب بدون كوبون
    $cart = $this->recalculateWithPromotions();

    // ✅ مسح خصومات الكوبون من session
    $this->clearBranchDiscounts();
    $this->recalculateWithPromotions(); // ← إعادة الحساب مرة أخرى لضبط الخصومات

    return $cart;
}

    /**
     * إعادة حساب السلة مع العروض التلقائية.
     */
   // app/Services/CartService.php

/**
 * ✅ إعادة حساب السلة مع العروض (Hybrid + Branch Scoping)
 *
 * - يحسب الخصومات مع تقييد كل عرض بفرعه
 * - يحفظ توزيع الخصم على الفروع في session
 */
/**
 * ✅ إعادة حساب السلة مع العروض (Hybrid + Branch Scoping)
 *
 * @param bool $throwOnCouponFailure هل نرمي استثناء عند فشل الكوبون؟ (يُستخدم عند التطبيق اليدوي)
 */
public function recalculateWithPromotions(bool $throwOnCouponFailure = false): Cart
{
    $cart = $this->getCart();

    // ✅ تحميل العلاقات اللازمة
    $cart->load(['items.product', 'items.variant', 'items.branch', 'shippingEstimates']);

    if ($cart->items->isEmpty()) {
        $this->clearBranchDiscounts();
        $cart->update(['discount_total' => 0, 'applied_coupon_code' => null]);
        $cart->updateTotals();
        return $cart->fresh(['items']);
    }

    $customer   = auth()->user()?->customer;
    $couponCode = $cart->applied_coupon_code;

    // ═══════════════════════════════════════════════════════════
    // ✅ 1) حساب العروض عبر PromotionEngine
    // ═══════════════════════════════════════════════════════════
    try {
        $result = $this->promotionEngine->calculate($cart, $couponCode, $customer);
    } catch (\App\Exceptions\PromotionException $e) {
        // ✅ إذا كان الكوبون غير صالح
        if ($couponCode) {
            \Log::info("⚠️ [CartService] فشل تطبيق الكوبون", [
                'coupon' => $couponCode,
                'reason' => $e->getMessage(),
            ]);

            $cart->update(['applied_coupon_code' => null]);
            $this->clearBranchDiscounts();

            // ✅ التعديل الجوهري: إذا كان الطلب من دالة applyCoupon نرمي الخطأ للمستخدم
            if ($throwOnCouponFailure) {
                throw $e; 
            }

            // ⏭️ إعادة الحساب بدون كوبون (للحالات التلقائية كتحديث الكمية)
            $result = $this->promotionEngine->calculate($cart, null, $customer);
        } else {
            throw $e;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ 2) توزيع الخصومات حسب الفرع
    // ═══════════════════════════════════════════════════════════
    $branchDiscounts = $this->distributeDiscountsByBranch(
        $result['auto_promotions'] ?? [],
        $result['coupon'] ?? null,
        $cart
    );

    // ═══════════════════════════════════════════════════════════
    // ✅ 3) حفظ التوزيع في Session
    // ═══════════════════════════════════════════════════════════
    session()->put('cart_branch_discounts', $branchDiscounts);
    session()->put('cart_total_discount', $result['total_discount']);
    session()->put('cart_applied_promotions', [
        'auto'   => collect($result['auto_promotions'] ?? [])->map(fn($p) => [
            'id'        => $p['promotion']->id,
            'name'      => $p['promotion']->name,
            'discount'  => $p['discount'],
            'branch_id' => $p['branch_id'] ?? null,
        ])->toArray(),
        'coupon' => $result['coupon'] ? [
            'id'        => $result['coupon']['promotion']->id,
            'name'      => $result['coupon']['promotion']->name,
            'code'      => $result['coupon']['promotion']->code,
            'discount'  => $result['coupon']['discount'],
            'branch_id' => $result['coupon']['branch_id'] ?? null,
        ] : null,
    ]);

    // ═══════════════════════════════════════════════════════════
    // ✅ 4) تحديث السلة
    // ═══════════════════════════════════════════════════════════
    $cart->update([
        'discount_total' => $result['total_discount'],
    ]);

    $cart->updateTotals();

    return $cart->fresh(['items']);
}

/**
 * ✅ تطبيق كوبون على السلة (مع رسائل خطأ دقيقة)
 */
public function applyCoupon(string $couponCode): Cart
{
    $cart = $this->getCart();
    $cart->load(['items.product', 'items.variant', 'items.branch', 'shippingEstimates']);

    if ($cart->items->isEmpty()) {
        throw new \Exception('السلة فارغة — أضف منتجات أولاً');
    }

    // ✅ حذف الكوبون السابق مؤقتاً
    $previousCode = $cart->applied_coupon_code;
    $cart->update(['applied_coupon_code' => null]);

    try {
        // ✅ تعيين الكوبون الجديد
        $cart->update(['applied_coupon_code' => strtoupper(trim($couponCode))]);

        // ✅ التعديل الجوهري: نمرر true لكي يتم رمي سبب الفشل الحقيقي
        $cart = $this->recalculateWithPromotions(true);

        // ✅ تحقق من أن الكوبون طُبِّق فعلاً (طبقة أمان إضافية)
        $applied = $this->getAppliedPromotions();
        if (empty($applied['coupon'])) {
            $cart->update(['applied_coupon_code' => $previousCode]);
            $this->recalculateWithPromotions(false);
            throw new \Exception('الكوبون صالح لكن لا ينطبق على منتجاتك الحالية');
        }

        return $cart;

    } catch (\App\Exceptions\PromotionException $e) {
        // ✅ استرجاع الكوبون السابق عند الفشل
        $cart->update(['applied_coupon_code' => $previousCode]);
        $this->recalculateWithPromotions(false);

        // ✅ إعادة رمي الاستثناء برسالته الأصلية (مثل: "الحد الأدنى للطلب 5000 ر.س")
        throw $e;

    } catch (\Throwable $e) {
        $cart->update(['applied_coupon_code' => $previousCode]);
        $this->recalculateWithPromotions(false);
        throw $e;
    }
}

/**
 * ✅ توزيع الخصومات حسب الفرع
 *
 * @return array<int|string, float>  [branch_id => discount_amount]
 */
protected function distributeDiscountsByBranch(
    array $autoPromotions,
    ?array $coupon,
    Cart $cart
): array {
    $branchDiscounts = [];

    // ═══════════════════════════════════════════════════════════
    // 1) العروض التلقائية
    // ═══════════════════════════════════════════════════════════
    foreach ($autoPromotions as $applied) {
        $branchId = $applied['branch_id'] ?? 'platform';
        $branchDiscounts[$branchId] = ($branchDiscounts[$branchId] ?? 0) + $applied['discount'];
    }

    // ═══════════════════════════════════════════════════════════
    // 2) الكوبون
    // ═══════════════════════════════════════════════════════════
    if ($coupon && !empty($coupon['discount'])) {
        $branchId = $coupon['branch_id'] ?? 'platform';
        $branchDiscounts[$branchId] = ($branchDiscounts[$branchId] ?? 0) + $coupon['discount'];
    }

    // ═══════════════════════════════════════════════════════════
    // 3) التوزيع على "المنصة" (عروض بدون branch_id)
    //    نوزعها على الفروع بنسبة مجموع كل فرع
    // ═══════════════════════════════════════════════════════════
    if (isset($branchDiscounts['platform'])) {
        $platformDiscount = $branchDiscounts['platform'];
        unset($branchDiscounts['platform']);

        if ($cart->subtotal > 0) {
            $branchGroups = $cart->items->groupBy('branch_id');

            foreach ($branchGroups as $branchId => $items) {
                $branchSubtotal = $items->sum('total_price');
                $ratio = $branchSubtotal / $cart->subtotal;
                $branchShare = round($platformDiscount * $ratio, 2);

                $branchDiscounts[$branchId] = ($branchDiscounts[$branchId] ?? 0) + $branchShare;
            }
        }
    }

    // ✅ التقريب النهائي
    return array_map(fn($v) => round($v, 2), $branchDiscounts);
}

/**
 * ✅ الحصول على خصومات الفروع (للاستخدام في OrderService)
 */
public function getBranchDiscounts(): array
{
    return session('cart_branch_discounts', []);
}

/**
 * ✅ مسح خصومات الفروع
 */
public function clearBranchDiscounts(): void
{
    session()->forget([
        'cart_branch_discounts',
        'cart_total_discount',
        'cart_applied_promotions',
    ]);
}

/**
 * ✅ الحصول على العروض المطبقة (للعرض في الـ UI)
 */
public function getAppliedPromotions(): array
{
    return session('cart_applied_promotions', ['auto' => [], 'coupon' => null]);
}

    /**
     * تحديث كمية عنصر.
     */
    public function updateQuantity(CartItem $cartItem, int $quantity): Cart
    {
        $cart = $cartItem->cart;

        if ($quantity <= 0) {
            $this->removeItem($cartItem);
            return $cart;
        }

        // التحقق من الحد الأقصى للكمية
        $maxOrderQuantity = $cartItem->product->max_order_quantity ?? null;
        if ($maxOrderQuantity && $quantity > $maxOrderQuantity) {
            throw new \Exception("الحد الأقصى لكمية هذا المنتج هو {$maxOrderQuantity}");
        }

        $cartItem->updateQuantity($quantity);
        $cart->updateTotals();

        // التحقق من الحد الأقصى للطلب
        $this->validateMaxOrderAmount($cart);

        return $cart;
    }

    /**
     * إزالة عنصر.
     */
    public function removeItem(CartItem $cartItem): Cart
    {
        $cart = $cartItem->cart;
        $cartItem->delete();
        $cart->updateTotals();

        return $cart;
    }

    /**
     * تفريغ السلة.
     */
    public function clearCart(Cart $cart): void
    {
        $cart->clear();
    }

    /**
     * دمج سلة الزائر مع سلة المستخدم.
     */
    public function mergeGuestCart(string $sessionId, int $userId): void
    {
        $guestCart = Cart::where('session_id', $sessionId)->first();
        $defaultCurrency = $this->settingsService->get('general', 'default_currency', 'SAR');
        $userCart = Cart::firstOrCreate(
            ['user_id' => $userId],
            ['currency' => $defaultCurrency]
        );

        if (!$guestCart || $guestCart->id === $userCart->id) {
            return;
        }

        DB::transaction(function () use ($guestCart, $userCart) {
            foreach ($guestCart->items as $guestItem) {
                // ✅ ابحث عن أي سجل (حتى المحذوف soft)
                $existingItem = $userCart->items()
                    ->withTrashed()
                    ->where('product_id', $guestItem->product_id)
                    ->where('variant_id', $guestItem->variant_id)
                    ->first();

                if ($existingItem) {
                    // ✅ إذا كان محذوفاً → أعد إحياءه
                    if ($existingItem->trashed()) {
                        $existingItem->restore();
                        $existingItem->update([
                            'saved_for_later' => false,
                            'is_available' => true,
                            'quantity' => $guestItem->quantity,
                            'total_price' => $existingItem->unit_price * $guestItem->quantity,
                            'tax_amount' => ($existingItem->unit_price * $guestItem->quantity * $existingItem->tax_rate) / 100,
                        ]);
                    } else {
                        $newQuantity = $existingItem->quantity + $guestItem->quantity;
                        $maxQuantity = $existingItem->product->max_order_quantity ?? 99;
                        if ($newQuantity > $maxQuantity) {
                            $newQuantity = $maxQuantity;
                        }
                        $existingItem->updateQuantity($newQuantity);
                    }
                } else {
                    $guestItem->cart_id = $userCart->id;
                    $guestItem->save();
                }
            }

            $guestCart->delete();
            $userCart->updateTotals();

            // التحقق من الحد الأقصى للطلب بعد الدمج
            $this->validateMaxOrderAmount($userCart);
        });
    }
    // ═══════════════════════════════════════════════════════════
// 🗑️ حذف منتجات فرع معيّن من السلة
// ═══════════════════════════════════════════════════════════

/**
 * حذف كل منتجات فرع معيّن من السلة.
 */
public function removeBranchItems(Cart $cart, int $branchId): Cart
{
    DB::transaction(function () use ($cart, $branchId) {
        $cart->items()
            ->where('branch_id', $branchId)
            ->delete();

        $cart->updateTotals();
    });

    // ✅ إعادة حساب العروض لأن السلة تغيّرت
    try {
        $this->recalculateWithPromotions();
    } catch (\Exception $e) {
        \Log::warning('فشل إعادة حساب العروض بعد حذف منتجات الفرع', [
            'branch_id' => $branchId,
            'error'     => $e->getMessage(),
        ]);
    }

    return $cart->fresh(['items']);
}

// ═══════════════════════════════════════════════════════════
// 💾 حفظ للاحقاً / نقل إلى السلة
// ═══════════════════════════════════════════════════════════

/**
 * حفظ عنصر في "المحفوظات للاحقاً".
 */
public function saveForLater(CartItem $cartItem): CartItem
{
    $cartItem->update([
        'saved_for_later' => true,
        'is_available'    => true,
    ]);

    $cart = $cartItem->cart;
    $cart->updateTotals();

    try {
        $this->recalculateWithPromotions();
    } catch (\Exception $e) {
        \Log::warning('فشل إعادة حساب العروض بعد حفظ المنتج', [
            'item_id' => $cartItem->id,
            'error'   => $e->getMessage(),
        ]);
    }

    return $cartItem->fresh();
}

/**
 * نقل عنصر من "المحفوظات" إلى السلة النشطة.
 */
public function moveToCart(CartItem $cartItem): CartItem
{
    $cartItem->update([
        'saved_for_later'      => false,
        'is_available'         => true,
        'availability_message' => null,
    ]);

    $cart = $cartItem->cart;
    $cart->updateTotals();

    try {
        $this->recalculateWithPromotions();
    } catch (\Exception $e) {
        \Log::warning('فشل إعادة حساب العروض بعد نقل المنتج', [
            'item_id' => $cartItem->id,
            'error'   => $e->getMessage(),
        ]);
    }

    return $cartItem->fresh();
}

// ═══════════════════════════════════════════════════════════
// 💰 رصيد المحفظة / نقاط الولاء
// ═══════════════════════════════════════════════════════════

/**
 * تطبيق/إزالة رصيد المحفظة على السلة (يُحفظ في session).
 *
 * @param float $amount 0 = إزالة
 */
public function applyWalletAmount(Cart $cart, float $amount): void
{
    // ❌ إزالة الرصيد
    if ($amount <= 0) {
        session()->forget('cart_wallet_amount');
        return;
    }

    if (!auth()->check()) {
        throw new \Exception('يجب تسجيل الدخول لاستخدام رصيد المحفظة');
    }

    $wallet = auth()->user()->wallet;

    if (!$wallet) {
        throw new \Exception('لا توجد محفظة مرتبطة بحسابك');
    }

    $availableBalance = (float) $wallet->available_balance;

    if ($availableBalance <= 0) {
        throw new \Exception('رصيد المحفظة فارغ');
    }

    // ✅ الحد الأقصى = أقل من (الرصيد، إجمالي السلة)
    $maxApplicable = min($availableBalance, (float) $cart->grand_total);

    if ($amount > $maxApplicable) {
        throw new \Exception("أقصى مبلغ يمكن استخدامه هو {$maxApplicable} ر.س");
    }

    session()->put('cart_wallet_amount', round($amount, 2));
}

/**
 * الحصول على رصيد المحفظة المطبّق.
 */
public function getWalletAmount(): float
{
    return (float) session('cart_wallet_amount', 0);
}

/**
 * تطبيق/إزالة نقاط الولاء على السلة (يُحفظ في session).
 *
 * @param int $points 0 = إزالة
 */
public function applyLoyaltyPoints(Cart $cart, int $points): void
{
    // ❌ إزالة النقاط
    if ($points <= 0) {
        session()->forget('cart_loyalty_points');
        return;
    }

    if (!auth()->check() || !auth()->user()->customer) {
        throw new \Exception('يجب تسجيل الدخول كعميل لاستخدام نقاط الولاء');
    }

    $customer = auth()->user()->customer;
    $availablePoints = (int) $customer->loyalty_points;

    if ($availablePoints <= 0) {
        throw new \Exception('لا يوجد رصيد نقاط ولاء');
    }

    if ($points > $availablePoints) {
        throw new \Exception("الحد الأقصى للنقاط المتاحة هو {$availablePoints}");
    }

    // ⚙️ معدّل التحويل: 1 نقطة = 0.01 ريال (يمكن جلبه من الإعدادات)
    $pointValue = (float) $this->settingsService->get('store', 'loyalty_point_value', 0.01);
    $maxDiscount = (float) $cart->grand_total;

    $appliedDiscount = min($points * $pointValue, $maxDiscount);

    // ✅ إذا القيمة أكبر من السلة → قلّل النقاط
    if ($appliedDiscount < $points * $pointValue) {
        $points = (int) floor($maxDiscount / $pointValue);
    }

    session()->put('cart_loyalty_points', $points);
}

/**
 * الحصول على نقاط الولاء المطبقة.
 */
public function getLoyaltyPoints(): int
{
    return (int) session('cart_loyalty_points', 0);
}
}