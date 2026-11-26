<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeaturedProduct;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class FeaturedProductController extends Controller
{
public function index(
    Request $request,
    \App\Services\ProductOrderStatistics $orderStatistics
) {
    /*
    |--------------------------------------------------------------------------
    | 1. الاستعلام الأساسي والفلاتر
    |--------------------------------------------------------------------------
    */

    $query = FeaturedProduct::with([
        'product.images',
        'branch.user',
        'branch.store',
    ])
        ->when($request->filled('search'), function ($q) use ($request) {
            $q->where('product_id', $request->search);
        })
        ->when($request->filled('type'), function ($q) use ($request) {
            $q->where('type', $request->type);
        })
        ->when($request->filled('is_active'), function ($q) use ($request) {
            $q->where(
                'is_active',
                $request->is_active === '1'
            );
        });

    /*
    |--------------------------------------------------------------------------
    | 2. المنتجات المميزة مع Pagination
    |--------------------------------------------------------------------------
    */

    $featured = (clone $query)
        ->latest('position')
        ->paginate(20)
        ->withQueryString();

    /*
    |--------------------------------------------------------------------------
    | 3. استخراج معرفات المنتجات دون تكرار
    |--------------------------------------------------------------------------
    */

    $featuredProductIds = (clone $query)
        ->reorder()
        ->whereNotNull('product_id')
        ->distinct()
        ->pluck('product_id');

    /*
    |--------------------------------------------------------------------------
    | 4. حساب إحصائيات الطلبات والمبيعات
    |--------------------------------------------------------------------------
    */

    $productOrderStats = $orderStatistics->get(
        $featuredProductIds
    );

    /*
    |--------------------------------------------------------------------------
    | 5. إضافة الإحصائيات إلى سجلات المنتجات المميزة
    |--------------------------------------------------------------------------
    |
    | نضيف الإحصائيات إلى:
    | - FeaturedProduct
    | - Product
    |
    | لدعم استخدام:
    | $item->orders_count
    | $item->product->orders_count
    |
    */

    foreach ($featured as $item) {

        $product = $item->product;

        if (!$product) {

            $item->setAttribute('orders_count', 0);

            $item->setAttribute('delivered_orders_count', 0);

            $item->setAttribute('sold_quantity', 0);

            continue;
        }

        $productStats = $productOrderStats->get($product->id);

        $ordersCount = (int) ($productStats->orders_count ?? 0);

        $deliveredOrdersCount = (int) (
            $productStats->delivered_orders_count ?? 0
        );

        $soldQuantity = (int) (
            $productStats->sold_quantity ?? 0
        );

        // إحصائيات المنتج
        $product->setAttribute(
            'orders_count',
            $ordersCount
        );

        $product->setAttribute(
            'delivered_orders_count',
            $deliveredOrdersCount
        );

        $product->setAttribute(
            'sold_quantity',
            $soldQuantity
        );

        // إحصائيات سجل التمييز
        $item->setAttribute(
            'orders_count',
            $ordersCount
        );

        $item->setAttribute(
            'delivered_orders_count',
            $deliveredOrdersCount
        );

        $item->setAttribute(
            'sold_quantity',
            $soldQuantity
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 6. إحصائيات سجلات التمييز
    |--------------------------------------------------------------------------
    */

    $statsRow = (clone $query)
        ->reorder()
        ->selectRaw("
            COUNT(*) AS total,

            SUM(
                CASE
                    WHEN is_active = 1 THEN 1
                    ELSE 0
                END
            ) AS active,

            SUM(
                CASE
                    WHEN is_active = 0 THEN 1
                    ELSE 0
                END
            ) AS inactive
        ")
        ->first();

    /*
    |--------------------------------------------------------------------------
    | 7. إجمالي المشاهدات
    |--------------------------------------------------------------------------
    |
    | نستخدم معرفات المنتجات دون تكرار.
    | حتى لا تتكرر المشاهدات إذا كان المنتج مميزاً بأكثر من سجل.
    |
    */

    $totalViews = $featuredProductIds->isNotEmpty()
        ? Product::query()
            ->whereIn('id', $featuredProductIds)
            ->sum('views_count')
        : 0;

    /*
    |--------------------------------------------------------------------------
    | 8. إجمالي إحصائيات الطلبات والمبيعات
    |--------------------------------------------------------------------------
    |
    | يتم جمع إحصائيات المنتجات المختلفة فقط.
    |
    | ملاحظة:
    | orders هنا مجموع عدد الطلبات لكل منتج مميز،
    | وليس عدد الطلبات الرئيسية الفريدة على مستوى المنصة.
    |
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
    | 9. مصفوفة الإحصائيات
    |--------------------------------------------------------------------------
    */

    $stats = [
        'total' => (int) ($statsRow->total ?? 0),

        'active' => (int) ($statsRow->active ?? 0),

        'inactive' => (int) ($statsRow->inactive ?? 0),

        'views' => (int) $totalViews,

        'orders' => $totalOrders,

        'delivered_orders' => $totalDeliveredOrders,

        'sold_quantity' => $totalSoldQuantity,
    ];

    /*
    |--------------------------------------------------------------------------
    | 10. مخطط أنواع التمييز
    |--------------------------------------------------------------------------
    */

    $typeLabels = [
        'admin_featured' => 'إداري',
        'branch_paid' => 'مدفوع',
        'campaign' => 'حملة',
    ];

    $typeChartData = (clone $query)
        ->reorder()
        ->selectRaw('type, COUNT(*) AS count')
        ->groupBy('type')
        ->get()
        ->map(function ($item) use ($typeLabels) {

            return [
                'name' => $typeLabels[$item->type] ?? $item->type,

                'value' => (int) $item->count,
            ];

        })
        ->toArray();

    /*
    |--------------------------------------------------------------------------
    | 11. جلب المنتجات المختلفة للمخططات
    |--------------------------------------------------------------------------
    |
    | لا نجلب سجلات FeaturedProduct المتكررة.
    | بل نجلب المنتجات نفسها مرة واحدة.
    |
    */

    $chartProducts = $featuredProductIds->isNotEmpty()
        ? Product::query()
            ->whereIn('id', $featuredProductIds)
            ->get([
                'id',
                'name',
                'views_count',
            ])
        : collect();

    /*
    |--------------------------------------------------------------------------
    | 12. تجهيز بيانات المنتجات للمخططات
    |--------------------------------------------------------------------------
    */

    $chartProducts = $chartProducts
        ->map(function ($product) use ($productOrderStats) {

            $productStats = $productOrderStats->get($product->id);

            $product->orders_count = (int) (
                $productStats->orders_count ?? 0
            );

            $product->delivered_orders_count = (int) (
                $productStats->delivered_orders_count ?? 0
            );

            $product->sold_quantity = (int) (
                $productStats->sold_quantity ?? 0
            );

            return $product;

        });

    /*
    |--------------------------------------------------------------------------
    | 13. أعلى 5 منتجات من حيث المشاهدات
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
    | 14. أعلى 5 منتجات من حيث عدد الطلبات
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
    | 15. أعلى 5 منتجات من حيث الكمية المباعة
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
    | 16. تجميع بيانات المخططات
    |--------------------------------------------------------------------------
    */

    $chartData = [

        // توزيع أنواع التمييز
        'type' => $typeChartData,

        // أعلى المنتجات مشاهدة
        'views' => $viewsChartData,

        // أعلى المنتجات من حيث الطلبات
        'orders' => $ordersChartData,

        // أعلى المنتجات من حيث الكميات المباعة
        'sold_quantity' => $soldQuantityChartData,

    ];

    /*
    |--------------------------------------------------------------------------
    | 17. استجابة AJAX
    |--------------------------------------------------------------------------
    */

    if ($request->ajax() || $request->expectsJson()) {

        return response()->json([

            'html' => view(
                'admin.featured-products._table',
                compact('featured')
            )->render(),

            'stats' => $stats,

            'chartData' => $chartData,

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 18. عرض الصفحة
    |--------------------------------------------------------------------------
    */

    return view(
        'admin.featured-products.index',
        compact(
            'featured',
            'stats',
            'chartData'
        )
    );
}
public function destroy(Request $request, FeaturedProduct $featuredProduct)
{
    try {
        $featuredProduct->delete();
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'تم إلغاء التمييز بنجاح']);
        }
        return back()->with('success', 'تم إلغاء التمييز');
    } catch (\Exception $e) {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()], 422);
        }
        return back()->with('error', 'حدث خطأ: ' . $e->getMessage());
    }
}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'featured_label' => 'nullable|string|max:50',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if ($product->status !== 'active') {
            return back()
                ->withInput()
                ->with('error', 'لا يمكن تمييز منتج غير نشط');
        }

        try {
            FeaturedProduct::create([
                'product_id' => $product->id,
                'branch_id' => $product->branch_id,
                'type' => 'admin_featured',
                'featured_label' => $validated['featured_label'] ?? null,
                'starts_at' => isset($validated['starts_at'])
                    ? Carbon::parse($validated['starts_at'])
                    : null,
                'expires_at' => isset($validated['expires_at'])
                    ? Carbon::parse($validated['expires_at'])
                    : null,
                'position' => $validated['position'] ?? 0,
                'is_active' => $request->boolean('is_active', true),
                'created_by' => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error storing featured product', [
                'message' => $e->getMessage(),
                'product_id' => $product->id,
            ]);

            return back()
                ->withInput()
                ->with('error', 'حدث خطأ أثناء حفظ المنتج المميز.');
        }

        return back()->with('success', 'تم تمييز المنتج بنجاح');
    }

    public function edit(FeaturedProduct $featuredProduct): JsonResponse
    {
        $product = $featuredProduct->product;

        if (!$product) {
            return response()->json([
                'message' => 'المنتج المرتبط بهذا السجل غير موجود.',
            ], 404);
        }

        return response()->json([
            'id' => $featuredProduct->id,
            'product_id' => $product->id,
            'featured_label' => $featuredProduct->featured_label,
            'starts_at' => $featuredProduct->starts_at
                ? $featuredProduct->starts_at->format('Y-m-d\TH:i')
                : null,
            'expires_at' => $featuredProduct->expires_at
                ? $featuredProduct->expires_at->format('Y-m-d\TH:i')
                : null,
            'position' => $featuredProduct->position,
            'is_active' => (bool) $featuredProduct->is_active,
        ]);
    }

    public function update(
        Request $request,
        FeaturedProduct $featuredProduct
    ): RedirectResponse {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'featured_label' => 'nullable|string|max:50',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if ($product->status !== 'active') {
            return back()
                ->withInput()
                ->with('error', 'لا يمكن ربط التمييز بمنتج غير نشط');
        }

        try {
            $featuredProduct->update([
                'product_id' => $product->id,
                'branch_id' => $product->branch_id,
                'featured_label' => $validated['featured_label'] ?? null,
                'starts_at' => isset($validated['starts_at'])
                    ? Carbon::parse($validated['starts_at'])
                    : null,
                'expires_at' => isset($validated['expires_at'])
                    ? Carbon::parse($validated['expires_at'])
                    : null,
                'position' => $validated['position'] ?? 0,
                'is_active' => $request->boolean('is_active'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error updating featured product', [
                'message' => $e->getMessage(),
                'featured_product_id' => $featuredProduct->id,
            ]);

            return back()
                ->withInput()
                ->with('error', 'حدث خطأ أثناء تحديث المنتج المميز.');
        }

        return back()->with('success', 'تم تحديث المنتج المميز بنجاح');
    }

}