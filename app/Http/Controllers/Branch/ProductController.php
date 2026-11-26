<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;


class ProductController extends Controller
{
    public function __construct(
        protected ProductService $productService
    ) {}

    /**
     * عرض قائمة منتجات الفرع
     */
    /**
 * عرض منتجات الفرع مع الإحصائيات والمخططات والفلاتر.
 */
public function index(
    Request $request,
    \App\Services\ProductOrderStatistics $orderStatistics
): View|\Illuminate\Http\JsonResponse {

    // ═══════════════════════════════════════════════════════════
    // 1. الحصول على الفرع بشكل آمن (معالجة حالتَي hasOne/hasMany)
    // ═══════════════════════════════════════════════════════════
    $userBranch = auth()->user()?->branch;

    // ✅ إذا رجعت Collection (hasMany)، خذ أول عنصر
    if ($userBranch instanceof \Illuminate\Support\Collection) {
        $userBranch = $userBranch->first();
    }

    // ✅ تحقق صارم: يجب أن يكون Branch model حقيقي
    abort_unless(
        $userBranch instanceof \App\Models\Branch && $userBranch->id,
        403,
        'لا يوجد فرع مرتبط بحسابك.'
    );

    $branchId = (int) $userBranch->id;

    // ═══════════════════════════════════════════════════════════
    // 2. الاستعلام الأساسي (تصفية صارمة بالفرع)
    // ═══════════════════════════════════════════════════════════
    $query = Product::query()
        ->where('branch_id', $branchId)          // ← العزل الأساسي
        ->with(['images', 'category'])
        ->withCount('variants')
        ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = trim($request->search);
            if (is_numeric($search)) {
                $q->where('id', (int) $search);
            } else {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku',  'like', "%{$search}%");
                });
            }
        });

    $products   = (clone $query)->latest()->paginate(12)->withQueryString();
    $productIds = (clone $query)->reorder()->pluck('id');

    // ═══════════════════════════════════════════════════════════
    // 3. إحصائيات الطلبات (فردية + إجمالي فريد)
    // ═══════════════════════════════════════════════════════════
    $productOrderStats = $productIds->isNotEmpty()
        ? $orderStatistics->get($productIds)
        : collect();

    foreach ($products as $product) {
        $s = $productOrderStats->get($product->id);
        $product->setAttribute('orders_count',           (int) ($s->orders_count ?? 0));
        $product->setAttribute('delivered_orders_count', (int) ($s->delivered_orders_count ?? 0));
        $product->setAttribute('sold_quantity',          (int) ($s->sold_quantity ?? 0));
    }

    // ═══════════════════════════════════════════════════════════
    // 4. الإحصائيات الإجمالية (باستخدام العدّ الفريد)
    // ═══════════════════════════════════════════════════════════
    $statsRow = Product::query()
        ->where('branch_id', $branchId)
        ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = trim($request->search);
            if (is_numeric($search)) {
                $q->where('id', (int) $search);
            } else {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku',  'like', "%{$search}%");
                });
            }
        })
        ->selectRaw("
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active,
            COALESCE(SUM(CASE WHEN status = 'pending_review' THEN 1 ELSE 0 END), 0) AS pending,
            COALESCE(SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END), 0) AS draft,
            COALESCE(SUM(views_count), 0) AS total_views
        ")
        ->first();

    // ✅ استخدام العدّ الفريد (وليس مجموع per-product)
    $uniqueOrdersCount           = $orderStatistics->getUniqueOrdersCount($productIds);
    $uniqueDeliveredOrdersCount  = $orderStatistics->getUniqueDeliveredOrdersCount($productIds);
    $totalSoldQuantity           = (int) $productOrderStats->sum('sold_quantity'); // الجمع هنا صحيح

    $stats = [
        'total'            => (int) ($statsRow->total ?? 0),
        'active'           => (int) ($statsRow->active ?? 0),
        'pending'          => (int) ($statsRow->pending ?? 0),
        'draft'            => (int) ($statsRow->draft ?? 0),
        'views'            => (int) ($statsRow->total_views ?? 0),
        'orders'           => $uniqueOrdersCount,          // ← العدد الفريد
        'delivered_orders' => $uniqueDeliveredOrdersCount, // ← العدد الفريد
        'sold_quantity'    => $totalSoldQuantity,
    ];

    // ═══════════════════════════════════════════════════════════
    // 5. المخططات
    // ═══════════════════════════════════════════════════════════
    $statusChartData = [
        ['name' => 'نشط',          'value' => $stats['active'],  'itemStyle' => ['color' => '#10b981']],
        ['name' => 'قيد المراجعة', 'value' => $stats['pending'], 'itemStyle' => ['color' => '#f59e0b']],
        ['name' => 'مسودة',        'value' => $stats['draft'],   'itemStyle' => ['color' => '#94a3b8']],
    ];

    $topCategories = Product::query()
        ->where('products.branch_id', $branchId)
        ->when($request->filled('status'), fn($q) => $q->where('products.status', $request->status))
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = trim($request->search);
            if (is_numeric($search)) {
                $q->where('products.id', (int) $search);
            } else {
                $q->where(function ($sub) use ($search) {
                    $sub->where('products.name', 'like', "%{$search}%")
                        ->orWhere('products.sku',  'like', "%{$search}%");
                });
            }
        })
        ->join('categories', 'categories.id', '=', 'products.category_id')
        ->selectRaw('categories.name AS name, COUNT(products.id) AS value')
        ->groupBy('categories.id', 'categories.name')
        ->orderByDesc('value')
        ->limit(5)
        ->get()
        ->map(fn($item) => ['name' => $item->name, 'value' => (int) $item->value])
        ->toArray();

    $chartProducts = $productIds->isNotEmpty()
        ? Product::where('branch_id', $branchId)
            ->whereIn('id', $productIds)
            ->get(['id', 'name', 'views_count'])
            ->map(function ($p) use ($productOrderStats) {
                $s = $productOrderStats->get($p->id);
                $p->setAttribute('orders_count',  (int) ($s->orders_count ?? 0));
                $p->setAttribute('sold_quantity', (int) ($s->sold_quantity ?? 0));
                return $p;
            })
        : collect();

    $viewsChartData = $chartProducts->sortByDesc('views_count')->take(5)
        ->map(fn($p) => ['name' => \Illuminate\Support\Str::limit($p->name, 15), 'value' => (int) $p->views_count])
        ->values()->reverse()->values()->toArray();

    $ordersChartData = $chartProducts->sortByDesc('orders_count')->take(5)
        ->map(fn($p) => ['name' => \Illuminate\Support\Str::limit($p->name, 15), 'value' => (int) $p->orders_count])
        ->values()->reverse()->values()->toArray();

    $soldQuantityChartData = $chartProducts->sortByDesc('sold_quantity')->take(5)
        ->map(fn($p) => ['name' => \Illuminate\Support\Str::limit($p->name, 15), 'value' => (int) $p->sold_quantity])
        ->values()->reverse()->values()->toArray();

    $chartData = [
        'status'        => $statusChartData,
        'categories'    => array_reverse($topCategories),
        'views'         => $viewsChartData,
        'orders'        => $ordersChartData,
        'sold_quantity' => $soldQuantityChartData,
    ];

    // ═══════════════════════════════════════════════════════════
    // 6. استجابة AJAX
    // ═══════════════════════════════════════════════════════════
    if ($request->ajax() || $request->expectsJson()) {
        return response()->json([
            'html'        => view('branch.products._table', compact('products'))->render(),
            'stats'       => $stats,
            'chartData'   => $chartData,
            'currentPage' => $products->currentPage(),
            'lastPage'    => $products->lastPage(),
            'total'       => $products->total(),
        ]);
    }

    return view('branch.products.index', [
        'products'   => $products,
        'stats'      => $stats,
        'chartData'  => $chartData,
        'branch'     => $userBranch, // ← مهم للـ View
        'branchId'   => $branchId,
    ]);
}

    /**
     * عرض صفحة إنشاء منتج
     */
