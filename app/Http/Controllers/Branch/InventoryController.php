<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * عرض المخزون مع فلاتر وبحث.
     */
    public function index(Request $request): View
    {
        $branch = auth()->user()->branch;
        $warehouses = $branch->warehouses()->active()->get();

        $query = Inventory::with(['product.images', 'variant', 'warehouse'])
            ->whereHas('warehouse', fn($q) => $q->where('branch_id', $branch->id));

        // فلترة حسب المستودع
        if ($request->warehouse_id) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        // بحث بالاسم أو SKU
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('product', function ($p) use ($request) {
                    $p->where('name', 'like', "%{$request->search}%")
                      ->orWhere('sku', 'like', "%{$request->search}%");
                })->orWhereHas('variant', function ($v) use ($request) {
                    $v->where('sku', 'like', "%{$request->search}%");
                });
            });
        }

        // فلترة حسب حالة المخزون
        if ($request->stock_status) {
            if ($request->stock_status === 'in_stock') {
                $query->whereRaw('(quantity - reserved_quantity) > 0');
            } elseif ($request->stock_status === 'low_stock') {
                $query->whereRaw('(quantity - reserved_quantity) <= low_stock_threshold')
                      ->whereRaw('(quantity - reserved_quantity) > 0');
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->whereRaw('(quantity - reserved_quantity) <= 0');
            }
        }

        $inventory = $query->latest()->paginate(20);

        return view('branch.inventory.index', compact('inventory', 'warehouses'));
    }

    /**
     * عرض صفحة إضافة مخزون (توريد يدوي مباشر).
     */
    public function create(): View
    {
        $branch = auth()->user()->branch;
        $warehouses = $branch->warehouses()->active()->get();
        $variants = ProductVariant::whereHas('product', fn($q) => $q->where('branch_id', $branch->id))
            ->with('product')
            ->get();

        return view('branch.inventory.create', compact('warehouses', 'variants'));
    }

    /**
     * إضافة مخزون مباشرة (بدون مورد).
     */
  public function store(Request $request): RedirectResponse
{
    $request->validate([
        'warehouse_id' => ['required', 'exists:warehouses,id'],
        'variant_id'   => ['required', 'exists:product_variants,id'],
        'quantity'     => ['required', 'integer', 'min:1'],
        'cost_price'   => ['nullable', 'numeric', 'min:0'],
        'notes'        => ['nullable', 'string', 'max:255'],
    ]);

    $warehouse = Warehouse::findOrFail($request->warehouse_id);
    $variant   = ProductVariant::findOrFail($request->variant_id);

    if ($warehouse->branch_id !== auth()->user()->branch->id) {
        abort(403);
    }

    DB::transaction(function () use ($warehouse, $variant, $request) {
        // إضافة المخزون
        $this->inventoryService->addStock($warehouse, $variant, $request->quantity, [
            'notes'        => $request->notes ?? 'إضافة يدوية',
            'performed_by' => auth()->id(),
        ]);

        // تحديث سعر التكلفة إن وُجد
        if ($request->filled('cost_price')) {
            // تحديث على مستوى المتغير إذا كان الجدول يدعمه
            if (Schema::hasColumn('product_variants', 'cost_price')) {
                $variant->update(['cost_price' => $request->cost_price]);
            }

            // تحديث المنتج الأساسي
            $variant->product->update(['cost_price' => $request->cost_price]);
        }
    });

    return redirect()->route('branch.inventory.index')
        ->with('success', 'تمت إضافة المخزون وتحديث سعر التكلفة بنجاح');
}

    /**
     * عرض حركات منتج معين عبر جميع المستودعات مع فلاتر وملخص.
     */
  /**
 * ✅ عرض حركات منتج معين عبر جميع المستودعات
 *
 * - الملخص من استعلام كامل (بدون pagination)
 * - يعرض المخزون الحالي والمحجوز
 */
public function productMovements(Request $request, Product $product): View
{
    $branch = auth()->user()->branch;

    if ($product->branch_id !== $branch->id) {
        abort(403, 'غير مصرح لك بالوصول لهذا المنتج');
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ 0) تحديد المتغير (إذا مرّره المستخدم)
    // ═══════════════════════════════════════════════════════════
    $variantId = $request->input('variant_id');
    $variant   = null;

    if ($variantId) {
        $variant = $product->variants()->find($variantId);

        if (!$variant) {
            abort(404, 'المتغير غير موجود');
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 1) Base Query — مع فلترة بالمتغير إن وُجد
    // ═══════════════════════════════════════════════════════════
    $inventoryQuery = Inventory::where('product_id', $product->id);

    // ✅ إذا محدد variant → فلترة
    if ($variant) {
        $inventoryQuery->where('variant_id', $variant->id);
    }

    $inventoryIds = $inventoryQuery->pluck('id');

    $baseQuery = InventoryTransaction::whereIn('inventory_id', $inventoryIds);

    // ✅ الفلاتر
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

    // ═══════════════════════════════════════════════════════════
    // 2) الملخص
    // ═══════════════════════════════════════════════════════════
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

    // ═══════════════════════════════════════════════════════════
    // 3) ✅ المخزون الحالي — المتغير المحدد أو كل المنتج
    // ═══════════════════════════════════════════════════════════
    if ($variant) {
        // ✅ متغير محدد — الكمية الفعلية له فقط
        $currentStock    = (int) $variant->quantity;
        $currentReserved = (int) Inventory::where('variant_id', $variant->id)
            ->sum('reserved_quantity');
    } else {
        // كل متغيرات المنتج
        $currentStock    = (int) $product->variants()->sum('quantity');
        $currentReserved = (int) Inventory::where('product_id', $product->id)
            ->sum('reserved_quantity');
    }

    $currentAvailable = max(0, $currentStock - $currentReserved);

    // ═══════════════════════════════════════════════════════════
    // 4) الحركات (مع Pagination)
    // ═══════════════════════════════════════════════════════════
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

    // ═══════════════════════════════════════════════════════════
    // 5) بيانات إضافية
    // ═══════════════════════════════════════════════════════════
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
 * بحث AJAX سريع للاقتراحات
 */
public function search(Request $request)
{
    $term = $request->input('q');
    
    if (strlen($term) < 2) {
        return response()->json([]);
    }

    $branchId = auth()->user()->branch_id;

    $products = \App\Models\Product::where('branch_id', $branchId)
        ->where(function ($query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                  ->orWhere('sku', 'like', "%{$term}%");
        })
        ->take(10)
        ->get(['id', 'name', 'sku']);

    return response()->json($products);
}
}