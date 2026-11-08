<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\Navigation\NavigationDataService;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(
        protected WishlistService $wishlistService
    ) {}

    /* ═══════════════════════════════════════════════════════════════════
       🧠 HELPER: العدادات الحيّة + إبطال الكاش
       ═══════════════════════════════════════════════════════════════════ */
    protected function freshCounts(): array
    {
        NavigationDataService::bustCache();

        return app(NavigationDataService::class)->getCounts(auth()->user());
    }

    /* ═══════════════════════════════════════════════════════════════════
       📋 INDEX — عرض جميع قوائم الرغبات
       ═══════════════════════════════════════════════════════════════════ */
    public function index(): View
    {
        $customer  = $this->getCustomer();
        $wishlists = $this->wishlistService->getAllWishlists($customer);

        // إن لم توجد أي قائمة → أنشئ الافتراضية
        if ($wishlists->isEmpty()) {
            $this->wishlistService->getDefaultWishlist($customer);
            $wishlists = $this->wishlistService->getAllWishlists($customer);
        }

        return view('wishlist.index', compact('wishlists'));
    }

    /* ═══════════════════════════════════════════════════════════════════
       👁️ SHOW — عرض قائمة محددة
       ═══════════════════════════════════════════════════════════════════ */
    public function show(Wishlist $wishlist): View
    {
        $this->authorizeWishlist($wishlist);

        $items = $wishlist->items()
            ->with(['product.images', 'product.branch.store', 'variant'])
            ->latest()
            ->paginate(12);

        return view('wishlist.show', compact('wishlist', 'items'));
    }

    /* ═══════════════════════════════════════════════════════════════════
       ➕ STORE — إنشاء قائمة جديدة (Web + AJAX)
       ═══════════════════════════════════════════════════════════════════ */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $customer = $this->getCustomer();

        $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_public'   => ['boolean'],
        ]);

        $wishlist = $this->wishlistService->createWishlist($customer, $request->all());

        // ✅ AJAX
        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'message'  => 'تم إنشاء القائمة بنجاح',
                'wishlist' => [
                    'id'         => $wishlist?->id,
                    'name'       => $wishlist?->name ?? $request->name,
                    'is_default' => false,
                    'is_public'  => (bool) $request->boolean('is_public'),
                    'items_count' => 0,
                ],
                'counts'   => $this->freshCounts(),
            ], 201);
        }

        return redirect()->route('wishlist.index')
            ->with('success', 'تم إنشاء القائمة بنجاح');
    }

    /* ═══════════════════════════════════════════════════════════════════
       ✏️ UPDATE — تحديث قائمة (Web + AJAX)
       ═══════════════════════════════════════════════════════════════════ */
    public function update(Request $request, Wishlist $wishlist): RedirectResponse|JsonResponse
    {
        $this->authorizeWishlist($wishlist);

        $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_public'   => ['boolean'],
        ]);

        $this->wishlistService->updateWishlist($wishlist, $request->all());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تحديث القائمة',
                'wishlist' => [
                    'id'          => $wishlist->id,
                    'name'        => $request->name,
                    'description' => $request->description,
                    'is_public'   => (bool) $request->boolean('is_public'),
                ],
                'counts'  => $this->freshCounts(),
            ]);
        }

        return back()->with('success', 'تم تحديث القائمة');
    }

    /* ═══════════════════════════════════════════════════════════════════
       🗑️ DESTROY — حذف قائمة كاملة (Web + AJAX)
       ═══════════════════════════════════════════════════════════════════ */
    public function destroy(Request $request, Wishlist $wishlist): RedirectResponse|JsonResponse
    {
        $this->authorizeWishlist($wishlist);

        $deleted = $this->wishlistService->deleteWishlist($wishlist);

        // ═══ حماية القائمة الافتراضية ═══
        if (!$deleted) {
            return $this->respond(
                $request,
                false,
                'لا يمكن حذف القائمة الافتراضية',
                422
            );
        }

        return $this->respond(
            $request,
            true,
            'تم حذف القائمة',
            200,
            [
                'removed_wishlist_id' => $wishlist->id,
                'counts'              => $this->freshCounts(),
            ]
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       ❤️ TOGGLE — إضافة/إزالة منتج (Web + AJAX)
       Route: POST /wishlist/toggle/{product}
       ═══════════════════════════════════════════════════════════════════ */
    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        // ═══ حماية ═══
        if (!auth()->check() || !auth()->user()->customer) {
            return $this->respond(
                $request,
                false,
                'يجب تسجيل الدخول كعميل أولاً',
                401
            );
        }

        $customer = auth()->user()->customer;

        // ═══ المتغير ═══
        $variantId = $request->input('variant_id');
        $variant   = $variantId ? ProductVariant::find($variantId) : null;

        // ═══ تنفيذ ═══
        $result = $this->wishlistService->toggle($customer, $product, $variant);

        if (isset($result['error'])) {
            return $this->respond($request, false, $result['error'], 422);
        }

        // ═══ الحالة الجديدة (من الـ Service أو DB) ═══
        $inWishlist = $result['added']
            ?? $this->checkInWishlist($customer, $product, $variant);

        return $this->respond(
            $request,
            true,
            $result['message'] ?? 'تم تحديث المفضلة',
            200,
            [
                'in_wishlist' => (bool) $inWishlist,
                'product_id'  => $product->id,
                'counts'      => $this->freshCounts(),
            ]
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       🗑️ REMOVE ITEM — إزالة عنصر من قائمة (Web + AJAX)
       Route: DELETE /wishlist/item/{item}
       ═══════════════════════════════════════════════════════════════════ */
    public function removeItem(Request $request, WishlistItem $item): RedirectResponse|JsonResponse
    {
        $this->authorizeWishlist($item->wishlist);

        $wishlistId = $item->wishlist_id;
        $itemId     = $item->id;

        $this->wishlistService->removeItem($item);

        return $this->respond(
            $request,
            true,
            'تمت إزالة المنتج من المفضلة',
            200,
            [
                'removed_item_id' => $itemId,
                'wishlist_id'     => $wishlistId,
                'counts'          => $this->freshCounts(),
            ]
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔄 REMOVE — Alias للتوافق
       ═══════════════════════════════════════════════════════════════════ */
    public function remove(Request $request, WishlistItem $item): RedirectResponse|JsonResponse
    {
        return $this->removeItem($request, $item);
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔧 HELPERS
       ═══════════════════════════════════════════════════════════════════ */

    /**
     * الرد الموحّد — JSON للـ AJAX / Redirect للـ Web
     */
    private function respond(
        Request $request,
        bool $success,
        string $message,
        int $status = 200,
        array $extra = []
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json(
                array_merge([
                    'success' => $success,
                    'message' => $message,
                ], $extra),
                $status
            );
        }

        return back()->with($success ? 'success' : 'error', $message);
    }

    /**
     * هل المنتج موجود حالياً في مفضلة العميل؟
     * احتياطي إن لم يُرجع WishlistService مفتاح `added`.
     */
    private function checkInWishlist(
        Customer $customer,
        Product $product,
        ?ProductVariant $variant
    ): bool {
        return WishlistItem::query()
            ->whereHas('wishlist', fn ($q) => $q->where('customer_id', $customer->id))
            ->where('product_id', $product->id)
            ->when($variant,  fn ($q, $v) => $q->where('variant_id', $v->id))
            ->when(!$variant, fn ($q)     => $q->whereNull('variant_id'))
            ->exists();
    }

    private function getCustomer(): Customer
    {
        $customer = auth()->user()->customer;

        if (!$customer) {
            abort(403, 'حساب عميل غير موجود');
        }

        return $customer;
    }

    private function authorizeWishlist(Wishlist $wishlist): void
    {
        if ($wishlist->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }
    }
}