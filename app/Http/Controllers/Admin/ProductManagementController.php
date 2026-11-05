<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductManagementController extends Controller
{
    public function __construct(
        protected ProductService $productService
    ) {}

    /**
     * عرض جميع المنتجات
     */
    public function index(Request $request): View
    {
        $products = Product::with(['branch.user', 'images', 'category'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->branch_id, fn($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->search, fn($q) => $q->search($request->search))
            ->latest()
            ->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    /**
     * عرض تفاصيل منتج
     */
    public function show(Product $product): View
    {
        $product->load(['branch.user', 'variants.optionValues', 'images', 'category', 'brand', 'auditLogs.user']);
        return view('admin.products.show', compact('product'));
    }

    /**
     * الموافقة على منتج
     */
    public function approve(Product $product): RedirectResponse
    {
        $this->productService->changeStatus($product, 'active');
        return redirect()->route('admin.products.index')
            ->with('success', 'تم نشر المنتج بنجاح');
    }

    /**
     * رفض منتج
     */
    public function reject(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->productService->changeStatus($product, 'rejected', $request->reason);
        return redirect()->route('admin.products.index')
            ->with('success', 'تم رفض المنتج');
    }
}