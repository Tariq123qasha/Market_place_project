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
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function __construct(
        protected ProductService $productService
    ) {}

    /**
     * عرض قائمة منتجات الفرع
     */
    public function index(Request $request): View
    {
        $branch = auth()->user()->branch;
        
        $products = Product::with(['images', 'category'])
            ->byBranch($branch->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->search($request->search))
            ->latest()
            ->paginate(12);

        return view('branch.products.index', compact('products'));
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

    $product->load([
        'images',
        'variants.optionValues.option',
        'options.values',
        'attributeValues.attribute',
        'attributeValues.attributeValue',
        'category',
        'brand',
        'inventory.warehouse',
        'inventory.variant',
    ]);

    // إحصائيات
    $stats = [
        'variants_count'  => $product->variants->count(),
        'total_stock'     => (int) $product->variants->sum('quantity'),
        'available_stock' => (int) $product->variants->where('is_active', true)->sum('quantity'),
        'reserved_stock'  => (int) $product->inventory->sum('reserved_quantity'),
        'price_min'       => $product->variants->min('price') ?? $product->price,
        'price_max'       => $product->variants->max('price') ?? $product->price,
    ];

    return view('branch.products.show', compact('product', 'stats'));
}
}