<?php

namespace App\Http\Controllers;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Branch;
use App\Services\CartService;
use App\Services\ShippingCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;  // ← تأكد أنه موجود
class CartController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected ShippingCalculator $shippingCalculator
    ) {}

    // ==================== Index ====================

    public function index(Request $request): View
{
    $cart = $this->cartService->getCart();
    $messages = $this->cartService->validateCart($cart);

    try {
        $this->cartService->recalculateWithPromotions();
        $cart->refresh();
    } catch (\Exception $e) {
        $messages[] = $e->getMessage();
    }

    if (!empty($messages)) {
        session()->flash('cart_warnings', $messages);
    }

    $cart->load([
        'items.variant.optionValues.option',
        'items.product.images',
        'items.branch.store',
    ]);

    $addresses = auth()->user()?->customer?->addresses()->active()->get() ?? collect();

    $selectedAddressId = $request->query('shipping_address_id')
        ?? $addresses->firstWhere('is_default_shipping', true)?->id
        ?? $addresses->first()?->id;

    $shippingGroups          = [];
    $selectedShippingMethods = (array) $request->query('shipping_methods', []);
    $totalShipping           = 0;

    if ($selectedAddressId && $cart->items->isNotEmpty()) {

        $address = $addresses->firstWhere('id', $selectedAddressId);

        if ($address) {

            $shippingGroups = $this->shippingCalculator->calculate($cart->items, $address);

            if (isset($shippingGroups['_error'])) {
                session()->flash('shipping_error', $shippingGroups['_error']);
                $shippingGroups = [];
            }

            if (empty($selectedShippingMethods) && !empty($shippingGroups)) {
                foreach ($shippingGroups as $branchId => $group) {
                    if (!is_array($group) || empty($group['available'])) continue;

                    $methods = $this->normalizeMethods($group['methods'] ?? []);
                    if ($methods->isEmpty()) continue;

                    $cheapest = $methods->sortBy('cost')->first();
                    if ($cheapest && isset($cheapest['id'])) {
                        $selectedShippingMethods[$branchId] = $cheapest['id'];
                    }
                }
            }

            foreach ($shippingGroups as $branchId => $group) {
                if (!is_array($group) || empty($group['available'])) continue;
                if (!isset($selectedShippingMethods[$branchId])) continue;

                $methods = $this->normalizeMethods($group['methods'] ?? []);
                $method  = $methods->firstWhere('id', $selectedShippingMethods[$branchId]);

                if ($method && isset($method['cost'])) {
                    $totalShipping += (float) $method['cost'];
                }
            }
        }
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ جلب $freeShippingFrom من الإعدادات (كان ناقصاً!)
    // ═══════════════════════════════════════════════════════════
    $appSettings      = $this->getAppSettings();
    $storeSettings    = $appSettings['store'] ?? [];
    $freeShippingFrom = !empty($storeSettings['free_shipping_min_amount'])
        ? (float) $storeSettings['free_shipping_min_amount']
        : null;

    // ═══════════════════════════════════════════════════════════
    // ✅ حفظ بيانات الشحن في session — الآن كل المتغيرات جاهزة
    // ═══════════════════════════════════════════════════════════
    session([
        'cart.shipping.total'    => $totalShipping,
        'cart.shipping.methods'  => $selectedShippingMethods,
        'cart.shipping.address'  => $selectedAddressId,
        'cart.shipping.was_free' => ($freeShippingFrom && $cart->subtotal >= $freeShippingFrom),
    ]);

    return view('cart.index', compact(
        'cart',
        'shippingGroups',
        'addresses',
        'selectedAddressId',
        'selectedShippingMethods',
        'totalShipping'
    ));
}

    // ==================== Helpers ====================

    protected function normalizeMethods($methods): Collection
    {
        if ($methods instanceof Collection) {
            return $methods;
        }
        if (is_array($methods)) {
            return collect($methods);
        }
        return collect();
    }

    /**
     * ✅ كشف طلبات AJAX / JSON
     */
    protected function wantsJson(Request $request): bool
    {
        return $request->ajax()
            || $request->wantsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

   

 

    // ==================== Add ====================

    public function add(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $request->validate([
            'variant_id' => ['nullable', 'exists:product_variants,id'],
            'quantity'   => ['required', 'integer', 'min:1'],
        ]);

        try {
            $variant = $request->variant_id
                ? ProductVariant::findOrFail($request->variant_id)
                : null;

            $this->cartService->addItem($product, $variant, (int) $request->quantity);
            $this->cartService->recalculateWithPromotions();

            if ($this->wantsJson($request)) {
                $cart = $this->cartService->getCart();
                $cart->refresh();

                return response()->json([
                    'success'     => true,
                    'message'     => "تمت إضافة {$product->name} إلى السلة",
                    'cart'        => [
                        'subtotal'     => (float) $cart->subtotal,
                        'items_count'  => $cart->items->where('saved_for_later', false)->count(),
                        'pieces_count' => (int) $cart->items->where('saved_for_later', false)->sum('quantity'),
                    ],
                ], 201);
            }

            return redirect()->route('cart.index')
                ->with('success', "تمت إضافة {$product->name} إلى السلة");
        } catch (\Exception $e) {
            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    // ==================== Update (AJAX) ====================

  public function update(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
{
    $request->validate([
        'quantity' => ['required', 'integer', 'min:0'],
    ]);

    try {
        $this->cartService->updateQuantity($cartItem, (int) $request->quantity);
        $this->cartService->recalculateWithPromotions();
        $cartItem->refresh();

        if ($request->ajax() || $request->wantsJson()) {
            return $this->buildCartUpdateJson($cartItem);
        }

        return back()->with('success', 'تم تحديث الكمية');
    } catch (\Exception $e) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}
protected function buildCartUpdateJson(CartItem $cartItem): JsonResponse
{
    $cart = $this->cartService->getCart();
    $cart->refresh();
    $cart->load(['items.branch.store']);

    $activeItems     = $cart->items->where('saved_for_later', false);
    $addressId       = session('cart.shipping.address');
    $selectedMethods = (array) session('cart.shipping.methods', []);

    // ✅ احسب subtotal من الـ items مباشرة (المصدر المحدّث)
    $freshSubtotal = (float) $activeItems->sum('total_price');

    $appSettings   = $this->getAppSettings();
    $taxSettings   = $appSettings['tax']   ?? [];
    $storeSettings = $appSettings['store'] ?? [];

    $taxEnabled       = $taxSettings['tax_enabled']       ?? true;
    $defaultTaxRate   = (float) ($taxSettings['tax_rate']         ?? 0);
    $pricesIncludeTax = $taxSettings['prices_include_tax'] ?? true;

    // ═══ الشحن ═══
    $shippingTotal = (float) session('cart.shipping.total', 0);

    $freeFrom = !empty($storeSettings['free_shipping_min_amount'])
        ? (float) $storeSettings['free_shipping_min_amount'] : null;

    $wasFree       = (bool) session('cart.shipping.was_free', false);
    $isFree        = $freeFrom > 0 && $freshSubtotal >= $freeFrom;
    $hasCalculated = session()->has('cart.shipping.total');

    if (!$hasCalculated || $wasFree !== $isFree) {
        $shippingResult = $this->calculateShippingForCart($cart, $addressId, $selectedMethods);
        $shippingTotal  = (float) $shippingResult['total'];

        session([
            'cart.shipping.total'    => $shippingTotal,
            'cart.shipping.was_free' => $isFree,
        ]);
    }

    // ═══ الضريبة ═══
    $calculatedTaxTotal = 0;
    if ($taxEnabled) {
        foreach ($activeItems as $item) {
            $rate   = (float) ($item->tax_rate > 0 ? $item->tax_rate : $defaultTaxRate);
            $amount = (float) $item->total_price;
            $calculatedTaxTotal += $pricesIncludeTax
                ? $amount - ($amount / (1 + $rate / 100))
                : ($amount * $rate) / 100;
        }
        $calculatedTaxTotal = round($calculatedTaxTotal, 2);
    }

    // ═══ الإجمالي ═══
    $discount   = (float) ($cart->discount_total ?? 0);
    $grandTotal = $freshSubtotal + $shippingTotal - $discount
                + ($pricesIncludeTax ? 0 : $calculatedTaxTotal);

    // ═══ الفرع ═══
    $branchItems    = $activeItems->where('branch_id', $cartItem->branch_id);
    $branchSubtotal = (float) $branchItems->sum('total_price');

    // ═══ التوفير ═══
    $savings = $discount;
    foreach ($activeItems as $item) {
        if ($item->compare_at_price && $item->compare_at_price > $item->unit_price) {
            $savings += ($item->compare_at_price - $item->unit_price) * $item->quantity;
        }
    }

    // ═══ الشحن المجاني ═══
    $freeShipping = null;
    if ($freeFrom && $freeFrom > 0) {
        $freeShipping = [
            'reached'   => $isFree,
            'progress'  => min(100, ($freshSubtotal / $freeFrom) * 100),
            'remaining' => max(0, $freeFrom - $freshSubtotal),
        ];
    }

    return response()->json([
        'success' => true,
        'item'    => [
            'id'          => $cartItem->id,
            'quantity'    => (int) $cartItem->quantity,
            'unit_price'  => (float) $cartItem->unit_price,
            'total_price' => (float) $cartItem->total_price,
        ],
        'cart'    => [
            'subtotal'     => $freshSubtotal,
            'shipping'     => $shippingTotal,
            'tax'          => $calculatedTaxTotal,
            'discount'     => $discount,
            'grand_total'  => (float) $grandTotal,
            'savings'      => (float) $savings,
            'items_count'  => $activeItems->count(),
            'pieces_count' => (int) $activeItems->sum('quantity'),
            'is_empty'     => $activeItems->isEmpty(),
        ],
        'branch'  => [
            'id'       => $cartItem->branch_id,
            'subtotal' => $branchSubtotal,
            'pieces'   => (int) $branchItems->sum('quantity'),
            'items'    => $branchItems->count(),
        ],
        'free_shipping' => $freeShipping,
    ]);
}
/**
 * ✅ استجابة JSON كاملة بعد تطبيق/إزالة الكوبون
 */
protected function buildCouponTotalsJson($cart): array
{
    $cart->load(['items.branch.store']);
    $activeItems     = $cart->items->where('saved_for_later', false);
    $freshSubtotal   = (float) $activeItems->sum('total_price');
    $shippingTotal   = (float) session('cart.shipping.total', 0);
    $discount        = (float) ($cart->discount_total ?? 0);

    $appSettings   = $this->getAppSettings();
    $taxSettings   = $appSettings['tax']   ?? [];
    $storeSettings = $appSettings['store'] ?? [];

    $taxEnabled       = $taxSettings['tax_enabled']       ?? true;
    $defaultTaxRate   = (float) ($taxSettings['tax_rate']         ?? 0);
    $pricesIncludeTax = $taxSettings['prices_include_tax'] ?? true;

    $calculatedTaxTotal = 0;
    if ($taxEnabled) {
        foreach ($activeItems as $item) {
            $rate   = (float) ($item->tax_rate > 0 ? $item->tax_rate : $defaultTaxRate);
            $amount = (float) $item->total_price;
            $calculatedTaxTotal += $pricesIncludeTax
                ? $amount - ($amount / (1 + $rate / 100))
                : ($amount * $rate) / 100;
        }
        $calculatedTaxTotal = round($calculatedTaxTotal, 2);
    }

    $grandTotal = $freshSubtotal + $shippingTotal - $discount
                + ($pricesIncludeTax ? 0 : $calculatedTaxTotal);

    $savings = $discount;
    foreach ($activeItems as $item) {
        if ($item->compare_at_price && $item->compare_at_price > $item->unit_price) {
            $savings += ($item->compare_at_price - $item->unit_price) * $item->quantity;
        }
    }

    $freeFrom = !empty($storeSettings['free_shipping_min_amount'])
        ? (float) $storeSettings['free_shipping_min_amount'] : null;
    $freeShipping = null;
    if ($freeFrom && $freeFrom > 0) {
        $freeShipping = [
            'reached'   => $freshSubtotal >= $freeFrom,
            'progress'  => min(100, ($freshSubtotal / $freeFrom) * 100),
            'remaining' => max(0, $freeFrom - $freshSubtotal),
        ];
    }

    return [
        'cart' => [
            'subtotal'     => $freshSubtotal,
            'shipping'     => $shippingTotal,
            'tax'          => $calculatedTaxTotal,
            'discount'     => $discount,
            'grand_total'  => $grandTotal,
            'savings'      => $savings,
            'items_count'  => $activeItems->count(),
            'pieces_count' => (int) $activeItems->sum('quantity'),
            'is_empty'     => $activeItems->isEmpty(),
        ],
        'free_shipping' => $freeShipping,
    ];
}


    // ==================== Remove ====================

   public function remove(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
{
    try {
        $branchId = $cartItem->branch_id;  // ✅ احفظه قبل الحذف
        $removedId = $cartItem->id;

        $this->cartService->removeItem($cartItem);
        $this->cartService->recalculateWithPromotions();

        if ($request->ajax() || $request->wantsJson()) {
            $cart = $this->cartService->getCart();
            $cart->refresh();
            $cart->load(['items.branch.store']);

            $activeItems     = $cart->items->where('saved_for_later', false);
            $freshSubtotal   = (float) $activeItems->sum('total_price');
            $shippingTotal   = (float) session('cart.shipping.total', 0);
            $discount        = (float) ($cart->discount_total ?? 0);

            $appSettings      = $this->getAppSettings();
            $taxSettings      = $appSettings['tax'] ?? [];
            $storeSettings    = $appSettings['store'] ?? [];
            $taxEnabled       = $taxSettings['tax_enabled'] ?? true;
            $defaultTaxRate   = (float) ($taxSettings['tax_rate'] ?? 0);
            $pricesIncludeTax = $taxSettings['prices_include_tax'] ?? true;

            $calculatedTaxTotal = 0;
            if ($taxEnabled) {
                foreach ($activeItems as $item) {
                    $rate   = (float) ($item->tax_rate > 0 ? $item->tax_rate : $defaultTaxRate);
                    $amount = (float) $item->total_price;
                    $calculatedTaxTotal += $pricesIncludeTax
                        ? $amount - ($amount / (1 + $rate / 100))
                        : ($amount * $rate) / 100;
                }
                $calculatedTaxTotal = round($calculatedTaxTotal, 2);
            }

            $grandTotal = $freshSubtotal + $shippingTotal - $discount
                        + ($pricesIncludeTax ? 0 : $calculatedTaxTotal);

            $branchItems    = $activeItems->where('branch_id', $branchId);
            $branchSubtotal = (float) $branchItems->sum('total_price');

            $savings = $discount;
            foreach ($activeItems as $item) {
                if ($item->compare_at_price && $item->compare_at_price > $item->unit_price) {
                    $savings += ($item->compare_at_price - $item->unit_price) * $item->quantity;
                }
            }

            $freeFrom = !empty($storeSettings['free_shipping_min_amount'])
                ? (float) $storeSettings['free_shipping_min_amount'] : null;
            $freeShipping = null;
            if ($freeFrom && $freeFrom > 0) {
                $freeShipping = [
                    'reached'   => $freshSubtotal >= $freeFrom,
                    'progress'  => min(100, ($freshSubtotal / $freeFrom) * 100),
                    'remaining' => max(0, $freeFrom - $freshSubtotal),
                ];
            }

            return response()->json([
                'success'         => true,
                'message'         => 'تمت إزالة المنتج',
                'removed_item_id' => $removedId,
                'cart'    => [
                    'subtotal'     => $freshSubtotal,
                    'shipping'     => $shippingTotal,
                    'tax'          => $calculatedTaxTotal,
                    'discount'     => $discount,
                    'grand_total'  => $grandTotal,
                    'savings'      => $savings,
                    'items_count'  => $activeItems->count(),
                    'pieces_count' => (int) $activeItems->sum('quantity'),
                    'is_empty'     => $activeItems->isEmpty(),
                ],
                'branch'  => [
                    'id'            => $branchId,
                    'subtotal'      => $branchSubtotal,
                    'pieces'        => (int) $branchItems->sum('quantity'),
                    'items'         => $branchItems->count(),
                    'branch_empty'  => $branchItems->isEmpty(),
                ],
                'free_shipping' => $freeShipping,
            ]);
        }

        return back()->with('success', 'تمت إزالة المنتج من السلة');
    } catch (\Exception $e) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}

    public function clear(): RedirectResponse
    {
        try {
            $cart = $this->cartService->getCart();
            $this->cartService->clearCart($cart);
            session()->forget('cart.shipping');
            return redirect()->route('cart.index')->with('success', 'تم تفريغ السلة');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ==================== Branch Bulk Remove ====================

    public function removeBranch(Request $request, Branch $branch): RedirectResponse|JsonResponse
{
    try {
        $branchId = $branch->id;
        $name     = $branch->store->name ?? 'الفرع';

        $cart = $this->cartService->getCart();
        $this->cartService->removeBranchItems($cart, $branchId);

        if ($request->ajax() || $request->wantsJson()) {
            $cart->refresh();
            $cart->load(['items.branch.store']);

            $activeItems     = $cart->items->where('saved_for_later', false);
            $freshSubtotal   = (float) $activeItems->sum('total_price');
            $shippingTotal   = (float) session('cart.shipping.total', 0);
            $discount        = (float) ($cart->discount_total ?? 0);

            $appSettings      = $this->getAppSettings();
            $taxSettings      = $appSettings['tax'] ?? [];
            $storeSettings    = $appSettings['store'] ?? [];
            $taxEnabled       = $taxSettings['tax_enabled'] ?? true;
            $defaultTaxRate   = (float) ($taxSettings['tax_rate'] ?? 0);
            $pricesIncludeTax = $taxSettings['prices_include_tax'] ?? true;

            $calculatedTaxTotal = 0;
            if ($taxEnabled) {
                foreach ($activeItems as $item) {
                    $rate   = (float) ($item->tax_rate > 0 ? $item->tax_rate : $defaultTaxRate);
                    $amount = (float) $item->total_price;
                    $calculatedTaxTotal += $pricesIncludeTax
                        ? $amount - ($amount / (1 + $rate / 100))
                        : ($amount * $rate) / 100;
                }
                $calculatedTaxTotal = round($calculatedTaxTotal, 2);
            }

            $grandTotal = $freshSubtotal + $shippingTotal - $discount
                        + ($pricesIncludeTax ? 0 : $calculatedTaxTotal);

            $savings = $discount;
            foreach ($activeItems as $item) {
                if ($item->compare_at_price && $item->compare_at_price > $item->unit_price) {
                    $savings += ($item->compare_at_price - $item->unit_price) * $item->quantity;
                }
            }

            $freeFrom = !empty($storeSettings['free_shipping_min_amount'])
                ? (float) $storeSettings['free_shipping_min_amount'] : null;
            $freeShipping = null;
            if ($freeFrom && $freeFrom > 0) {
                $freeShipping = [
                    'reached'   => $freshSubtotal >= $freeFrom,
                    'progress'  => min(100, ($freshSubtotal / $freeFrom) * 100),
                    'remaining' => max(0, $freeFrom - $freshSubtotal),
                ];
            }

            return response()->json([
                'success'           => true,
                'message'           => "تم حذف منتجات {$name}",
                'removed_branch_id' => $branchId,
                'cart'    => [
                    'subtotal'     => $freshSubtotal,
                    'shipping'     => $shippingTotal,
                    'tax'          => $calculatedTaxTotal,
                    'discount'     => $discount,
                    'grand_total'  => $grandTotal,
                    'savings'      => $savings,
                    'items_count'  => $activeItems->count(),
                    'pieces_count' => (int) $activeItems->sum('quantity'),
                    'is_empty'     => $activeItems->isEmpty(),
                ],
                'free_shipping' => $freeShipping,
            ]);
        }

        return back()->with('success', "تم حذف منتجات {$name}");
    } catch (\Exception $e) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}

    // ==================== Save for Later ====================

    public function saveForLater(CartItem $cartItem): RedirectResponse
    {
        try {
            $this->cartService->saveForLater($cartItem);
            return back()->with('success', 'تم حفظ المنتج للاحقاً');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function moveToCart(CartItem $cartItem): RedirectResponse
    {
        try {
            $this->cartService->moveToCart($cartItem);
            return back()->with('success', 'تم نقل المنتج إلى السلة');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ==================== Coupons ====================

public function applyCoupon(Request $request): RedirectResponse|JsonResponse
{
    $request->validate([
        'coupon_code' => ['required', 'string', 'max:50'],
    ]);

    try {
        // ✅ استخدم السلة المُعادة (توفير 2 استعلام)
        $cart = $this->cartService->applyCoupon($request->coupon_code);
        // ❌ احذف: $cart = $this->cartService->getCart(); $cart->refresh();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(array_merge(
                [
                    'success' => true,
                    'message' => 'تم تطبيق الكوبون بنجاح 🎉',
                    'coupon'  => [
                        'code'     => $cart->applied_coupon_code,
                        'discount' => (float) ($cart->discount_total ?? 0),
                    ],
                ],
                $this->buildCouponTotalsJson($cart)
            ));
        }

        return back()->with('success', 'تم تطبيق الكوبون بنجاح 🎉');

    } catch (\Illuminate\Validation\ValidationException $e) {
        $errors  = $e->errors();
        $message = collect($errors)->flatten()->first() ?? $e->getMessage();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'errors'  => $errors,
            ], 422);
        }
        return back()->with('error', $message)->withErrors($e->errors());

    } catch (\Exception $e) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}

public function removeCoupon(Request $request): RedirectResponse|JsonResponse
{
    try {
        // ✅ استخدم السلة المُعادة
        $cart = $this->cartService->removeCoupon();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(array_merge(
                [
                    'success' => true,
                    'message' => 'تم إزالة الكوبون',
                    'coupon'  => null,
                ],
                $this->buildCouponTotalsJson($cart)
            ));
        }

        return back()->with('success', 'تم إزالة الكوبون');

    } catch (\Exception $e) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
        return back()->with('error', $e->getMessage());
    }
}

    // ==================== Wallet & Loyalty ====================

    public function applyWallet(Request $request): RedirectResponse
    {
        $request->validate(['amount' => ['required', 'numeric', 'min:0']]);

        try {
            $cart = $this->cartService->getCart();
            $this->cartService->applyWalletAmount($cart, (float) $request->amount);

            return back()->with(
                'success',
                $request->amount > 0 ? 'تم تطبيق رصيد المحفظة' : 'تم إزالة رصيد المحفظة'
            );
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function applyLoyalty(Request $request): RedirectResponse
    {
        $request->validate(['points' => ['required', 'integer', 'min:0']]);

        try {
            $cart = $this->cartService->getCart();
            $this->cartService->applyLoyaltyPoints($cart, (int) $request->points);

            return back()->with(
                'success',
                $request->points > 0 ? 'تم تطبيق نقاط الولاء' : 'تم إزالة نقاط الولاء'
            );
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
    // ==================== Helper: حساب الشحن ====================

/**
 * ✅ حساب الشحن لسلة معيّنة + اختيار أرخص طريقة تلقائياً
 */
protected function calculateShippingForCart($cart, $addressId, array $selectedMethods = [], bool $autoSelect = false): array
{
    $result = [
        'groups'  => [],
        'methods' => $selectedMethods,
        'total'   => 0,
        'error'   => null,
    ];

    if (!$addressId) return $result;

    $activeItems = $cart->items->where('saved_for_later', false);
    if ($activeItems->isEmpty()) return $result;

    $address = auth()->user()?->customer?->addresses()->active()->find($addressId);
    if (!$address) return $result;

    $groups = $this->shippingCalculator->calculate($activeItems, $address);

    if (isset($groups['_error'])) {
        $result['error']  = $groups['_error'];
        $result['groups'] = ['_error' => $groups['_error']];
        return $result;
    }

    $result['groups'] = $groups;

    // اختيار أرخص طريقة للفروع التي لا يوجد لها اختيار
    foreach ($groups as $branchId => $group) {
        if (!is_array($group) || empty($group['available'])) continue;
        $methods = $this->normalizeMethods($group['methods'] ?? []);
        if ($methods->isEmpty()) continue;

        $hasSelection = isset($result['methods'][$branchId]);
        $isValid      = $hasSelection && $methods->contains('id', $result['methods'][$branchId]);

        if ($autoSelect || !$hasSelection || !$isValid) {
            $cheapest = $methods->sortBy('cost')->first();
            if ($cheapest && isset($cheapest['id'])) {
                $result['methods'][$branchId] = $cheapest['id'];
            }
        }
    }

    // حساب الإجمالي
    foreach ($groups as $branchId => $group) {
        if (!is_array($group) || empty($group['available'])) continue;
        if (!isset($result['methods'][$branchId])) continue;
        $methods = $this->normalizeMethods($group['methods'] ?? []);
        $method  = $methods->firstWhere('id', $result['methods'][$branchId]);
        if ($method) $result['total'] += (float) ($method['cost'] ?? 0);
    }

    return $result;
}

// ==================== Helper: إعدادات التطبيق ====================
protected function getAppSettings(): array
{
    // ✅ نفس مفتاح الكاش تماماً (ضمان تطابق 100% مع View::share)
    return Cache::remember('app.dynamic_settings.v2', 3600, function () {
        try {
            $service = app(\App\Services\SettingsService::class);
            $out = [];
            foreach (['general','store','tax','shipping','payment','email',
                      'security','delivery','agent','branch'] as $group) {
                try {
                    $out[$group] = (array) ($service->getGroup($group) ?? []);
                } catch (\Throwable $e) {
                    $out[$group] = [];
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return ['general' => [], 'store' => [], 'tax' => []];
        }
    });
}

// ==================== Endpoint: تحديث عنوان/طريقة الشحن ====================

public function updateShipping(Request $request): JsonResponse
{
    $request->validate([
        'shipping_address_id' => ['required', 'integer'],
        'shipping_methods'    => ['nullable', 'array'],
        'refresh_html'        => ['nullable', 'boolean'],
    ]);

    $addressId       = (int) $request->input('shipping_address_id');
    $refreshHtml     = (bool) $request->input('refresh_html', false);
    $selectedMethods = (array) $request->input('shipping_methods', []);

    $cart = $this->cartService->getCart();
    $cart->refresh();
    $cart->load(['items.branch.store']);

    $activeItems = $cart->items->where('saved_for_later', false);

    if ($activeItems->isEmpty()) {
        return response()->json(['success' => false, 'message' => 'السلة فارغة'], 422);
    }

    $shippingResult = $this->calculateShippingForCart(
        $cart,
        $addressId,
        $selectedMethods,
        $refreshHtml // عند تغيير العنوان: أعد الاختيار تلقائياً
    );

    session([
        'cart.shipping.total'   => $shippingResult['total'],
        'cart.shipping.methods' => $shippingResult['methods'],
        'cart.shipping.address' => $addressId,
    ]);

    // ═══ الإعدادات ═══
    $appSettings      = $this->getAppSettings();
    $taxSettings      = $appSettings['tax'] ?? [];
    $general          = $appSettings['general'] ?? [];
    $storeSettings    = $appSettings['store'] ?? [];

    $taxEnabled       = $taxSettings['tax_enabled'] ?? true;
    $defaultTaxRate   = (float) ($taxSettings['tax_rate'] ?? 0);
    $pricesIncludeTax = $taxSettings['prices_include_tax'] ?? true;

    $currencyCode = $general['default_currency'] ?? 'SAR';
    $currencySymbol = match($currencyCode) {
        'SAR' => 'ر.س', 'USD' => '$', 'AED' => 'د.إ', 'EGP' => 'ج.م', default => 'ر.س',
    };

    // ═══ الضريبة ═══
    $calculatedTaxTotal = 0;
    if ($taxEnabled) {
        foreach ($activeItems as $item) {
            $rate   = (float) ($item->tax_rate > 0 ? $item->tax_rate : $defaultTaxRate);
            $amount = (float) $item->total_price;
            $calculatedTaxTotal += $pricesIncludeTax
                ? $amount - ($amount / (1 + $rate / 100))
                : ($amount * $rate) / 100;
        }
        $calculatedTaxTotal = round($calculatedTaxTotal, 2);
    }

    $discount   = (float) ($cart->discount_total ?? 0);
  $freshSubtotal = (float) $activeItems->sum('total_price');
$grandTotal = $freshSubtotal + $shippingResult['total'] - $discount
            + ($pricesIncludeTax ? 0 : $calculatedTaxTotal);

    $savings = $discount;
    foreach ($activeItems as $item) {
        if ($item->compare_at_price && $item->compare_at_price > $item->unit_price) {
            $savings += ($item->compare_at_price - $item->unit_price) * $item->quantity;
        }
    }

    $freeFrom = !empty($storeSettings['free_shipping_min_amount'])
        ? (float) $storeSettings['free_shipping_min_amount'] : null;
    $freeShipping = null;
    if ($freeFrom && $freeFrom > 0) {
        $freeShipping = [
            'reached'   => $cart->subtotal >= $freeFrom,
            'progress'  => min(100, ($cart->subtotal / $freeFrom) * 100),
            'remaining' => max(0, $freeFrom - $cart->subtotal),
        ];
    }

    $response = [
    'success'       => true,
    'error'         => $shippingResult['error'],
    'cart'          => [
        'subtotal'    => $freshSubtotal,   // ← من items
        'shipping'    => (float) $shippingResult['total'],
        'tax'         => $calculatedTaxTotal,
        'discount'    => $discount,
        'grand_total' => (float) $grandTotal,
        'savings'     => (float) $savings,
    ],
            'free_shipping' => $freeShipping,

];

    if ($refreshHtml) {
        $response['shipping_html'] = view('cart._shipping-methods', [
            'shippingGroups'          => $shippingResult['groups'],
            'selectedShippingMethods' => $shippingResult['methods'],
            'currencySymbol'          => $currencySymbol,
        ])->render();
    }

    return response()->json($response);
}
}