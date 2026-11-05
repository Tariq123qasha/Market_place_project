<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Branch;
use App\Services\SettingsService;

class CartValidationService
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    /**
     * التحقق الشامل من السلة قبل الدفع
     * @return array قائمة رسائل التحذير
     */
    public function validate(Cart $cart): array
    {
        $messages = [];

        $cart->load(['items.product', 'items.variant', 'items.branch.store']);

        // 1) التحقق من كل عنصر
        foreach ($cart->items()->where('saved_for_later', false)->get() as $item) {
            $this->validateItem($item, $messages);
        }

        // 2) التحقق من حالة الفروع
        $this->validateBranches($cart, $messages);

        // 3) التحقق من الحدود المالية
        $this->validateOrderAmounts($cart, $messages);

        // 4) تحديث الإجماليات بعد أي تغييرات
        $cart->updateTotals();

        return $messages;
    }

    /**
     * التحقق من صحة عنصر واحد
     */
    protected function validateItem(CartItem $item, array &$messages): void
    {
        $product = $item->product;
        $variant = $item->variant;

        // (1) المنتج محذوف أو غير نشط
        if (!$product || $product->deleted_at || $product->status !== 'active') {
            $item->forceDelete();
            $messages[] = "تمت إزالة {$item->product_name} لأنه لم يعد متاحاً.";
            return;
        }

        // (2) الفرع غير نشط
        if ($product->branch && $product->branch->status !== 'active') {
            $item->markUnavailable('الفرع لم يعد متاحاً');
            $branchName = optional($product->branch->store)->name ?? 'الفرع';
            $messages[] = "⚠️ منتجات من {$branchName} غير متاحة حالياً.";
            return;
        }

        // (3) تغيّر السعر
        $currentPrice = (float) ($variant?->price ?? $product->price);

        if ((float) $item->unit_price !== $currentPrice) {
            $oldPrice = (float) $item->unit_price;
            $changePercent = $oldPrice > 0
                ? abs(($currentPrice - $oldPrice) / $oldPrice) * 100
                : 0;

            $item->updatePrice($currentPrice);

            if ($changePercent >= 20) {
                $messages[] = "⚠️ تغيّر سعر {$item->product_name} بشكل كبير: من {$oldPrice} إلى {$currentPrice} ريال. يرجى المراجعة.";
            } else {
                $messages[] = "تم تحديث سعر {$item->product_name} إلى {$currentPrice} ريال.";
            }
        }

        // (4) التحقق من المخزون
        $currentStock = $this->getAvailableStock($item);

        if ($currentStock <= 0) {
            // Backorder مدعوم؟
            if (!$this->canBackorder($product, $variant)) {
                $item->markUnavailable('غير متوفر حالياً');
                $messages[] = "⚠️ {$item->product_name} غير متوفر حالياً.";
                return;
            }

            $item->update(['fulfillment_type' => 'backorder']);
        } else {
            $item->update(['fulfillment_type' => 'in_stock']);
        }

        // (5) تعديل الكمية إذا تجاوزت المخزون
        if ($item->quantity > $currentStock && !$item->isBackorder()) {
            $item->updateQuantity($currentStock);
            $messages[] = "تم تخفيض كمية {$item->product_name} إلى {$currentStock} (الحد المتاح).";
        }

        // (6) تحديث حالة التوفر
        $item->update([
            'is_available' => $currentStock > 0 || $item->isBackorder(),
            'availability_message' => $this->buildAvailabilityMessage($currentStock, $item),
        ]);
    }

    /**
     * جلب المخزون المتاح فعلياً
     */
    protected function getAvailableStock(CartItem $item): int
    {
        if ($item->variant) {
            return (int) ($item->variant->quantity - $item->variant->reserved_quantity);
        }

        if ($item->product && !$item->product->has_variants) {
            $inventory = $item->product->inventory()->first();
            if ($inventory) {
                return (int) ($inventory->quantity - $inventory->reserved_quantity);
            }
            return (int) ($item->product->stock_quantity ?? 0);
        }

        return 0;
    }

    /**
     * هل يمكن البيع بـ Backorder؟
     */
    protected function canBackorder($product, $variant): bool
    {
        return (bool) ($variant?->allow_backorder ?? $product->allow_backorder ?? false);
    }

    /**
     * بناء رسالة التوفر
     */
    protected function buildAvailabilityMessage(int $stock, CartItem $item): ?string
    {
        if ($stock <= 0 && $item->isBackorder()) {
            $date = $item->expected_availability_date
                ? $item->expected_availability_date->diffForHumans()
                : 'قريباً';
            return "متوفر عند الطلب — {$date}";
        }

        if ($stock > 0 && $stock <= 3) {
            return "متبقي {$stock} فقط";
        }

        return null;
    }

    /**
     * التحقق من حالة جميع الفروع
     */
    protected function validateBranches(Cart $cart, array &$messages): void
    {
        $suspendedBranchIds = $cart->items()
            ->where('saved_for_later', false)
            ->whereHas('branch', fn($q) => $q->whereNotIn('status', ['active']))
            ->pluck('branch_id')
            ->unique();

        if ($suspendedBranchIds->isEmpty()) {
            return;
        }

        $branchNames = Branch::whereIn('id', $suspendedBranchIds)
            ->with('store')
            ->get()
            ->pluck('store.name')
            ->filter()
            ->implode(', ');

        if ($branchNames) {
            $messages[] = "⚠️ بعض المنتجات من فروع غير متاحين: {$branchNames}";
        }
    }

    /**
     * التحقق من الحد الأدنى/الأقصى للطلب
     */
    protected function validateOrderAmounts(Cart $cart, array &$messages): void
    {
        $min = (float) $this->settingsService->get('store', 'min_order_amount', 0);
        $max = (float) $this->settingsService->get('store', 'max_order_amount', 0);

        // الحد الأدنى
        if ($min > 0 && $cart->subtotal < $min) {
            $remaining = number_format($min - $cart->subtotal, 2);
            $messages[] = "الحد الأدنى للطلب هو {$min} ريال. أضف {$remaining} ريال.";
        }

        // الحد الأقصى
        if ($max > 0 && $cart->subtotal > $max) {
            $messages[] = "الحد الأقصى للطلب هو {$max} ريال. الرجاء تقليل الكميات.";
        }
    }

    /**
     * هل السلة جاهزة للدفع؟
     */
    public function canCheckout(Cart $cart): bool
    {
        if ($cart->isEmptyForCheckout()) {
            return false;
        }

        // لا يجب أن يكون هناك عناصر غير متوفرة
        return !$cart->hasUnavailableItems();
    }
}