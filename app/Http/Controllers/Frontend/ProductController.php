<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FeaturedProduct;
use App\Models\Product;
use App\Models\Brand;
use App\Models\ProductRatingSummary;
use App\Models\Review;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
   public function __construct(
    protected SettingsService $settingsService,
    protected \App\Services\SearchService $searchService
) {}

/**
 * عرض جميع المنتجات مع بحث ذكي متقدم.
 */
public function index(Request $request): View
{
    $searchQuery = trim($request->input('search', ''));

    // ═══ استخدام SearchService للبحث الذكي ═══
    $products = $this->searchService->searchProducts(
        $searchQuery,
        $request->only([
            'category_id', 'brand_id', 'product_type',
            'min_price', 'max_price', 'sort',
        ]),
        24
    );

    // ═══ تسجيل عملية البحث ═══
    if (mb_strlen($searchQuery) >= 2) {
        $this->searchService->recordSearch(
            $searchQuery,
            auth()->id(),
            session()->getId(),
            $products->total(),
            'products_page'
        );
    }
// ✅ التصنيفات: كاش IDs
// ✅ التصنيفات — كاش IDs فقط (آمن مع كل cache drivers)
$categoryIds = Cache::remember('frontend.categories.ids', 1800, function () {
    return Category::where('is_active', true)
        ->orderBy('parent_id')
        ->orderBy('position')
        ->pluck('id')
        ->toArray();
});

$categories = Category::whereIn('id', $categoryIds)
    ->orderBy('parent_id')
    ->orderBy('position')
    ->get(['id', 'name', 'slug', 'image_url', 'parent_id', 'depth']);

// ✅ الماركات — كاش IDs فقط
$brandIds = Cache::remember('frontend.brands.ids', 1800, function () {
    return Brand::where('is_active', true)
        ->orderBy('position')
        ->take(20)
        ->pluck('id')
        ->toArray();
});

$brands = Brand::whereIn('id', $brandIds)
    ->orderBy('position')
    ->get(['id', 'name', 'slug', 'logo_url']);

    // ═══ التصحيح الإملائي (للعرض) ═══
    $correctedQuery = null;
    if (mb_strlen($searchQuery) >= 3) {
        $corrected = $this->searchService->correctSpelling($searchQuery);
        if ($corrected !== $searchQuery) {
            $correctedQuery = $corrected;
        }
    }

    // ═══ آخر عمليات البحث ═══
    $recentSearches = $this->searchService->getRecentSearches(
        auth()->id(),
        session()->getId(),
        6
    );

    // ═══ أشهر عمليات البحث ═══
    $popularSearches = $this->searchService->getPopularSearches(6);

    return view('frontend.products.index', compact(
        'products',
        'categories',
        'brands',
        'searchQuery',
        'correctedQuery',
        'recentSearches',
        'popularSearches'
    ));
}

   /**
 * عرض تفاصيل منتج.
 */
public function show(Product $product): View
{
    $outOfStockBehavior = $this->settingsService->get('store', 'out_of_stock_behavior', 'hide');

    // ✅ 1. تحميل كل العلاقات المطلوبة
    $product->load([
        'images',
        'branch.store',
        'category',
        'variants.optionValues.option',
        'options.values',
        'attributeValues.attribute',
        'attributeValues.attributeValue',
        'inventory',
    ]);

    // ✅ 2. حساب المخزون
    $activeVariants   = $product->variants->where('is_active', true);
    $variantsStock    = (int) $activeVariants->sum('quantity');
    $inventoryStock   = (int) $product->inventory->sum('quantity');
    $productQty       = (int) ($product->quantity ?? 0);
    $totalStock       = $variantsStock + $inventoryStock;

    if ($productQty > 0 && $totalStock === 0) {
        $totalStock = $productQty; // fallback
    }

    if ($outOfStockBehavior === 'hide' && $totalStock <= 0) {
        abort(404, 'المنتج غير متوفر حالياً');
    }

    // ✅ 3. زيادة المشاهدات
    $product->increment('views_count');

    // ✅ 4. ملخص التقييم والمراجعات
    $ratingSummary = ProductRatingSummary::where('product_id', $product->id)->first();

    $reviews = Review::with(['customer.user', 'replies'])
        ->where('product_id', $product->id)
        ->approved()
        ->orderByDesc('helpful_count')
        ->latest()
        ->paginate(10);

    // ✅ 5. المنتجات المشابهة (استعلام واحد فقط)
    $relatedQuery = Product::query()
        ->with(['images', 'branch', 'variants'])
        ->withSum(['orderItems as delivered_sales_sum' => function ($q) {
            $q->whereHas('subOrder', fn ($sq) => $sq->where('status', 'delivered'));
        }], 'quantity')
        ->where('category_id', $product->category_id)
        ->where('id', '!=', $product->id)
        ->where('status', 'active');

    if ($outOfStockBehavior === 'hide') {
        $relatedQuery->whereHas('variants', function ($q) {
            $q->where('is_active', true)->where('quantity', '>', 0);
        });
    }

    $relatedProducts = $relatedQuery->take(8)->get();

    // ✅ 6. الإعدادات
    $enableWishlist = $this->settingsService->get('store', 'enable_wishlist', true);
    $enableCompare  = $this->settingsService->get('store', 'enable_compare', true);
    $priceDisplay   = $this->settingsService->get('store', 'price_display', 'including_tax');

    // ✅ 7. تجهيز بيانات المتغيرات للواجهة الأمامية (JSON)
    $variantsJson = $activeVariants->map(function ($v) {
        return [
            'id'            => (int) $v->id,
            'price'         => (float) $v->price,
            'compare_price' => $v->compare_at_price ? (float) $v->compare_at_price : null,
            'quantity'      => (int) $v->quantity,
            'option_values' => $v->optionValues->map(fn($ov) => [
                'id'        => (int) $ov->id,
                'option_id' => (int) $ov->option_id,
                'value'     => $ov->value,
            ])->values()->toArray(),
        ];
    })->values()->toArray();

    // ✅ 8. تجهيز البيانات الأساسية للمنتج
    $defaultTaxRate = (float) $this->settingsService->get('tax', 'tax_rate', 0);
    
    $productBaseData = [
        'id'               => (int) $product->id,
        'name'             => $product->name,
        'price'            => (float) $product->price,
        'compare_at_price' => $product->compare_at_price ? (float) $product->compare_at_price : null,
        'tax_rate'         => (float) ($product->tax_rate > 0 ? $product->tax_rate : $defaultTaxRate),
        'has_variants'     => (bool) $product->has_variants, // ✅ إجبار Boolean
        'quantity'         => $productQty,
    ];

    return view('frontend.products.show', compact(
        'product',
        'relatedProducts',
        'ratingSummary',
        'reviews',
        'enableWishlist',
        'enableCompare',
        'priceDisplay',
        'outOfStockBehavior',
        'variantsJson',
        'productBaseData'
    ));
}
}