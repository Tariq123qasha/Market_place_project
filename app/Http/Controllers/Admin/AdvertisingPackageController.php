<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingPackage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvertisingPackageController extends Controller
{
    public function index(Request $request)
    {
        // 1. بناء الاستعلام الأساسي (لتطبيق الفلاتر على كل شيء)
        $baseQuery = AdvertisingPackage::query();

        if ($request->filled('search')) {
            $baseQuery->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('type')) {
            $baseQuery->where('type', $request->type);
        }
        if ($request->filled('status')) {
            $baseQuery->where('is_active', $request->status === 'active');
        }

        // 2. جلب البيانات للجدول
        $packages = (clone $baseQuery)->withCount('purchases')
            ->withSum('purchases', 'amount')
            ->orderBy('position')
            ->paginate(20);

        // 3. الإحصائيات (مفلترة)
        $stats = [
            'total'     => (clone $baseQuery)->count(),
            'active'    => (clone $baseQuery)->where('is_active', true)->count(),
            'inactive'  => (clone $baseQuery)->where('is_active', false)->count(),
            'revenue'   => (clone $baseQuery)->withSum('purchases', 'amount')->get()->sum('purchases_sum_amount'),
        ];

        // 4. المخططات البيانية (مفلترة)
        $typeConfig = [
            'featured_products' => 'منتجات',
            'featured_store'    => 'متجر',
            'banner'            => 'بنر',
            'search_priority'   => 'أولوية بحث',
        ];

        $typeDistribution = (clone $baseQuery)->selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->get()
            ->map(fn($item) => [
                'name' => $typeConfig[$item->type] ?? $item->type,
                'value' => $item->count
            ]);

        $chartData = [
            'type' => $typeDistribution->toArray(),
        ];

        // 5. استجابة AJAX
        if ($request->ajax()) {
            return response()->json([
                'html'      => view('admin.advertising.packages._table', compact('packages'))->render(),
                'stats'     => $stats,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.advertising.packages.index', compact('packages', 'stats', 'chartData'));
    }

    // ... باقي الدوال كما هي ...

  public function toggle(Request $request, AdvertisingPackage $package)
{
    $package->update(['is_active' => !$package->is_active]);

    if ($request->ajax()) {
        return response()->json(['success' => true, 'message' => 'تم تغيير حالة الباقة بنجاح']);
    }
    return back()->with('success', 'تم تغيير حالة الباقة');
}

public function destroy(Request $request, AdvertisingPackage $package)
{
    if ($package->purchases()->where('status', 'active')->exists()) {
        if ($request->ajax()) {
            return response()->json(['success' => false, 'message' => 'لا يمكن حذف باقة لها مشتريات نشطة'], 422);
        }
        return back()->with('error', 'لا يمكن حذف باقة لها مشتريات نشطة');
    }

    $package->delete();

    if ($request->ajax()) {
        return response()->json(['success' => true, 'message' => 'تم حذف الباقة بنجاح']);
    }
    return redirect()->route('admin.advertising.packages.index')->with('success', 'تم حذف الباقة');
}




    public function create(): View
    {
        return view('admin.advertising.packages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePackage($request);

        AdvertisingPackage::create([
            'name'          => $validated['name'],
            'description'   => $validated['description'],
            'type'          => $validated['type'],
            'price'         => $validated['price'],
            'duration_days' => $validated['duration_days'],
            'max_products'  => $validated['max_products'] ?? null,
            'max_banners'   => $validated['max_banners'] ?? null,
            'features'      => $validated['features'] ?? null,
            'is_active'     => $request->boolean('is_active', true),
            'position'      => $validated['position'] ?? 0,
        ]);

        return redirect()->route('admin.advertising.packages.index')
            ->with('success', 'تم إنشاء الباقة بنجاح');
    }

    public function show(AdvertisingPackage $package): View
    {
        $package->load('purchases.branch.user');
        $purchases = $package->purchases()->latest()->paginate(20);

        return view('admin.advertising.packages.show', compact('package', 'purchases'));
    }

    public function edit(AdvertisingPackage $package): View
    {
        return view('admin.advertising.packages.edit', compact('package'));
    }

    public function update(Request $request, AdvertisingPackage $package): RedirectResponse
    {
        $validated = $this->validatePackage($request);

        $package->update([
            'name'          => $validated['name'],
            'description'   => $validated['description'],
            'type'          => $validated['type'],
            'price'         => $validated['price'],
            'duration_days' => $validated['duration_days'],
            'max_products'  => $validated['max_products'] ?? null,
            'max_banners'   => $validated['max_banners'] ?? null,
            'features'      => $validated['features'] ?? null,
            'is_active'     => $request->boolean('is_active', true),
            'position'      => $validated['position'] ?? 0,
        ]);

        return back()->with('success', 'تم تحديث الباقة بنجاح');
    }


    /**
     * التحقق من صحة بيانات الباقة.
     */
    private function validatePackage(Request $request): array
    {
        return $request->validate([
            'name'          => 'required|string|max:150',
            'description'   => 'nullable|string',
            'type'          => 'required|in:featured_products,featured_store,banner,search_priority',
            'price'         => 'required|numeric|min:0',
            'duration_days' => 'required|integer|min:1',
            'max_products'  => 'nullable|integer|min:1',
            'max_banners'   => 'nullable|integer|min:1',
            'features'      => 'nullable|array',
            'is_active'     => 'boolean',
            'position'      => 'nullable|integer|min:0',
        ]);
    }
}