public function create(): View
{
    $categories = Category::with('attributes.values')
        ->where('is_active', true)
        ->get();
    $brands = Brand::where('is_active', true)->get();
    $libraryOptions = \App\Models\ProductOption::whereNull('product_id')->with('values')->get();
    $categoriesWithAttrs = $categories->map(function ($cat) {
        return [
            'id' => (int) $cat->id,
            'name' => $cat->name,
            'attributes' => $cat->attributes->map(function ($attr) {
                return [
                    'id' => (int) $attr->id,
                    'name' => $attr->name,
                    'type' => $attr->type,
                    'is_required' => (bool) $attr->is_required,
                    'values' => $attr->values->map(function ($val) {
                        return [
                            'id' => (int) $val->id,
                            'value' => $val->value,
                            'color_hex' => $val->color_hex,
                        ];
                    })->toArray(),
                ];
            })->toArray(),
        ];
    })->toArray();

    return view('branch.products.create', compact('categories', 'brands', 'categoriesWithAttrs', 'libraryOptions'));
}

    /**
     * حفظ منتج جديد
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
    // dd($request->all());
        try {
            $product = $this->productService->create(auth()->user()->branch, $request->validated());
            return redirect()->route('branch.products.index')
                ->with('success', 'تم إنشاء المنتج بنجاح');
        } catch (\Exception $e) {
            Log::error('فشل إنشاء المنتج: ' . $e->getMessage(), [
                'branch_id' => auth()->user()->branch->id,
                'data' => $request->except(['images']),
                'trace' => $e->getTraceAsString()
            ]);

            return back()->withInput()
                ->with('error', $e->getMessage() ?: 'حدث خطأ غير معروف أثناء حفظ المنتج');
        }
    }

    /**
     * عرض صفحة تعديل منتج
     */
    public function edit(Product $product): View
{
    if ($product->branch_id !== auth()->user()->branch->id) {
        abort(403);
    }

    // تحميل العلاقات الكاملة للمتغيرات والخيارات والصور والخصائص
    $product->load([
        'variants.optionValues.option',
        'options.values',
        'images',
        'attributeValues.attribute',
        'attributeValues.attributeValue',
    ]);

    // جلب التصنيفات مع خصائصها وقيمها
    $categories = Category::with('attributes.values')
        ->where('is_active', true)
        ->get();
            $libraryOptions = \App\Models\ProductOption::whereNull('product_id')->with('values')->get();

    // تجهيز نسخة نظيفة من التصنيفات مع سماتها وقيمها لتمريرها إلى Alpine.js
    $categoriesWithAttrs = $categories->map(function ($cat) {
        return [
            'id' => (int) $cat->id,
            'name' => $cat->name,
            'attributes' => $cat->attributes->map(function ($attr) {
                return [
                    'id' => (int) $attr->id,
                    'name' => $attr->name,
                    'type' => $attr->type,
                    'is_required' => (bool) $attr->is_required,
                    'values' => $attr->values->map(function ($val) {
                        return [
                            'id' => (int) $val->id,
                            'value' => $val->value,
                            'color_hex' => $val->color_hex,
                        ];
                    })->toArray(),
                ];
            })->toArray(),
        ];
    })->toArray();

    $brands = Brand::where('is_active', true)->get();

    return view('branch.products.edit', compact('product', 'categories', 'brands', 'categoriesWithAttrs', 'libraryOptions'));
}

    /**
     * تحديث منتج
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
    // dd($request->all());
      
        if ($product->branch_id !== auth()->user()->branch->id) {
            abort(403);
        }

        try {
            $product = $this->productService->update($product, $request->validated());
            return redirect()->route('branch.products.index')
                ->with('success', 'تم تحديث المنتج بنجاح');
        } catch (\Exception $e) {
            Log::error('فشل تحديث المنتج: ' . $e->getMessage(), [
                'product_id' => $product->id,
                'data' => $request->except(['images']),
                'trace' => $e->getTraceAsString()
            ]);

            return back()->withInput()
                ->with('error', $e->getMessage() ?: 'حدث خطأ غير معروف أثناء تحديث المنتج');
        }
    }

    /**
     * حذف منتج
     */
    public function destroy(Product $product)
{
    // 1. التحقق من الصلاحية
    if ($product->branch_id !== auth()->user()->branch->id) {
        return request()->wantsJson()
            ? response()->json(['success' => false, 'message' => 'غير مصرح لك بحذف هذا المنتج'], 403)
            : abort(403);
    }

    // 2. التحقق من وجود حركات مخزنية لأي متغير
    // نبحث في جدول حركات المخزون (InventoryTransaction) المرتبط بمخزون هذا المنتج
    $hasMovements = \App\Models\InventoryTransaction::whereHas('inventory', function ($query) use ($product) {
        $query->where('product_id', $product->id);
    })->exists();

    if ($hasMovements) {
        $message = 'لا يمكن حذف المنتج لوجود حركات مخزنية مسجلة على أحد متغيراته.';
        return request()->wantsJson()
            ? response()->json(['success' => false, 'message' => $message], 422)
            : back()->with('error', $message);
    }

    // 3. محاولة الحذف
    try {
        $this->productService->delete($product);
        
        return request()->wantsJson()
            ? response()->json(['success' => true, 'message' => 'تم حذف المنتج بنجاح'])
            : redirect()->route('branch.products.index')->with('success', 'تم حذف المنتج بنجاح');
            
    } catch (\Exception $e) {
        Log::error('فشل حذف المنتج: ' . $e->getMessage(), ['product_id' => $product->id]);
        $message = $e->getMessage() ?: 'حدث خطأ أثناء حذف المنتج.';

        return request()->wantsJson()
            ? response()->json(['success' => false, 'message' => $message], 500)
            : back()->with('error', $message);
    }
}
  public function show(Product $product): View
{
    if ($product->branch_id !== auth()->user()->branch->id) {
        abort(403);
    }

    // ═══ تحميل شامل للعلاقات (بدون N+1) ═══
    $product->load([
        'images',
        'variants.optionValues.option',
        'options.values',
        'attributeValues.attribute',
        'attributeValues.attributeValue',
        'category.parent',
        'brand',
        'inventory.warehouse',
        'inventory.variant',
        'auditLogs' => fn($q) => $q->with('user:id,first_name,last_name')->latest()->limit(15),
        'priceHistory' => fn($q) => $q->with('user:id,first_name,last_name')->latest()->limit(10),
        'reviews' => fn($q) => $q->with('user:id,first_name,last_name')->latest()->limit(5),
        'ratingSummary',
        'orderItems' => fn($q) => $q
            ->with(['subOrder:id,sub_order_number,status,created_at,branch_id', 'order:id,order_number,status,created_at'])
            ->latest()
            ->limit(5),
    ]);

    // ═══ إحصائيات شاملة ═══
    $stats = [
        'variants_count'   => $product->variants->count(),
        'total_stock'      => (int) $product->variants->sum('quantity'),
        'available_stock'  => (int) $product->variants->where('is_active', true)->sum('quantity'),
        'reserved_stock'   => (int) $product->inventory->sum('reserved_quantity'),
        'price_min'        => $product->variants->min('price') ?? $product->price,
        'price_max'        => $product->variants->max('price') ?? $product->price,
        'views_count'      => (int) $product->views_count,
        'sales_count'      => (int) $product->sales_count,
        'total_sold'       => $product->total_sold,       // Accessor
        'current_stock'    => $product->current_stock,    // Accessor
        'total_incoming'   => $product->total_incoming,   // Accessor
        'sold_percentage'  => $product->sold_percentage,  // Accessor
        'average_rating'   => (float) ($product->average_rating ?? 0),
        'total_reviews'    => (int) $product->total_reviews,
        'out_of_stock'     => (int) $product->variants->sum('quantity') <= 0,
        'low_stock'        => (int) $product->variants->sum('quantity') > 0 && (int) $product->variants->sum('quantity') < 10,
        'discount_pct'     => $product->discount_percentage,
        'profit_margin'    => $product->cost_price > 0
            ? round((($product->price - $product->cost_price) / $product->price) * 100, 1)
            : null,
    ];

    return view('branch.products.show', compact('product', 'stats'));
}
// ═══════════════════════════════════════════════════════════════
// 💰 إدارة الأسعار
// ═══════════════════════════════════════════════════════════════

