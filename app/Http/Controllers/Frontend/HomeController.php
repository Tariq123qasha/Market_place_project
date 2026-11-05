<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Services\BannerService;
use App\Services\FeaturedProductsService;
use App\Services\FeaturedStoresService;
use Illuminate\View\View;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function __construct(
        protected BannerService $bannerService,
        protected FeaturedProductsService $featuredProductsService,
        protected FeaturedStoresService $featuredStoresService
    ) {}
public function index(): View
{
    $totalProducts = Product::count();
    $totalBranches = \App\Models\Branch::where('status', 'active')->count();
// ✅ 1. كاش معرّفات فقط (سريع + آمن)
$categoryIds = Cache::remember('home.categories.ids', 1800, function () {
    return Category::where('is_active', true)
        ->orderBy('position')
        ->take(10)
        ->pluck('id')
        ->toArray();
});

// ✅ 2. استعلام واحد (سريع جداً بسبب الفهارس)
$categories = Category::whereIn('id', $categoryIds)
    ->withCount(['products' => fn($query) => $query->where('status', 'active')])
    ->orderBy('position')
    ->get();

    $activePromotions = Promotion::active()
        ->orderBy('priority', 'desc')
        ->take(12)
        ->get();

    // ✅ البانرات حسب الموضع
    $heroBanners = $this->bannerService->getForPlacement('home_hero', 10);
    $sidebarBanners = $this->bannerService->getForPlacement('sidebar', 2);
    $footerBanners = $this->bannerService->getForPlacement('footer', 3);

    // ✅ تتبع مرات الظهور (بدون استعلامات متكررة في الحلقة)
    $this->bannerService->trackImpressionsBatch(
        $heroBanners->merge($sidebarBanners)->merge($footerBanners)
    );

    // ✅ المنتجات المميزة
    $featuredProducts = $this->featuredProductsService->getForHomePage(12);

    // ✅ إذا لم توجد منتجات مميزة، نعرض أحدث المنتجات النشطة
    $sectionTitle = 'منتجات مميزة';
 if ($featuredProducts->isEmpty()) {
    $featuredProducts = Product::query()
        ->with(['branch', 'images', 'variants'])
        ->withSum(['orderItems as delivered_sales_sum' => function ($q) {
            $q->whereHas('subOrder', fn($sq) => $sq->where('status', 'delivered'));
        }], 'quantity')
        ->where('status', 'active')
        ->latest()
        ->take(12)
        ->get();
    $sectionTitle = 'أحدث المنتجات';
}

    // ✅ المتاجر المميزة
    $featuredStores = $this->featuredStoresService->getForHomePage(10);

    // ✅ أحدث المراجعات (مع تحميل علاقات المنتج مسبقاً)
  $latestReviews = Review::with([
        'customer.user',
        'product' => function ($query) {
            $query->with([
                'images:id,product_id,original_url,medium_url,thumbnail_url,is_primary,alt_text', 
                'branch' // بدون تحديد أعمدة لتفادي أخطاء أخرى مؤقتاً
            ]);
        }
    ])
    ->approved()
    ->latest()
    ->take(6)
    ->get();

    return view('frontend.home', compact(
        'categories',
        'featuredProducts',
        'featuredStores',
        'activePromotions',
        'heroBanners',
        'sidebarBanners',
        'footerBanners',
        'totalProducts',
        'totalBranches',
        'latestReviews',
        'sectionTitle'
    ));
}
}