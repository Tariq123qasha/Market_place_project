<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(
        protected WishlistService $wishlistService
    ) {}

    /**
     * عرض جميع قوائم الرغبات (الافتراضية والمخصصة)
     */
    public function index(): View
    {
        $customer = $this->getCustomer();
        $wishlists = $this->wishlistService->getAllWishlists($customer);

        // إذا لم توجد أي قائمة، أنشئ الافتراضية
        if ($wishlists->isEmpty()) {
            $this->wishlistService->getDefaultWishlist($customer);
            $wishlists = $this->wishlistService->getAllWishlists($customer);
        }

        return view('wishlist.index', compact('wishlists'));
    }

    /**
     * عرض قائمة محددة
     */
    public function show(Wishlist $wishlist): View
    {
        $this->authorizeWishlist($wishlist);

        $items = $wishlist->items()
            ->with(['product.images', 'product.branch.store', 'variant'])
            ->latest()
            ->paginate(12);

        return view('wishlist.show', compact('wishlist', 'items'));
    }

    /**
     * إنشاء قائمة جديدة
     */
    public function store(Request $request): RedirectResponse
    {
        $customer = $this->getCustomer();

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_public' => ['boolean'],
        ]);

        $this->wishlistService->createWishlist($customer, $request->all());

        return redirect()->route('wishlist.index')
            ->with('success', 'تم إنشاء القائمة بنجاح');
    }

    /**
     * تحديث قائمة
     */
    public function update(Request $request, Wishlist $wishlist): RedirectResponse
    {
        $this->authorizeWishlist($wishlist);

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_public' => ['boolean'],
        ]);

        $this->wishlistService->updateWishlist($wishlist, $request->all());

        return back()->with('success', 'تم تحديث القائمة');
    }

    /**
     * حذف قائمة
     */
    public function destroy(Wishlist $wishlist): RedirectResponse
    {
        $this->authorizeWishlist($wishlist);

        $deleted = $this->wishlistService->deleteWishlist($wishlist);

        if (!$deleted) {
            return back()->with('error', 'لا يمكن حذف القائمة الافتراضية');
        }

        return redirect()->route('wishlist.index')
            ->with('success', 'تم حذف القائمة');
    }

    /**
     * إضافة / إزالة منتج من المفضلة (تبديل) - للقائمة الافتراضية
     */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $customer = $this->getCustomer();

        $variantId = $request->input('variant_id');
        $variant = $variantId ? ProductVariant::find($variantId) : null;

        $result = $this->wishlistService->toggle($customer, $product, $variant);

        return back()->with('success', $result['message']);
    }

    /**
     * إزالة عنصر من قائمة رغبات
     */
    public function removeItem(WishlistItem $item): RedirectResponse
    {
        $this->authorizeWishlist($item->wishlist);

        $this->wishlistService->removeItem($item);

        return back()->with('success', 'تمت إزالة المنتج من المفضلة');
    }

    /**
     * الحصول على العميل الحالي مع التحقق
     */
    private function getCustomer(): Customer
    {
        $customer = auth()->user()->customer;
        if (!$customer) {
            abort(403, 'حساب عميل غير موجود');
        }
        return $customer;
    }

    /**
     * التحقق من ملكية القائمة
     */
    private function authorizeWishlist(Wishlist $wishlist): void
    {
        if ($wishlist->customer_id !== auth()->user()->customer?->id) {
            abort(403);
        }
    }
}