public function pricing(Request $request): View
{
    $branch = auth()->user()->branch;

    $products = $this->productService
        ->pricingQuery($branch, $request->only(['search', 'category_id', 'status']))
        ->paginate(30)
        ->withQueryString();

    return view('branch.products.pricing', [
        'products'   => $products,
        'categories' => Category::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        'filters'    => $request->only(['search', 'category_id', 'status']),
    ]);
}

public function pricingRows(Request $request): JsonResponse
{
    $branch = auth()->user()->branch;

    $products = $this->productService
        ->pricingQuery($branch, $request->only(['search', 'category_id', 'status']))
        ->paginate(30)
        ->withQueryString();

    return response()->json([
        'html'  => view('branch.products._pricing-table-body', compact('products'))->render(),
        'pager' => view('branch.products._pricing-pager', compact('products'))->render(),
        'count' => $products->total(),
    ]);
}

public function pricingPreview(Request $request): JsonResponse
{
    $validated = $request->validate([
        'product_ids'   => ['required', 'array', 'min:1', 'max:500'],
        'product_ids.*' => ['integer'],
        'target'        => ['required', 'in:product,variant,auto'],
        'field'         => ['required', 'in:cost_price,price,compare_at_price,wholesale_price'],
        'action'        => ['required', 'in:set,increase_pct,decrease_pct,increase_amt,decrease_amt'],
        'value'         => ['required', 'numeric', 'min:0'],
    ]);

    $branch = auth()->user()->branch;

    $products = Product::where('branch_id', $branch->id)
        ->whereIn('id', $validated['product_ids'])
        ->with('variants')
        ->get();

    $rows = [];
    foreach ($products as $p) {
        $useVariants = $validated['target'] === 'variant'
            || ($validated['target'] === 'auto' && $p->variants->isNotEmpty());

        if ($useVariants && $p->variants->isNotEmpty()) {
            foreach ($p->variants as $var) {
                $old = (float) ($var->{$validated['field']} ?? 0);
                $new = $this->productService->calculateNewPrice($old, $validated['action'], (float) $validated['value']);
                if (abs($new - $old) < 0.01) continue;
                $rows[] = [
                    'product_id' => $p->id,
                    'variant_id' => $var->id,
                    'product'    => $p->name,
                    'variant'    => $var->label,
                    'old'        => $old,
                    'new'        => $new,
                    'diff'       => round($new - $old, 2),
                ];
            }
        } else {
            $old = (float) ($p->{$validated['field']} ?? 0);
            $new = $this->productService->calculateNewPrice($old, $validated['action'], (float) $validated['value']);
            if (abs($new - $old) < 0.01) continue;
            $rows[] = [
                'product_id' => $p->id,
                'variant_id' => null,
                'product'    => $p->name,
                'variant'    => null,
                'old'        => $old,
                'new'        => $new,
                'diff'       => round($new - $old, 2),
            ];
        }
    }

    return response()->json(['rows' => $rows, 'count' => count($rows)]);
}

