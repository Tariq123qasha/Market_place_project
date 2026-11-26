<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(
        protected BrandService $brandService
    ) {}

    public function index(Request $request)
    {
        $query = Brand::withCount('products');

        // 1. الفلاتر
        if ($request->filled('search')) {
            $query->where('id', $request->search); // البحث بالـ ID
        }
        if ($request->filled('is_featured')) {
            $query->where('is_featured', $request->is_featured === '1');
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === '1');
        }

        $brands = (clone $query)->orderBy('position')->paginate(20);

        // القائمة للبحث
        $searchableBrands = Brand::select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn($b) => ['id' => (string) $b->id, 'name' => $b->name])
            ->toArray();

        // 2. الإحصائيات
        $stats = [
            'total'    => (clone $query)->count(),
            'active'   => (clone $query)->where('is_active', true)->count(),
            'featured' => (clone $query)->where('is_featured', true)->count(),
            'inactive' => (clone $query)->where('is_active', false)->count(),
        ];

        // 3. المخططات
        $chartData = [
            'status' => [
                ['name' => 'نشط', 'value' => $stats['active'], 'itemStyle' => ['color' => '#10b981']],
                ['name' => 'غير نشط', 'value' => $stats['inactive'], 'itemStyle' => ['color' => '#f43f5e']],
            ]
        ];

        // 4. استجابة AJAX
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html'      => view('admin.brands._table', compact('brands'))->render(),
                'stats'     => $stats,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.brands.index', compact('brands', 'stats', 'chartData', 'searchableBrands'));
    }

    public function show(Brand $brand): View
    {
        $brand->loadCount('products');
        return view('admin.brands.show', compact('brand'));
    }

// تحديث دالة الحذف
public function destroy(Request $request, Brand $brand)
{
    $this->brandService->delete($brand);

    if ($request->ajax() || $request->expectsJson()) {
        return response()->json(['success' => true, 'message' => 'تم حذف العلامة التجارية بنجاح']);
    }

    return redirect()->route('admin.brands.index')->with('success', 'تم حذف العلامة التجارية بنجاح');
}

    public function create(): View
    {
        return view('admin.brands.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:150', 'unique:brands,name'],
            'description'  => ['nullable', 'string'],
            'logo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'website'      => ['nullable', 'url', 'max:255'],
            'is_active'    => ['boolean'],
            'is_featured'  => ['boolean'],
        ]);

        $this->brandService->create([
            'name'         => $request->name,
            'description'  => $request->description,
            'logo'         => $request->file('logo'),
            'website'      => $request->website,
            'is_active'    => $request->boolean('is_active', true),
            'is_featured'  => $request->boolean('is_featured'),
        ]);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'تم إنشاء العلامة التجارية بنجاح');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:150', 'unique:brands,name,' . $brand->id],
            'description'  => ['nullable', 'string'],
            'logo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'website'      => ['nullable', 'url', 'max:255'],
            'is_active'    => ['boolean'],
            'is_featured'  => ['boolean'],
            'remove_logo'  => ['nullable', 'boolean'],
        ]);

        $this->brandService->update($brand, [
            'name'         => $request->name,
            'description'  => $request->description,
            'logo'         => $request->file('logo'),
            'website'      => $request->website,
            'is_active'    => $request->boolean('is_active'),
            'is_featured'  => $request->boolean('is_featured'),
            'remove_logo'  => $request->boolean('remove_logo'),
        ]);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'تم تحديث العلامة التجارية بنجاح');
    }

}
