<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeaturedStore;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeaturedStoreController extends Controller
{
    public function index(): View
    {
        $featured = FeaturedStore::with(['store', 'branch.user'])
            ->latest('position')
            ->paginate(20);

        $stores = Store::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'branch_id']);

        return view('admin.featured-stores.index', compact('featured', 'stores'));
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
            return back()->with('error', 'لا يمكن تمييز متجر غير نشط');
        }

        FeaturedStore::updateOrCreate(
            ['store_id' => $store->id],
            [
                'branch_id' => $store->branch_id,
                'featured_label' => $validated['featured_label'] ?? null,
                'starts_at' => isset($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : now(),
                'expires_at' => isset($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null,
                'position' => $validated['position'] ?? 0,
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        return back()->with('success', 'تم تمييز المتجر بنجاح');
    }

    public function edit(FeaturedStore $featuredStore): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'id' => $featuredStore->id,
            'store_id' => $featuredStore->store_id,
            'featured_label' => $featuredStore->featured_label,
            'starts_at' => $featuredStore->starts_at ? $featuredStore->starts_at->format('Y-m-d\TH:i') : null,
            'expires_at' => $featuredStore->expires_at ? $featuredStore->expires_at->format('Y-m-d\TH:i') : null,
            'position' => $featuredStore->position,
            'is_active' => $featuredStore->is_active,
        ]);
    }

    public function update(Request $request, FeaturedStore $featuredStore): RedirectResponse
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
            return back()->with('error', 'لا يمكن تمييز متجر غير نشط');
        }

        $featuredStore->update([
            'store_id' => $store->id,
            'branch_id' => $store->branch_id,
            'featured_label' => $validated['featured_label'] ?? null,
            'starts_at' => isset($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : $featuredStore->starts_at,
            'expires_at' => isset($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null,
            'position' => $validated['position'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'تم تحديث المتجر المميز بنجاح');
    }

    public function destroy(FeaturedStore $featuredStore): RedirectResponse
    {
        $featuredStore->delete();
        return back()->with('success', 'تم إلغاء التمييز');
    }
}