public function pricingBulkUpdate(Request $request): JsonResponse
{
    $validated = $request->validate([
        'product_ids'   => ['required', 'array', 'min:1', 'max:500'],
        'product_ids.*' => ['integer'],
        'target'        => ['required', 'in:product,variant,auto'],
        'field'         => ['required', 'in:cost_price,price,compare_at_price,wholesale_price'],
        'action'        => ['required', 'in:set,increase_pct,decrease_pct,increase_amt,decrease_amt'],
        'value'         => ['required', 'numeric', 'min:0'],
        'reason'        => ['nullable', 'string', 'max:500'],
    ]);

    $branch = auth()->user()->branch;

    $owned = Product::where('branch_id', $branch->id)
        ->whereIn('id', $validated['product_ids'])->count();

    if ($owned !== count($validated['product_ids'])) {
        return response()->json(['success' => false, 'message' => 'بعض المنتجات لا تخص هذا الفرع'], 403);
    }

    $changes = $this->productService->bulkUpdatePrices($branch, $validated);

    return response()->json([
        'success'       => true,
        'message'       => 'تم تحديث ' . count($changes) . ' سعر بنجاح',
        'updated_count' => count($changes),
        'changes'       => $changes,
    ]);
}

/**
 * ✅ بحث AJAX عن المتغيرات (يستخدمه datalist في صفحة المخزون)
 */
