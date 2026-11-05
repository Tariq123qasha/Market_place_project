<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    /**
     * عرض صفحة الكوبونات والعروض للعملاء.
     */
    public function index(Request $request): View
    {
        // ═══════════════════════════════════════════════════════════
        // 1) بناء الاستعلام الأساسي
        // ═══════════════════════════════════════════════════════════
        $query = Promotion::query()
            ->with(['branch']) // جلب بيانات الفرع إن وُجد (لتجنب N+1)
            ->withCoupon()     // ✅ كوبونات فقط (تجاهل العروض التلقائية)
            ->available();     // ✅ نشطة، لم تنتهِ صلاحيتها، ولم يتم استنفاد حد استخدامها

        // ═══════════════════════════════════════════════════════════
        // 2) تطبيق الفلاتر (البحث بالاسم أو الكود)
        // ═══════════════════════════════════════════════════════════
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // ═══════════════════════════════════════════════════════════
        // 3) تطبيق الفلاتر (نوع الخصم)
        // ═══════════════════════════════════════════════════════════
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        // ═══════════════════════════════════════════════════════════
        // 4) الترتيب والـ Pagination
        // ═══════════════════════════════════════════════════════════
        // استخدام scope 'ordered' الموجود في موديلك (priority desc + latest)
        $coupons = $query->ordered()->paginate(12);

        // الحفاظ على الفلاتر عند التنقل بين الصفحات
        $coupons->withQueryString();

        // ═══════════════════════════════════════════════════════════
        // 5) إرجاع الـ View
        // ═══════════════════════════════════════════════════════════
        return view('frontend.coupons.index', compact('coupons'));
    }
}