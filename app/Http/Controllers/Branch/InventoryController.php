<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected ProductService $productService,   // ✅ جديد — لاستخدام المتوسط المرجح
    ) {}

        /**
     * عرض المخزون مع الفلاتر والإحصائيات الدقيقة والرسوم البيانية.
     */
    public function index(Request $request): View|JsonResponse
    {
        $branch = auth()->user()->branch;
        $warehouses = $branch->warehouses()->active()->get();

        // 1. تجهيز قائمة البحث (المنتجات الأساسية + المتغيرات)
        $allProducts = Product::where('branch_id', $branch->id)->with('variants')->get();
        $searchableItems = collect();
        foreach ($allProducts as $p) {
            $searchableItems->push(['id' => 'p_' . $p->id, 'name' => $p->name . ' (المنتج الأساسي)']);
            foreach ($p->variants as $v) {
                $searchableItems->push(['id' => 'v_' . $v->id, 'name' => $p->name . ' - ' . ($v->label ?: $v->sku) . ' (متغير)']);
            }
        }

        // 2. استعلام المخزون الأساسي
        $query = Inventory::with(['product.images', 'variant', 'warehouse'])
            ->whereHas('warehouse', fn($q) => $q->where('branch_id', $branch->id));

        // 3. تطبيق الفلاتر
        if ($request->filled('searchable_id')) {
            $val = $request->searchable_id;
            if (str_starts_with($val, 'p_')) {
                $query->where('product_id', substr($val, 2));
            } elseif (str_starts_with($val, 'v_')) {
                $query->where('variant_id', substr($val, 2));
            }
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'in_stock') {
                $query->whereRaw('(quantity - reserved_quantity) > 0');
            } elseif ($request->stock_status === 'low_stock') {
                $query->whereRaw('(quantity - reserved_quantity) <= low_stock_threshold')
                      ->whereRaw('(quantity - reserved_quantity) > 0');
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->whereRaw('(quantity - reserved_quantity) <= 0');
            }
        }

        // 4. حساب الإحصائيات الدقيقة (Global Stats)
        $statsQuery = clone $query;
        $stats = $statsQuery->selectRaw('
            COALESCE(SUM(quantity), 0) as total_qty,
            COALESCE(SUM(reserved_quantity), 0) as total_reserved,
            COALESCE(SUM(quantity - reserved_quantity), 0) as total_available,
            SUM(CASE WHEN (quantity - reserved_quantity) <= 0 THEN 1 ELSE 0 END) as out_of_stock_count,
            SUM(CASE WHEN (quantity - reserved_quantity) > 0 AND (quantity - reserved_quantity) <= low_stock_threshold THEN 1 ELSE 0 END) as low_stock_count
        ')->first();

        $totalQuantity   = (int) $stats->total_qty;
        $totalReserved   = (int) $stats->total_reserved;
        $totalAvailable  = (int) $stats->total_available;
        $lowStockCount   = (int) $stats->low_stock_count;
        $outOfStockCount = (int) $stats->out_of_stock_count;

        // 5. حساب بيانات المخططات (المستودعات الأكثر ازدحاماً)
        // ✅ تصحيح اسم الجدول (ديناميكياً)
        $inventoryTable = (new Inventory)->getTable();
        
        $warehouseStatsQuery = clone $query;
        $warehouseData = $warehouseStatsQuery
            ->join('warehouses', "{$inventoryTable}.warehouse_id", '=', 'warehouses.id')
            ->selectRaw("
                warehouses.name, 
                SUM({$inventoryTable}.quantity) as total, 
                SUM({$inventoryTable}.quantity - {$inventoryTable}.reserved_quantity) as available, 
                SUM({$inventoryTable}.reserved_quantity) as reserved
            ")
            ->groupBy('warehouses.id', 'warehouses.name')
            ->orderByDesc('total')
            ->get();

        $topWarehouses = $warehouseData->take(5);

        // 6. تجهيز بيانات ECharts
        $chartData = [
            'status' => [
                ['value' => $totalAvailable, 'name' => 'متاح', 'itemStyle' => ['color' => '#10b981']],
                ['value' => $totalReserved, 'name' => 'محجوز', 'itemStyle' => ['color' => '#f59e0b']],
                ['value' => $outOfStockCount, 'name' => 'نفد', 'itemStyle' => ['color' => '#f43f5e']]
            ],
            'total_stock' => $totalQuantity,
            'warehouses_compare' => [
                'categories' => $topWarehouses->pluck('name')->reverse()->values()->toArray(),
                'values' => $topWarehouses->pluck('total')->reverse()->values()->toArray()
            ],
            'stacked' => [
                'categories' => $topWarehouses->pluck('name')->reverse()->values()->toArray(),
                'available' => $topWarehouses->pluck('available')->reverse()->values()->toArray(),
                'reserved' => $topWarehouses->pluck('reserved')->reverse()->values()->toArray(),
            ]
        ];

        // 7. جلب البيانات للصفحة الحالية (Pagination)
        $inventory = $query->latest()->paginate(15)->withQueryString();

        // 8. استجابة AJAX
        if ($request->ajax()) {
            return response()->json([
                'html' => view('branch.inventory._table', compact('inventory'))->render(),
                'stats' => [
                    'totalQuantity' => number_format($totalQuantity),
                    'totalReserved' => number_format($totalReserved),
                    'totalAvailable' => number_format($totalAvailable),
                    'lowStockCount' => number_format($lowStockCount),
                ],
                'chartData' => $chartData,
            ]);
        }

        // 9. استجابة العرض العادي (View)
        return view('branch.inventory.index', compact(
            'inventory', 
            'warehouses', 
            'searchableItems', 
            'chartData',
            'totalQuantity',
            'totalReserved',
            'totalAvailable',
            'lowStockCount'
        ));
    }
/**
 * عرض صفحة إضافة مخزون.
 * ✅ نحمّل كل متغيرات الفرع مرة واحدة — البحث عبر datalist الأصلي
 */
public function create(): View
{
    $branch = auth()->user()->branch;

    // ✅ تحميل خفيف — الحقول المطلوبة فقط لتقليل حجم الاستجابة
    $variants = ProductVariant::query()
        ->where('is_active', true)
        ->whereHas('product', fn($p) => $p->where('branch_id', $branch->id))
        ->with([
            'product:id,name,sku,unit,cost_price',
            'optionValues:id,value',
        ])
        ->orderBy('sku')
        ->get(['id', 'product_id', 'sku', 'label', 'quantity', 'cost_price']);

    return view('branch.inventory.create', [
        'warehouses' => $branch->warehouses()->active()->get(),
        'variants'   => $variants,   // ✅ هذا هو المفقود
    ]);
}

    /**
     * ✅ بحث AJAX عن المتغيرات (يستخدمه datalist في صفحة إضافة المخزون).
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

        return response()->json(
            $query->limit($limit)->get()->map(fn($v) => [
                'id'    => $v->id,
                'label' => trim(($v->product->name ?? '') . ' — ' . ($v->optionSummary ?? 'افتراضي') . ' (' . ($v->sku ?? '---') . ')'),
                'sku'   => $v->sku,
                'name'  => $v->product->name ?? '',
                'unit'  => $v->product->unit ?? '',
                'qty'   => (int) $v->quantity,
                'cost'  => (float) ($v->cost_price ?? $v->product->cost_price ?? 0),
            ])
        );
    }

    /**
     * ✅ إضافة مخزون — يدعم صفًا واحدًا أو عدة صفوف (items[])
     * ✅ يحسب المتوسط المرجح تلقائيًا عبر ProductService
     * ✅ يدعم AJAX + fallback تقليدي
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        // ✅ توافق خلفي: variant_id مفرد
        if ($request->filled('variant_id') && ! $request->filled('items')) {
            $request->merge(['items' => [[
                'variant_id' => $request->variant_id,
                'quantity'   => $request->quantity,
                'cost_price' => $request->cost_price,
                'notes'      => $request->notes,
            ]]]);
        }

        $validated = $request->validate([
            'warehouse_id'       => ['required', 'exists:warehouses,id'],
            'notes'              => ['nullable', 'string', 'max:500'],
            'items'              => ['required', 'array', 'min:1', 'max:100'],
            'items.*.variant_id' => ['required', 'exists:product_variants,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes'      => ['nullable', 'string', 'max:255'],
        ], [
            'items.required'              => 'أضف صفًا واحدًا على الأقل',
            'items.*.variant_id.required' => 'اختر المنتج في كل صف',
            'items.*.quantity.required'   => 'أدخل الكمية في كل صف',
            'items.*.quantity.min'        => 'الكمية 1 على الأقل',
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        if ($warehouse->branch_id !== auth()->user()->branch->id) {
            abort(403, 'غير مصرح');
        }

        $added = 0;
        $costUpdated = 0;
        $details = [];

        try {
            DB::transaction(function () use ($warehouse, $validated, &$added, &$costUpdated, &$details) {
                foreach ($validated['items'] as $item) {
                    $variant = ProductVariant::with('product')->findOrFail($item['variant_id']);

                    if ($variant->product->branch_id !== $warehouse->branch_id) {
                        abort(403, "المتغير {$variant->sku} لا يخص هذا الفرع");
                    }

                    $quantity  = (int) $item['quantity'];
                    $costPrice = isset($item['cost_price']) && $item['cost_price'] !== ''
                        ? (float) $item['cost_price']
                        : null;

                    // ✅ الكمية القديمة قبل الإضافة (للمتوسط المرجح)
                    $oldQty = (int) $variant->quantity;

                    // 1) إضافة المخزون
                    $this->inventoryService->addStock($warehouse, $variant, $quantity, [
                        'notes'        => $item['notes'] ?? $validated['notes'] ?? 'توريد مخزون',
                        'cost_price'   => $costPrice,
                        'performed_by' => auth()->id(),
                    ]);

                    $added++;
                    $newCost = null;

                    // 2) المتوسط المرجح — عبر ProductService (بدون تعديل InventoryService)
                    if ($costPrice !== null && $costPrice > 0) {
                        $res = $this->productService->applyWeightedAverageCost(
                            $variant->fresh(),
                            $oldQty,
                            $quantity,
                            $costPrice,
                            'توريد مخزون — متوسط مرجح'
                        );

                        if ($res['changed']) $costUpdated++;
                        $newCost = $res['new'];
                    }

                    $details[] = [
                        'variant_id' => $variant->id,
                        'name'       => $variant->product->name,
                        'new_qty'    => (int) $variant->fresh()->quantity,
                        'new_cost'   => $newCost,
                    ];
                }
            });
        } catch (\Throwable $e) {
            Log::error('Inventory store failed: ' . $e->getMessage(), [
                'branch_id' => auth()->user()->branch->id,
                'trace'     => $e->getTraceAsString(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        $msg = "✅ تمت إضافة {$added} عنصر للمخزون";
        if ($costUpdated > 0) {
            $msg .= " — وتحديث تكلفة {$costUpdated} متغير بالمتوسط المرجح";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => $msg,
                'added'        => $added,
                'cost_updated' => $costUpdated,
                'details'      => $details,
            ]);
        }

        return redirect()->route('branch.inventory.index')->with('success', $msg);
    }

    /**
     * عرض حركات منتج معين عبر جميع المستودعات مع فلاتر وملخص.
     */
    public function productMovements(Request $request, Product $product): View
    {
        $branch = auth()->user()->branch;

        if ($product->branch_id !== $branch->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا المنتج');
        }

        // 0) تحديد المتغير
        $variantId = $request->input('variant_id');
        $variant   = null;

        if ($variantId) {
            $variant = $product->variants()->find($variantId);
            if (!$variant) {
                abort(404, 'المتغير غير موجود');
            }
        }

        // 1) Base Query
        $inventoryQuery = Inventory::where('product_id', $product->id);
        if ($variant) {
            $inventoryQuery->where('variant_id', $variant->id);
        }
        $inventoryIds = $inventoryQuery->pluck('id');

        $baseQuery = InventoryTransaction::whereIn('inventory_id', $inventoryIds);

        if ($request->filled('type')) {
            $baseQuery->where('type', $request->type);
        }
        if ($request->filled('warehouse_id')) {
            $baseQuery->whereHas('inventory', fn($inv) => $inv->where('warehouse_id', $request->warehouse_id));
        }
        if ($request->filled('date_from')) {
            $baseQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $baseQuery->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->where(function ($q) use ($search) {
                $q->where('reference_type', 'like', "%{$search}%")
                  ->orWhere('reference_id', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhere('batch_number', 'like', "%{$search}%");
            });
        }

        // 2) الملخص
        $summary = [
            'total_in'         => (int) (clone $baseQuery)->where('type', 'stock_in')->sum('quantity'),
            'total_out'        => (int) (clone $baseQuery)->where('type', 'stock_out')->sum('quantity'),
            'total_reserve'    => (int) (clone $baseQuery)->where('type', 'reserve')->sum('quantity'),
            'total_release'    => (int) (clone $baseQuery)->where('type', 'release')->sum('quantity'),
            'total_return'     => (int) (clone $baseQuery)->where('type', 'return')->sum('quantity'),
            'total_damage'     => (int) (clone $baseQuery)->where('type', 'damage')->sum('quantity'),
            'total_adjustment' => (int) (clone $baseQuery)->where('type', 'adjustment')->sum('quantity'),
            'total_movements'  => (int) (clone $baseQuery)->count(),
        ];

        // 3) المخزون الحالي
        if ($variant) {
            $currentStock    = (int) $variant->quantity;
            $currentReserved = (int) Inventory::where('variant_id', $variant->id)->sum('reserved_quantity');
        } else {
            $currentStock    = (int) $product->variants()->sum('quantity');
            $currentReserved = (int) Inventory::where('product_id', $product->id)->sum('reserved_quantity');
        }
        $currentAvailable = max(0, $currentStock - $currentReserved);

        // 4) الحركات
        $movements = (clone $baseQuery)
            ->with([
                'inventory.warehouse',
                'inventory.variant',
                'supplier:id,name',
                'performedBy:id,first_name,last_name',
            ])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // 5) بيانات إضافية
        $warehouses = $branch->warehouses()->active()->get();
        $variants   = $product->variants()->get();

        return view('branch.inventory.product-movements', compact(
            'product',
            'variant',
            'variants',
            'movements',
            'summary',
            'warehouses',
            'currentStock',
            'currentReserved',
            'currentAvailable'
        ));
    }

    /**
     * التحقق من أن المخزون يخص الفرع الحالي.
     */
    private function authorizeInventory(Inventory $inventory): void
    {
        $branch = auth()->user()->branch;

        if (!$branch || !$inventory->warehouse || $inventory->warehouse->branch_id !== $branch->id) {
            abort(403, 'غير مصرح لك بالوصول لهذا المخزون');
        }
    }

    /**
     * بحث AJAX سريع للاقتراحات (بحث المنتجات — يُستخدم في مواضع أخرى).
     */
    public function search(Request $request): JsonResponse
    {
        $term = $request->input('q');

        if (strlen($term) < 2) {
            return response()->json([]);
        }

        $branchId = auth()->user()->branch_id;

        $products = Product::where('branch_id', $branchId)
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                      ->orWhere('sku', 'like', "%{$term}%");
            })
            ->take(10)
            ->get(['id', 'name', 'sku']);

        return response()->json($products);
    }
}