public function searchVariants(Request $request): JsonResponse
{
    $branch = auth()->user()->branch;
    $q = trim((string) $request->input('q', ''));
    $limit = min(50, max(10, (int) $request->input('limit', 25)));

    $query = ProductVariant::query()
        ->where('is_active', true)
        ->whereHas('product', fn($p) => $p->where('branch_id', $branch->id))
        ->with(['product:id,name,sku,unit,cost_price', 'optionValues:id,value']);

    if ($q !== '') {
        $query->where(function ($sub) use ($q) {
            $sub->where('sku', 'like', "%{$q}%")
                ->orWhere('barcode', 'like', "%{$q}%")
                ->orWhereHas('product', fn($p) => $p->where('name', 'like', "%{$q}%")
                                                   ->orWhere('sku', 'like', "%{$q}%"));
        });
    }

    $variants = $query->limit($limit)->get();

    return response()->json($variants->map(fn($v) => [
        'id'    => $v->id,
        'label' => trim(($v->product->name ?? '') . ' — ' . ($v->optionSummary ?? 'افتراضي') . ' (' . ($v->sku ?? '---') . ')'),
        'sku'   => $v->sku,
        'name'  => $v->product->name ?? '',
        'unit'  => $v->product->unit ?? '',
        'qty'   => (int) $v->quantity,
        'cost'  => (float) ($v->cost_price ?? $v->product->cost_price ?? 0),
    ]));
}
/**
 * ✅ حفظ مجمّع — يقبل تعديلات متعددة (كل صف بقيمته) ويحفظها في ضغطة واحدة
 */
