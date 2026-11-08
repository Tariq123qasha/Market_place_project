<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Branch;
use App\Services\CartService;
use App\Services\Navigation\NavigationDataService;
use App\Services\ShippingCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected ShippingCalculator $shippingCalculator
    ) {}

    /* ═══════════════════════════════════════════════════════════════════
       🧠 HELPER: العدادات الحيّة + إبطال الكاش
       ═══════════════════════════════════════════════════════════════════ */

    /**
     * يُبطل كاش العدادات ويجلب القيم الحيّة
     * يُستدعى بعد كل عملية تغيير (add/update/remove/clear)
     */
    protected function freshCounts(): array
    {
        NavigationDataService::bustCache();

        return app(NavigationDataService::class)->getCounts(auth()->user());
    }

    /* ═══════════════════════════════════════════════════════════════════
       📄 INDEX — صفحة السلة
       ═══════════════════════════════════════════════════════════════════ */
    public function index(Request $request): View
    {
        $cart     = $this->cartService->getCart();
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

        $appSettings      = $this->getAppSettings();
        $storeSettings    = $appSettings['store'] ?? [];
        $freeShippingFrom = !empty($storeSettings['free_shipping_min_amount'])
            ? (float) $storeSettings['free_shipping_min_amount']
            : null;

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

    /* ═══════════════════════════════════════════════════════════════════
       🛒 ADD — إضافة منتج (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
    public function add(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity'   => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            // ═══ المتغير ═══
            $variant = !empty($validated['variant_id'])
                ? ProductVariant::findOrFail($validated['variant_id'])
                : null;

            if ($variant && (int) $variant->product_id !== (int) $product->id) {
                throw new \RuntimeException('المتغير المحدد لا ينتمي لهذا المنتج.');
            }

            // ═══ الإضافة ═══
            $this->cartService->addItem(
                $product,
                $variant,
                (int) $validated['quantity']
            );

            $this->cartService->recalculateWithPromotions();

            // ═══ استجابة AJAX ═══
            if ($this->wantsJson($request)) {
                $cart = $this->cartService->getCart();
                $cart->refresh();

                $activeItems = $cart->items->where('saved_for_later', 0);

                return response()->json([
                    'success' => true,
                    'message' => "تمت إضافة «{$product->name}» إلى السلة",
                    'cart'    => [
                        'subtotal'     => (float) $cart->subtotal,
                        'items_count'  => $activeItems->count(),
                        'pieces_count' => (int) $activeItems->sum('quantity'),
                    ],
                    'counts'  => $this->freshCounts(),   // ✅ جديد
                ], 200);
            }

            // ═══ استجابة Web ═══
            return redirect()
                ->route('cart.index')
                ->with('success', "تمت إضافة «{$product->name}» إلى السلة");

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (Throwable $e) {
            report($e);

            $message = $e->getMessage() ?: 'تعذّر إتمام الإضافة، حاول مرة أخرى.';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }
    }

    /**
     * 🔍 تحديد نوع الطلب
     */
    protected function wantsJson(Request $request): bool
    {
        return $request->expectsJson()
            || $request->ajax()
            || $request->wantsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /* ═══════════════════════════════════════════════════════════════════
       ✏️ UPDATE — تحديث كمية عنصر (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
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
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * 📊 JSON استجابة شاملة بعد تحديث عنصر
     */
    protected function buildCartUpdateJson(CartItem $cartItem): JsonResponse
    {
        $cart = $this->cartService->getCart();
        $cart->refresh();
        $cart->load(['items.branch.store']);

        $activeItems     = $cart->items->where('saved_for_later', false);
        $addressId       = session('cart.shipping.address');
        $selectedMethods = (array) session('cart.shipping.methods', []);

        // ═══ subtotal من الـ items مباشرة ═══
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
            'counts'        => $this->freshCounts(),   // ✅ جديد
        ]);
    }

    /* ═══════════════════════════════════════════════════════════════════
       📊 HELPER: بناء استجابة JSON بعد تطبيق/إزالة الكوبون
       ═══════════════════════════════════════════════════════════════════ */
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

    /* ═══════════════════════════════════════════════════════════════════
       🗑️ REMOVE — إزالة عنصر (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
    public function remove(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        try {
            $branchId  = $cartItem->branch_id;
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
                        'id'           => $branchId,
                        'subtotal'     => $branchSubtotal,
                        'pieces'       => (int) $branchItems->sum('quantity'),
                        'items'        => $branchItems->count(),
                        'branch_empty' => $branchItems->isEmpty(),
                    ],
                    'free_shipping' => $freeShipping,
                    'counts'        => $this->freshCounts(),   // ✅ جديد
                ]);
            }

            return back()->with('success', 'تمت إزالة المنتج من السلة');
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

    /* ═══════════════════════════════════════════════════════════════════
       🧹 CLEAR — تفريغ السلة (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
    public function clear(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $cart = $this->cartService->getCart();
            $this->cartService->clearCart($cart);
            session()->forget('cart.shipping');

            // ✅ استجابة AJAX
            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم تفريغ السلة',
                    'counts'  => $this->freshCounts(),
                ]);
            }

            return redirect()->route('cart.index')->with('success', 'تم تفريغ السلة');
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

    /* ═══════════════════════════════════════════════════════════════════
       🏪 REMOVE BRANCH — حذف منتجات فرع كاملة (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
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
                    'counts'        => $this->freshCounts(),   // ✅ جديد
                ]);
            }

            return back()->with('success', "تم حذف منتجات {$name}");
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

    /* ═══════════════════════════════════════════════════════════════════
       💾 SAVE FOR LATER — حفظ للاحقاً (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
    public function saveForLater(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        try {
            $this->cartService->saveForLater($cartItem);

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم حفظ المنتج للاحقاً',
                    'counts'  => $this->freshCounts(),
                ]);
            }

            return back()->with('success', 'تم حفظ المنتج للاحقاً');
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

    /* ═══════════════════════════════════════════════════════════════════
       📦 MOVE TO CART — نقل إلى السلة (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
    public function moveToCart(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        try {
            $this->cartService->moveToCart($cartItem);

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم نقل المنتج إلى السلة',
                    'counts'  => $this->freshCounts(),
                ]);
            }

            return back()->with('success', 'تم نقل المنتج إلى السلة');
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

    /* ═══════════════════════════════════════════════════════════════════
       🎟️ APPLY COUPON — تطبيق كوبون (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
    public function applyCoupon(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);

        try {
            $cart = $this->cartService->applyCoupon($request->coupon_code);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(array_merge(
                    [
                        'success' => true,
                        'message' => 'تم تطبيق الكوبون بنجاح 🎉',
                        'coupon'  => [
                            'code'     => $cart->applied_coupon_code,
                            'discount' => (float) ($cart->discount_total ?? 0),
                        ],
                        'counts'  => $this->freshCounts(),   // ✅ جديد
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

    /* ═══════════════════════════════════════════════════════════════════
       🗑️ REMOVE COUPON — إزالة كوبون (AJAX + Web)
       ═══════════════════════════════════════════════════════════════════ */
    public function removeCoupon(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $cart = $this->cartService->removeCoupon();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(array_merge(
                    [
                        'success' => true,
                        'message' => 'تم إزالة الكوبون',
                        'coupon'  => null,
                        'counts'  => $this->freshCounts(),   // ✅ جديد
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

    /* ═══════════════════════════════════════════════════════════════════
       💳 APPLY WALLET — تطبيق رصيد المحفظة
       ═══════════════════════════════════════════════════════════════════ */
    public function applyWallet(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate(['amount' => ['required', 'numeric', 'min:0']]);

        try {
            $cart = $this->cartService->getCart();
            $this->cartService->applyWalletAmount($cart, (float) $request->amount);

            $message = $request->amount > 0
                ? 'تم تطبيق رصيد المحفظة'
                : 'تم إزالة رصيد المحفظة';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'counts'  => $this->freshCounts(),
                ]);
            }

            return back()->with('success', $message);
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

    /* ═══════════════════════════════════════════════════════════════════
       🎁 APPLY LOYALTY — تطبيق نقاط الولاء
       ═══════════════════════════════════════════════════════════════════ */
    public function applyLoyalty(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate(['points' => ['required', 'integer', 'min:0']]);

        try {
            $cart = $this->cartService->getCart();
            $this->cartService->applyLoyaltyPoints($cart, (int) $request->points);

            $message = $request->points > 0
                ? 'تم تطبيق نقاط الولاء'
                : 'تم إزالة نقاط الولاء';

            if ($this->wantsJson($request)) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'counts'  => $this->freshCounts(),
                ]);
            }

            return back()->with('success', $message);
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

    /* ═══════════════════════════════════════════════════════════════════
       🚚 UPDATE SHIPPING — تحديث عنوان/طريقة الشحن
       ═══════════════════════════════════════════════════════════════════ */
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
            return response()->json([
                'success' => false,
                'message' => 'السلة فارغة',
            ], 422);
        }

        $shippingResult = $this->calculateShippingForCart(
            $cart,
            $addressId,
            $selectedMethods,
            $refreshHtml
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

        $discount      = (float) ($cart->discount_total ?? 0);
        $freshSubtotal = (float) $activeItems->sum('total_price');
        $grandTotal    = $freshSubtotal + $shippingResult['total'] - $discount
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
                'subtotal'    => $freshSubtotal,
                'shipping'    => (float) $shippingResult['total'],
                'tax'         => $calculatedTaxTotal,
                'discount'    => $discount,
                'grand_total' => (float) $grandTotal,
                'savings'     => (float) $savings,
            ],
            'free_shipping' => $freeShipping,
            'counts'        => $this->freshCounts(),   // ✅ جديد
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

    /* ═══════════════════════════════════════════════════════════════════
       🔧 HELPERS
       ═══════════════════════════════════════════════════════════════════ */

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
     * ✅ حساب الشحن لسلة + اختيار أرخص طريقة تلقائياً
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

        // اختيار أرخص طريقة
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

    /**
     * ✅ إعدادات التطبيق (مخزّنة في cache)
     */
    protected function getAppSettings(): array
    {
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
}