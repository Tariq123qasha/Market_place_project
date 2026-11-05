<?php

namespace App\Http\Controllers\Admin;
use app\Http\Controllers\Admin\AttributeController;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Attribute;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * عرض جميع التصنيفات (شجرة)
     */
    public function index(): View
    {
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('position')->get();
        return view('admin.categories.index', compact('categories'));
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
        'image'       => $request->file('image'),   // ✅ الملف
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
    // حذف جميع الارتباطات القديمة
    DB::table('category_attribute')->where('category_id', $category->id)->delete();

    // إعادة الإضافة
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
    public function destroy(Category $category): RedirectResponse
    {
        $this->categoryService->delete($category);

        return redirect()->route('admin.categories.index')
            ->with('success', 'تم حذف التصنيف بنجاح');
    }
}