public function pricingBatchSave(Request $request): JsonResponse
{
    $validated = $request->validate([
        'items'                => ['required', 'array', 'min:1', 'max:500'],
        'items.*.product_id'   => ['required', 'integer'],
        'items.*.variant_id'   => ['nullable', 'integer'],
        'items.*.field'        => ['required', 'in:cost_price,price,compare_at_price,wholesale_price'],
        'items.*.new_value'    => ['required', 'numeric', 'min:0'],
        'reason'               => ['nullable', 'string', 'max:500'],
    ]);

    $branch = auth()->user()->branch;

    $productIds = collect($validated['items'])->pluck('product_id')->unique()->values();
    $owned = Product::where('branch_id', $branch->id)->whereIn('id', $productIds)->count();

    if ($owned !== $productIds->count()) {
        return response()->json(['success' => false, 'message' => 'بعض المنتجات لا تخص هذا الفرع'], 403);
    }

    $changes = [];

    DB::transaction(function () use ($validated, $branch, &$changes) {
        foreach ($validated['items'] as $item) {
            $product = Product::where('branch_id', $branch->id)->find($item['product_id']);
            if (! $product) continue;

            $variant = ! empty($item['variant_id'])
                ? ProductVariant::where('product_id', $product->id)->find($item['variant_id'])
                : null;

            $oldValue = (float) (($variant ?? $product)->{$item['field']} ?? 0);
            $newValue = (float) $item['new_value'];

            if (abs($newValue - $oldValue) < 0.01) continue;

            if ($this->productService->updatePriceField(
                $product, $variant, $item['field'],
                $oldValue, $newValue,
                $validated['reason'] ?? 'تعديل جماعي (حفظ واحد)',
                'manual'
            )) {
                $changes[] = [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'field'      => $item['field'],
                    'old'        => $oldValue,
                    'new'        => $newValue,
                ];
            }
        }
    });

    $count = count($changes);

    return response()->json([
        'success'       => true,
        'message'       => $count > 0
            ? "✅ تم حفظ {$count} تعديل بنجاح"
            : 'لا توجد تغييرات',
        'updated_count' => $count,
        'changes'       => $changes,
    ]);
}
}