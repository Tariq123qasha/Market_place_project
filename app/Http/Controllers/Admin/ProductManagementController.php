<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Branch;
class ProductManagementController extends Controller
{
    public function __construct(
        protected ProductService $productService
    ) {}

  public function index(
    Request $request,
    \App\Services\ProductOrderStatistics $orderStatistics
) {
    /*
    |--------------------------------------------------------------------------
    | 1. الاستعلام الأساسي والفلاتر
    |--------------------------------------------------------------------------
    */

    $query = Product::with([
        'branch.user',
        'category',
    ])

        // فلتر الحالة
        ->when($request->filled('status'), function ($q) use ($request) {
            $q->where('status', $request->status);
        })

        // فلتر الفرع
        ->when($request->filled('branch_id'), function ($q) use ($request) {
            $q->where('branch_id', $request->branch_id);
        })

        // فلتر التصنيف
        ->when($request->filled('category_id'), function ($q) use ($request) {
            $q->where('category_id', $request->category_id);
        })

        /*
        |--------------------------------------------------------------------------
        | فلتر المتغير المحدد من SmartSelect
        |--------------------------------------------------------------------------
        |
        | SmartSelect يبحث في ProductVariant.
        | عند اختيار متغير يرسل variant_id.
        | نعرض المنتج المرتبط بهذا المتغير فقط.
        |
        */

        ->when($request->filled('variant_id'), function ($q) use ($request) {

            $variantId = $request->input('variant_id');

            $q->whereHas('variants', function ($variantQuery) use ($variantId) {

                $variantQuery->where('id', $variantId);

            });

        })

        // البحث النصي العام إن وجد
        ->when($request->filled('search'), function ($q) use ($request) {

            $search = trim($request->search);

            $q->where('name', 'like', '%' . $search . '%');

        });


    /*
    |--------------------------------------------------------------------------
    | 2. المنتجات مع Pagination
    |--------------------------------------------------------------------------
    */

    $products = (clone $query)
        ->latest()
        ->paginate(20)
        ->withQueryString();


    /*
    |--------------------------------------------------------------------------
    | 3. استخراج معرفات المنتجات المطابقة للفلاتر
    |--------------------------------------------------------------------------
    |
    | جميع المنتجات المطابقة للفلاتر، وليس الصفحة الحالية فقط.
    |
    */

    $productIds = (clone $query)
        ->reorder()
        ->pluck('id');


    /*
    |--------------------------------------------------------------------------
    | 4. إحصائيات الطلبات والمبيعات
    |--------------------------------------------------------------------------
    */

    $productOrderStats = $orderStatistics->get($productIds);


    /*
    |--------------------------------------------------------------------------
    | 5. إضافة إحصائيات الطلبات إلى المنتجات المعروضة
    |--------------------------------------------------------------------------
    */

    foreach ($products as $product) {

        $productStats = $productOrderStats->get($product->id);

        $product->setAttribute(
            'orders_count',
            (int) ($productStats->orders_count ?? 0)
        );

        $product->setAttribute(
            'delivered_orders_count',
            (int) ($productStats->delivered_orders_count ?? 0)
        );

        $product->setAttribute(
            'sold_quantity',
            (int) ($productStats->sold_quantity ?? 0)
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 6. إحصائيات المنتجات حسب الحالة
    |--------------------------------------------------------------------------
    */

    $statsRow = (clone $query)
        ->reorder()
        ->selectRaw("
            COUNT(*) AS total,

            SUM(
                CASE
                    WHEN status = 'active' THEN 1
                    ELSE 0
                END
            ) AS active,

            SUM(
                CASE
                    WHEN status = 'pending_review' THEN 1
                    ELSE 0
                END
            ) AS pending,

            SUM(
                CASE
                    WHEN status = 'draft' THEN 1
                    ELSE 0
                END
            ) AS draft
        ")
        ->first();


    /*
    |--------------------------------------------------------------------------
    | 7. إجمالي مشاهدات المنتجات
    |--------------------------------------------------------------------------
    */

    $totalViews = $productIds->isNotEmpty()

        ? Product::query()
            ->whereIn('id', $productIds)
            ->sum('views_count')

        : 0;


    /*
    |--------------------------------------------------------------------------
    | 8. تجميع إحصائيات الطلبات والمبيعات
    |--------------------------------------------------------------------------
    */

    $totalOrders = (int) $productOrderStats->sum(
        'orders_count'
    );

    $totalDeliveredOrders = (int) $productOrderStats->sum(
        'delivered_orders_count'
    );

    $totalSoldQuantity = (int) $productOrderStats->sum(
        'sold_quantity'
    );


    /*
    |--------------------------------------------------------------------------
    | 9. مصفوفة الإحصائيات النهائية
    |--------------------------------------------------------------------------
    */

    $stats = [

        'total' => (int) ($statsRow->total ?? 0),

        'active' => (int) ($statsRow->active ?? 0),

        'pending' => (int) ($statsRow->pending ?? 0),

        'draft' => (int) ($statsRow->draft ?? 0),

        'views' => (int) $totalViews,

        'orders' => $totalOrders,

        'delivered_orders' => $totalDeliveredOrders,

        'sold_quantity' => $totalSoldQuantity,

    ];


    /*
    |--------------------------------------------------------------------------
    | 10. مخطط حالات المنتجات
    |--------------------------------------------------------------------------
    */

    $statusChartData = [

        [
            'name' => 'نشط',
            'value' => $stats['active'],
            'itemStyle' => [
                'color' => '#10b981',
            ],
        ],

        [
            'name' => 'قيد المراجعة',
            'value' => $stats['pending'],
            'itemStyle' => [
                'color' => '#f59e0b',
            ],
        ],

        [
            'name' => 'مسودة',
            'value' => $stats['draft'],
            'itemStyle' => [
                'color' => '#94a3b8',
            ],
        ],

    ];


    /*
    |--------------------------------------------------------------------------
    | 11. أعلى 5 تصنيفات حسب عدد المنتجات
    |--------------------------------------------------------------------------
    */

    $topCategories = (clone $query)
        ->reorder()
        ->selectRaw('category_id, COUNT(*) AS count')
        ->whereNotNull('category_id')
        ->groupBy('category_id')
        ->with('category:id,name')
        ->orderByDesc('count')
        ->take(5)
        ->get()
        ->map(function ($item) {

            return [

                'name' => $item->category?->name ?? 'غير محدد',

                'value' => (int) $item->count,

            ];

        })
        ->toArray();


    /*
    |--------------------------------------------------------------------------
    | 12. جلب بيانات جميع المنتجات للمخططات
    |--------------------------------------------------------------------------
    */

    $chartProducts = $productIds->isNotEmpty()

        ? Product::query()
            ->whereIn('id', $productIds)
            ->get([
                'id',
                'name',
                'views_count',
            ])

        : collect();


    /*
    |--------------------------------------------------------------------------
    | 13. إضافة إحصائيات الطلبات إلى بيانات المخططات
    |--------------------------------------------------------------------------
    */

    $chartProducts = $chartProducts->map(function ($product) use (
        $productOrderStats
    ) {

        $productStats = $productOrderStats->get($product->id);

        $product->setAttribute(
            'orders_count',
            (int) ($productStats->orders_count ?? 0)
        );

        $product->setAttribute(
            'delivered_orders_count',
            (int) ($productStats->delivered_orders_count ?? 0)
        );

        $product->setAttribute(
            'sold_quantity',
            (int) ($productStats->sold_quantity ?? 0)
        );

        return $product;

    });


    /*
    |--------------------------------------------------------------------------
    | 14. أعلى 5 منتجات من حيث المشاهدات
    |--------------------------------------------------------------------------
    */

    $viewsChartData = $chartProducts

        ->sortByDesc('views_count')

        ->take(5)

        ->map(function ($product) {

            return [

                'name' => \Illuminate\Support\Str::limit(
                    $product->name,
                    15
                ),

                'value' => (int) $product->views_count,

            ];

        })

        ->values()
        ->reverse()
        ->values()
        ->toArray();


    /*
    |--------------------------------------------------------------------------
    | 15. أعلى 5 منتجات من حيث عدد الطلبات
    |--------------------------------------------------------------------------
    */

    $ordersChartData = $chartProducts

        ->sortByDesc('orders_count')

        ->take(5)

        ->map(function ($product) {

            return [

                'name' => \Illuminate\Support\Str::limit(
                    $product->name,
                    15
                ),

                'value' => (int) $product->orders_count,

            ];

        })

        ->values()
        ->reverse()
        ->values()
        ->toArray();


    /*
    |--------------------------------------------------------------------------
    | 16. أعلى 5 منتجات من حيث الكمية المباعة
    |--------------------------------------------------------------------------
    */

    $soldQuantityChartData = $chartProducts

        ->sortByDesc('sold_quantity')

        ->take(5)

        ->map(function ($product) {

            return [

                'name' => \Illuminate\Support\Str::limit(
                    $product->name,
                    15
                ),

                'value' => (int) $product->sold_quantity,

            ];

        })

        ->values()
        ->reverse()
        ->values()
        ->toArray();


    /*
    |--------------------------------------------------------------------------
    | 17. تجميع بيانات المخططات
    |--------------------------------------------------------------------------
    */

    $chartData = [

        'status' => $statusChartData,

        'categories' => array_reverse($topCategories),

        'views' => $viewsChartData,

        'orders' => $ordersChartData,

        'sold_quantity' => $soldQuantityChartData,

    ];


    /*
    |--------------------------------------------------------------------------
    | 18. قوائم الفلاتر
    |--------------------------------------------------------------------------
    */

    $searchableBranches = Branch::with('store')

        ->get()

        ->map(function ($branch) {

            return [

                'id' => (string) $branch->id,

                'name' => $branch->store?->name
                    ?? 'فرع #' . $branch->id,

            ];

        })

        ->toArray();


    /*
    |--------------------------------------------------------------------------
    | 19. استجابة AJAX
    |--------------------------------------------------------------------------
    */

    if ($request->ajax() || $request->expectsJson()) {

        return response()->json([

            'html' => view(
                'admin.products._table',
                compact('products')
            )->render(),

            'stats' => $stats,

            'chartData' => $chartData,

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | 20. عرض الصفحة
    |--------------------------------------------------------------------------
    */

    return view(
        'admin.products.index',
        compact(
            'products',
            'stats',
            'chartData',
            'searchableBranches'
        )
    );
}

    /**
     * عرض تفاصيل منتج
     */
    public function show(Product $product): View
{
    // 1. تحميل جميع العلاقات (لمنع N+1)
    $product->load([
        'branch.user', 'branch.store', 
        'category.parent', 
        'brand',
        'images', 
        'variants.optionValues.option', // جلب التنويعات مع خياراتها (مثل: أحمر - مقاس L)
        'attributes.values',            // جلب الخصائص والقيم
        'auditLogs.user',
        'priceHistory.user',            // سجل تغييرات الأسعار
        'reviews.user',                 // التقييمات
        'inventory.warehouse',          // المخزون في المستودعات
    ]);

    // 2. حساب إحصائيات إضافية للمنتج
    $stats = [
        'total_sold'     => $product->total_sold,      // من الـ Accessor
        'current_stock'  => $product->current_stock,   // من الـ Accessor
        'sold_percentage'=> $product->sold_percentage, // من الـ Accessor
        'average_rating' => $product->average_rating,
        'views_count'    => $product->views_count,
    ];

    return view('admin.products.show', compact('product', 'stats'));
}

    /**
     * الموافقة على منتج
     */
    public function approve(Product $product): RedirectResponse
    {
        $this->productService->changeStatus($product, 'active');
        return redirect()->route('admin.products.index')
            ->with('success', 'تم نشر المنتج بنجاح');
    }

    /**
     * رفض منتج
     */
    public function reject(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->productService->changeStatus($product, 'rejected', $request->reason);
        return redirect()->route('admin.products.index')
            ->with('success', 'تم رفض المنتج');
    }
}
