<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Services\CompareService;
use App\Services\Navigation\NavigationDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function __construct(
        protected CompareService $compareService
    ) {}

    /* ═══════════════════════════════════════════════════════════════════
       🧠 HELPER: العدادات الحيّة + إبطال الكاش
       ═══════════════════════════════════════════════════════════════════ */
    protected function freshCounts(): array
    {
        NavigationDataService::bustCache();

        return app(NavigationDataService::class)->getCounts(auth()->user());
    }

    /* ═══════════════════════════════════════════════════════════════════
       📊 INDEX — صفحة المقارنة
       ═══════════════════════════════════════════════════════════════════ */
    public function index(): View
    {
        $customer = auth()->user()->customer;

        if (!$customer) {
            abort(403, 'حساب عميل غير موجود');
        }

        $compare        = $this->compareService->getCompare($customer);
        $comparisonData = $this->compareService->getComparisonData($compare);

        return view('compare.index', [
            'compare'    => $compare,
            'products'   => $comparisonData['products'],
            'attributes' => $comparisonData['attributes'],
        ]);
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔄 TOGGLE — إضافة/إزالة منتج (Web + AJAX)
       Route: POST /compare/toggle/{product}
       ═══════════════════════════════════════════════════════════════════ */
    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        // ═══ حماية ═══
        if (!auth()->check() || !auth()->user()->customer) {
            return $this->respond(
                $request,
                false,
                'يجب تسجيل الدخول كعميل أولاً',
                401
            );
        }

        $customer = auth()->user()->customer;

        // ═══ تنفيذ ═══
        $result = $this->compareService->toggle($customer, $product);

        if (isset($result['error'])) {
            return $this->respond($request, false, $result['error'], 422);
        }

        // ═══ الحالة الجديدة (من الـ Service أو DB) ═══
        $inCompare = $result['added']
            ?? $this->checkInCompare($customer, $product);

        return $this->respond(
            $request,
            true,
            $result['message'] ?? 'تم تحديث المقارنة',
            200,
            [
                'in_compare' => (bool) $inCompare,
                'product_id' => $product->id,
                'counts'     => $this->freshCounts(),
            ]
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       🗑️ REMOVE — إزالة منتج من المقارنة (Web + AJAX)
       Route: DELETE /compare/{product}
       ═══════════════════════════════════════════════════════════════════ */
    public function remove(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        if (!auth()->check() || !auth()->user()->customer) {
            return $this->respond(
                $request,
                false,
                'غير مصرح',
                401
            );
        }

        $customer = auth()->user()->customer;
        $compare  = $this->compareService->getCompare($customer);

        $this->compareService->remove($compare, $product);

        return $this->respond(
            $request,
            true,
            'تمت إزالة المنتج من المقارنة',
            200,
            [
                'removed_product_id' => $product->id,
                'counts'             => $this->freshCounts(),
            ]
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       🧹 CLEAR — مسح المقارنة بالكامل (Web + AJAX)
       Route: POST /compare/clear
       ═══════════════════════════════════════════════════════════════════ */
    public function clear(Request $request): RedirectResponse|JsonResponse
    {
        if (!auth()->check() || !auth()->user()->customer) {
            return $this->respond(
                $request,
                false,
                'غير مصرح',
                401
            );
        }

        $customer = auth()->user()->customer;
        $compare  = $this->compareService->getCompare($customer);

        $this->compareService->clear($compare);

        return $this->respond(
            $request,
            true,
            'تم مسح المقارنة',
            200,
            [
                'cleared' => true,
                'counts'  => $this->freshCounts(),
            ]
        );
    }

    /* ═══════════════════════════════════════════════════════════════════
       🔧 HELPERS
       ═══════════════════════════════════════════════════════════════════ */

    /**
     * الرد الموحّد — JSON للـ AJAX / Redirect للـ Web
     */
    private function respond(
        Request $request,
        bool $success,
        string $message,
        int $status = 200,
        array $extra = []
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json(
                array_merge([
                    'success' => $success,
                    'message' => $message,
                ], $extra),
                $status
            );
        }

        return back()->with($success ? 'success' : 'error', $message);
    }

    /**
     * هل المنتج موجود حالياً في مقارنة العميل؟
     * احتياطي إن لم يُرجع CompareService مفتاح `added`.
     */
    private function checkInCompare(Customer $customer, Product $product): bool
    {
        // ⚠️ عدّل اسم الموديل حسب مشروعك (CompareItem / CompareProduct...)
        return \App\Models\CompareItem::query()
            ->whereHas('compare', fn ($q) => $q->where('customer_id', $customer->id))
            ->where('product_id', $product->id)
            ->exists();
    }
}