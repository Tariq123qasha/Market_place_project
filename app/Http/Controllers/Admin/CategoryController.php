<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Attribute;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * عرض جميع التصنيفات (شجرة) مع دعم AJAX
     */
  public function index(Request $request)
{
    // 1. بناء الاستعلام الأساسي مع حساب عدد المنتجات للتصنيفات الرئيسية والفرعية
    $query = Category::withCount('products') // ✅ حساب عدد المنتجات للتصنيفات الرئيسية
        ->with(['children' => function($q) {
            $q->withCount('products') // ✅ حساب عدد المنتجات للتصنيفات الفرعية
              ->orderBy('position');
        }])->whereNull('parent_id');

    // 2. فلترة البحث بالـ ID
    if ($request->filled('search')) {
        $selected = Category::find($request->search);
        if ($selected) {
            $rootId = $selected->parent_id ?? $selected->id;
            $query->where('id', $rootId);
        } else {
            $query->where('id', 0); 
        }
    }
    
    // 3. فلترة الحالة
    if ($request->filled('is_active')) {
        $query->where('is_active', $request->is_active === '1');
    }

    $categories = (clone $query)->orderBy('position')->paginate(20);

    // 4. جلب القائمة للبحث الذكي (مع الأبناء)
    $allCategories = Category::whereNull('parent_id')
        ->with('children')
        ->orderBy('name')
        ->get()
        ->flatMap(function ($parent) {
            $items = [['id' => (string) $parent->id, 'name' => $parent->name]];
            foreach ($parent->children as $child) {
                $items[] = ['id' => (string) $child->id, 'name' => '— ' . $child->name];
            }
            return $items;
        })->toArray();

    // 5. الإحصائيات
    $stats = [
        'total'    => Category::count(),
        'active'   => Category::where('is_active', true)->count(),
        'inactive' => Category::where('is_active', false)->count(),
        'products' => \App\Models\Product::count(), // ✅ إجمالي المنتجات الفعلي في النظام
    ];

    // 6. المخططات البيانية
    $chartData = [
        'status' => [
            ['name' => 'نشط', 'value' => $stats['active'], 'itemStyle' => ['color' => '#10b981']],
            ['name' => 'غير نشط', 'value' => $stats['inactive'], 'itemStyle' => ['color' => '#f43f5e']],
        ]
    ];

    // 7. استجابة AJAX
    if ($request->ajax() || $request->expectsJson()) {
        return response()->json([
            'html'      => view('admin.categories._table', compact('categories'))->render(),
            'stats'     => $stats,
            'chartData' => $chartData,
        ]);
    }

    return view('admin.categories.index', compact('categories', 'stats', 'chartData', 'allCategories'));
}

    /**
     * عرض تفاصيل تصنيف (صفحة العرض)
     */
    public function show(Category $category): View
{
    // 1. حساب الإحصائيات وجلب البيانات الأساسية
    $category->loadCount(['products', 'children']);
    $category->load(['parent', 'attributes.values']);

    // 2. جلب التصنيفات الفرعية مع عدد منتجاتها (بترقيم صفحة مستقلة)
    $children = $category->children()
        ->withCount('products')
        ->orderBy('position')
        ->paginate(10, ['*'], 'children_page');

    // 3. جلب المنتجات المرتبطة (بترقيم صفحة مستقلة)
    $products = $category->products()
        ->latest()
        ->paginate(10, ['*'], 'products_page');

    // 4. جلب المتاجر المرتبطة (إن وجدت)
    $stores = $category->stores()
        ->take(5)
        ->get();

    return view('admin.categories.show', compact('category', 'children', 'products', 'stores'));
}

    /**
     * عرض صفحة إنشاء تصنيف
     */
    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $allAttributes = Attribute::with('values')->where('is_active', true)->orderBy('name')->get();

        return view('admin.categories.create', compact('categories', 'allAttributes'));
    }

    /**
     * حفظ تصنيف جديد
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'        => ['required', 'string', 'max:150', 'unique:categories,name'],
            'parent_id'   => ['nullable', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['boolean'],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'attributes'  => ['nullable', 'array'],
            'attributes.*'=> ['integer', 'exists:attributes,id'],
            'is_required' => ['nullable', 'array'],
            'position'    => ['nullable', 'array'],
        ]);

        $category = $this->categoryService->create([
            'name'        => $request->name,
            'parent_id'   => $request->parent_id,
            'description' => $request->description,
            'is_active'   => $request->boolean('is_active', true),
            'image'       => $request->file('image'),
        ]);

        // حفظ الخصائص المرتبطة
        if ($request->has('attributes')) {
            foreach ((array) $request->input('attributes', []) as $attributeId) {
                DB::table('category_attribute')->insert([
                    'category_id'          => $category->id,
                    'attribute_id'         => $attributeId,
                    'is_required_override' => in_array(
                        (int)$attributeId,
                        array_map('intval', (array) $request->input('is_required', []))
                    ),
                    'position'  => (int) ($request->input("position.$attributeId", 0)),
                    'created_at'=> now(),
                    'updated_at'=> now(),
                ]);
            }
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'تم إنشاء التصنيف بنجاح مع الصورة والخصائص المرتبطة');
    }

    /**
     * عرض صفحة تعديل تصنيف
     */
    public function edit(Category $category): View
    {
        $categories = Category::where('id', '!=', $category->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        return view('admin.categories.edit', compact('category', 'categories'));
    }

    /**
     * تحديث تصنيف
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:150', 'unique:categories,name,' . $category->id],
            'parent_id'    => ['nullable', 'exists:categories,id'],
            'description'  => ['nullable', 'string'],
            'is_active'    => ['boolean'],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $this->categoryService->update($category, [
            'name'         => $request->name,
            'parent_id'    => $request->parent_id,
            'description'  => $request->description,
            'is_active'    => $request->boolean('is_active'),
            'image'        => $request->file('image'),
            'remove_image' => $request->boolean('remove_image'),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'تم تحديث التصنيف بنجاح');
    }

    /**
     * عرض خصائص التصنيف
     */
    public function attributes(Category $category): View
    {
        $category->load('attributes.values');
        $allAttributes = Attribute::with('values')->where('is_active', true)->orderBy('name')->get();
        
        return view('admin.categories.attributes', compact('category', 'allAttributes'));
    }

    /**
     * تحديث الخصائص المرتبطة بالتصنيف
     */
    public function updateAttributes(Request $request, Category $category): RedirectResponse
    {
        DB::table('category_attribute')->where('category_id', $category->id)->delete();

        foreach ((array) $request->input('attributes', []) as $attributeId) {
            DB::table('category_attribute')->insert([
                'category_id' => $category->id,
                'attribute_id' => $attributeId,
                'is_required_override' => in_array($attributeId, array_map('intval', (array) $request->input('is_required', []))),
                'position' => (int) ($request->input("position.$attributeId", 0)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->route('admin.categories.attributes', $category)
            ->with('success', 'تم تحديث الخصائص المرتبطة بالتصنيف بنجاح');
    }

    /**
     * حذف تصنيف
     */
    public function destroy(Request $request, Category $category)
    {
        $this->categoryService->delete($category);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'تم حذف التصنيف بنجاح']);
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'تم حذف التصنيف بنجاح');
    }
}