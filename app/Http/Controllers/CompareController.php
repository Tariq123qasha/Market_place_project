<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CompareService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function __construct(
        protected CompareService $compareService
    ) {}

    /**
     * عرض صفحة المقارنة
     */
    public function index(): View
    {
        $customer = auth()->user()->customer;

        if (!$customer) {
            abort(403, 'حساب عميل غير موجود');
        }

        $compare = $this->compareService->getCompare($customer);
        $comparisonData = $this->compareService->getComparisonData($compare);

        return view('compare.index', [
            'compare' => $compare,
            'products' => $comparisonData['products'],
            'attributes' => $comparisonData['attributes'],
        ]);
    }

    /**
     * إضافة / إزالة منتج من المقارنة (تبديل)
     */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $customer = auth()->user()->customer;

        if (!$customer) {
            return back()->with('error', 'يجب تسجيل الدخول كعميل');
        }

        $result = $this->compareService->toggle($customer, $product);

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * إزالة منتج من المقارنة
     */
    public function remove(Product $product): RedirectResponse
    {
        $customer = auth()->user()->customer;

        if (!$customer) {
            abort(403);
        }

        $compare = $this->compareService->getCompare($customer);
        $this->compareService->remove($compare, $product);

        return back()->with('success', 'تمت إزالة المنتج من المقارنة');
    }

    /**
     * مسح المقارنة بالكامل
     */
    public function clear(): RedirectResponse
    {
        $customer = auth()->user()->customer;

        if (!$customer) {
            abort(403);
        }

        $compare = $this->compareService->getCompare($customer);
        $this->compareService->clear($compare);

        return back()->with('success', 'تم مسح المقارنة');
    }
}