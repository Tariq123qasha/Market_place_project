<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdvertisingPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvertisingPackageController extends Controller
{
    public function index(): View
    {
        $packages = AdvertisingPackage::withCount('purchases')
            ->withSum('purchases', 'amount')
            ->orderBy('position')
            ->paginate(20);

        return view('admin.advertising.packages.index', compact('packages'));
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

    public function toggle(AdvertisingPackage $package): RedirectResponse
    {
        $package->update(['is_active' => !$package->is_active]);

        return back()->with('success', 'تم تغيير حالة الباقة');
    }

    public function destroy(AdvertisingPackage $package): RedirectResponse
    {
        if ($package->purchases()->where('status', 'active')->exists()) {
            return back()->with('error', 'لا يمكن حذف باقة لها مشتريات نشطة');
        }

        $package->delete();

        return redirect()->route('admin.advertising.packages.index')
            ->with('success', 'تم حذف الباقة');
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