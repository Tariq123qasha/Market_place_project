<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeaturedStore;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class FeaturedStoreController extends Controller
{
public function index(Request $request)
{
    $query = FeaturedStore::with(['store', 'branch.user'])
        ->when($request->filled('search'), function($q) use ($request) {
            // ✅ البحث بالـ ID القادم من SmartSelect
            $q->where('store_id', $request->search);
        })
        ->when($request->filled('is_active'), fn($q) => $q->where('is_active', $request->is_active === '1'));

    $featured = (clone $query)->latest('position')->paginate(20)->withQueryString();

    $statsRow = (clone $query)->reorder()->selectRaw("
        COUNT(*) as total,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
    ")->first();

    $stats = [
        'total'    => (int) ($statsRow->total ?? 0),
        'active'   => (int) ($statsRow->active ?? 0),
        'inactive' => (int) ($statsRow->inactive ?? 0),
    ];

    $chartData = [
        'status' => [
            ['name' => 'نشط', 'value' => $stats['active'], 'itemStyle' => ['color' => '#10b981']],
            ['name' => 'معطل', 'value' => $stats['inactive'], 'itemStyle' => ['color' => '#f43f5e']],
        ],
        // مخطط ثاني: توزيع المتاجر حسب الترتيب (أعلى 5)
        'positions' => (clone $query)->reorder()->selectRaw('position, count(*) as count')
            ->groupBy('position')
            ->orderByDesc('position')
            ->take(5)
            ->get()
            ->map(fn($item) => ['name' => 'ترتيب ' . $item->position, 'value' => $item->count])
            ->toArray()
    ];

    // جلب المتاجر للبحث الذكي
    $searchableStores = Store::where('status', 'active')
        ->orderBy('name')
        ->get()
        ->map(fn($s) => ['id' => (string) $s->id, 'name' => $s->name])
        ->toArray();

    $stores = Store::where('status', 'active')->orderBy('name')->get(['id', 'name', 'branch_id']);

    if ($request->ajax() || $request->expectsJson()) {
        return response()->json([
            'html'      => view('admin.featured-stores._table', compact('featured'))->render(),
            'stats'     => $stats,
            'chartData' => $chartData,
        ]);
    }

    return view('admin.featured-stores.index', compact('featured', 'stores', 'stats', 'chartData', 'searchableStores'));
}

public function destroy(Request $request, FeaturedStore $featuredStore)
{
    $featuredStore->delete();
    if ($request->ajax() || $request->expectsJson()) {
        return response()->json(['success' => true, 'message' => 'تم إلغاء التمييز']);
    }
    return back()->with('success', 'تم إلغاء التمييز');
}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_id' => 'required|exists:stores,id',
            'featured_label' => 'nullable|string|max:50',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $store = Store::findOrFail($validated['store_id']);

        if ($store->status !== 'active') {
            return back()
                ->withInput()
                ->with('error', 'لا يمكن تمييز متجر غير نشط');
        }

        try {
            FeaturedStore::updateOrCreate(
                ['store_id' => $store->id],
                [
                    'branch_id' => $store->branch_id,
                    'featured_label' => $validated['featured_label'] ?? null,
                    'starts_at' => isset($validated['starts_at'])
                        ? Carbon::parse($validated['starts_at'])
                        : now(),
                    'expires_at' => isset($validated['expires_at'])
                        ? Carbon::parse($validated['expires_at'])
                        : null,
                    'position' => $validated['position'] ?? 0,
                    'is_active' => $request->boolean('is_active', true),
                ]
            );
        } catch (\Throwable $e) {
            Log::error('Error storing featured store', [
                'message' => $e->getMessage(),
                'store_id' => $store->id,
            ]);

            return back()
                ->withInput()
                ->with('error', 'حدث خطأ أثناء حفظ المتجر المميز.');
        }

        return back()->with('success', 'تم تمييز المتجر بنجاح');
    }

    public function edit(FeaturedStore $featuredStore): JsonResponse
    {
        return response()->json([
            'id' => $featuredStore->id,
            'store_id' => $featuredStore->store_id,
            'featured_label' => $featuredStore->featured_label,
            'starts_at' => $featuredStore->starts_at
                ? $featuredStore->starts_at->format('Y-m-d\TH:i')
                : null,
            'expires_at' => $featuredStore->expires_at
                ? $featuredStore->expires_at->format('Y-m-d\TH:i')
                : null,
            'position' => $featuredStore->position,
            'is_active' => (bool) $featuredStore->is_active,
        ]);
    }

    public function update(
        Request $request,
        FeaturedStore $featuredStore
    ): RedirectResponse {
        $validated = $request->validate([
            'store_id' => 'required|exists:stores,id',
            'featured_label' => 'nullable|string|max:50',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $store = Store::findOrFail($validated['store_id']);

        if ($store->status !== 'active') {
            return back()
                ->withInput()
                ->with('error', 'لا يمكن ربط التمييز بمتجر غير نشط');
        }

        try {
            $featuredStore->update([
                'store_id' => $store->id,
                'branch_id' => $store->branch_id,
                'featured_label' => $validated['featured_label'] ?? null,
                'starts_at' => isset($validated['starts_at'])
                    ? Carbon::parse($validated['starts_at'])
                    : $featuredStore->starts_at,
                'expires_at' => isset($validated['expires_at'])
                    ? Carbon::parse($validated['expires_at'])
                    : null,
                'position' => $validated['position'] ?? 0,
                'is_active' => $request->boolean('is_active'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error updating featured store', [
                'message' => $e->getMessage(),
                'featured_store_id' => $featuredStore->id,
            ]);

            return back()
                ->withInput()
                ->with('error', 'حدث خطأ أثناء تحديث المتجر المميز.');
        }

        return back()->with('success', 'تم تحديث المتجر المميز بنجاح');
    }

}