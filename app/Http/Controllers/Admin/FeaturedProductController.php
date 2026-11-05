<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeaturedProduct;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeaturedProductController extends Controller
{
    public function index(): View
    {
        $featured = FeaturedProduct::with(['product.images', 'branch.user'])
            ->latest('position')
            ->paginate(20);

        $products = Product::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);

        return view('admin.featured-products.index', compact('featured', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'featured_label' => 'nullable|string|max:50',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if ($product->status !== 'active') {
            return back()->with('error', 'لا يمكن تمييز منتج غير نشط');
        }

        try {
            FeaturedProduct::create([
                'product_id' => $product->id,
                'branch_id' => $product->branch_id,
                'type' => 'admin_featured',
                'featured_label' => $validated['featured_label'] ?? null,
                'starts_at' => isset($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null,
                'expires_at' => isset($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null,
                'position' => $validated['position'] ?? 0,
                'is_active' => $request->boolean('is_active', true),
                'created_by' => auth()->id(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error storing featured product: ' . $e->getMessage());
            return back()->with('error', 'حدث خطأ أثناء الحفظ: ' . $e->getMessage());
        }

        return back()->with('success', 'تم تمييز المنتج بنجاح');
    }

    public function update(Request $request, FeaturedProduct $featuredProduct): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'featured_label' => 'nullable|string|max:50',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'position' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        try {
            $featuredProduct->update([
                'product_id' => $product->id,
                'branch_id' => $product->branch_id,
                'featured_label' => $validated['featured_label'] ?? null,
                'starts_at' => isset($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null,
                'expires_at' => isset($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null,
                'position' => $validated['position'] ?? 0,
                'is_active' => $request->boolean('is_active'),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error updating featured product: ' . $e->getMessage());
            return back()->with('error', 'حدث خطأ أثناء التحديث: ' . $e->getMessage());
        }

        return back()->with('success', 'تم تحديث المنتج المميز بنجاح');
    }

    public function edit(FeaturedProduct $featuredProduct): \Illuminate\Http\JsonResponse
    {
        $product = $featuredProduct->product;
        return response()->json([
            'id' => $featuredProduct->id,
            'product_id' => $product->id,
            'featured_label' => $featuredProduct->featured_label,
            'starts_at' => $featuredProduct->starts_at ? $featuredProduct->starts_at->format('Y-m-d\TH:i') : null,
            'expires_at' => $featuredProduct->expires_at ? $featuredProduct->expires_at->format('Y-m-d\TH:i') : null,
            'position' => $featuredProduct->position,
            'is_active' => $featuredProduct->is_active,
        ]);
    }

    public function destroy(FeaturedProduct $featuredProduct): RedirectResponse
    {
        try {
            $featuredProduct->delete();
        } catch (\Exception $e) {
            return back()->with('error', 'حدث خطأ أثناء الحذف: ' . $e->getMessage());
        }

        return back()->with('success', 'تم إلغاء التمييز');
    }
}