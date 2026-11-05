<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Services\SettingsService;
use Illuminate\Support\Collection;

class CartPricingService
{
    public function __construct(
        protected SettingsService $settingsService
    ) {}

    /**
     * حساب جميع الإجماليات من الصفر — المصدر الوحيد للحقيقة
     */
    public function calculateTotals(Cart $cart): array
    {
        $activeItems = $cart->items()
            ->where('saved_for_later', false)
            ->get();

        $available = $activeItems->where('is_available', true);

        $subtotal = (float) $available->sum('total_price');
        $taxTotal = (float) $available->sum('tax_amount');
        $shipping = (float) $cart->shippingEstimates()->sum('shipping_cost');
        $discount = (float) $cart->discount_total;
        $walletUsed = (float) $cart->wallet_amount_used;
        $loyaltyDiscount = (float) $cart->loyalty_discount;

        $grand = max(0,
            $subtotal
            + $taxTotal
            + $shipping
            - $discount
            - $walletUsed
            - $loyaltyDiscount
        );

        return [
            'total_items'      => $activeItems->count(),
            'total_quantity'   => (int) $activeItems->sum('quantity'),
            'subtotal'         => round($subtotal, 2),
            'tax_total'        => round($taxTotal, 2),
            'shipping_total'   => round($shipping, 2),
            'discount_total'   => round($discount, 2),
            'wallet_used'      => round($walletUsed, 2),
            'loyalty_discount' => round($loyaltyDiscount, 2),
            'grand_total'      => round($grand, 2),
        ];
    }

    /**
     * حساب توزيع الضريبة على الفروع
     */
    public function calculateTaxBreakdown(Cart $cart): Collection
    {
        return $cart->items()
            ->where('saved_for_later', false)
            ->with('branch.store')
            ->get()
            ->groupBy('branch_id')
            ->map(function ($items, $branchId) {
                return [
                    'branch_id'   => (int) $branchId,
                    'branch_name' => optional($items->first()->branch->store)->name ?? 'متجر',
                    'tax_amount'  => round((float) $items->sum('tax_amount'), 2),
                    'subtotal'    => round((float) $items->sum('total_price'), 2),
                ];
            })
            ->values();
    }

    /**
     * حساب القيمة المتاحة للخصم (قبل الضريبة)
     */
    public function getDiscountableAmount(Cart $cart): float
    {
        return (float) $cart->items()
            ->where('saved_for_later', false)
            ->where('is_available', true)
            ->sum('total_price');
    }

    /**
     * حساب رسوم الشحن المجاني المتبقية
     */
    public function calculateFreeShippingGap(Cart $cart): ?float
    {
        $threshold = (float) $this->settingsService->get('shipping', 'free_shipping_threshold', 0);

        if ($threshold <= 0) {
            return null;
        }

        $remaining = $threshold - (float) $cart->subtotal;

        return $remaining > 0 ? round($remaining, 2) : null;
    }
}




