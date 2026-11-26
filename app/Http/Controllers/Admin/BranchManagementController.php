<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\BranchService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class BranchManagementController extends Controller
{
    public function __construct(
        protected BranchService $branchService
    ) {}

    /**
     * عرض جميع الفروع مع الإحصائيات والمخططات.
     */
    public function index(Request $request): View|JsonResponse
    {
        // 1. جلب قائمة الفروع للبحث الذكي (SmartSelect)
        $searchableBranches = Branch::with('user', 'store')->get()->map(function($branch) {
            return [
                'id' => $branch->id,
                'name' => ($branch->user->full_name ?? 'بدون اسم') . ' - ' . ($branch->store->name ?? 'بدون متجر') . ' (' . ($branch->user->email ?? '') . ')'
            ];
        });

        // 2. بناء الاستعلام الأساسي
        $query = Branch::with(['user', 'store'])
            ->when($request->branch_id, fn($q) => $q->where('id', $request->branch_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status));

        // 3. حساب الإحصائيات (بناءً على الفلاتر الحالية)
        $statsQuery = clone $query;
        $statsRaw = $statsQuery->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $stats = [
            'total'     => array_sum($statsRaw),
            'active'    => $statsRaw['active'] ?? 0,
            'pending'   => $statsRaw['pending'] ?? 0,
            'suspended' => $statsRaw['suspended'] ?? 0,
            'banned'    => $statsRaw['banned'] ?? 0,
        ];

        // 4. بيانات المخططات (لجميع الفروع)
        $growthData = Branch::select(
            DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
            DB::raw('count(*) as count')
        )
        ->groupBy('month')
        ->orderBy('month', 'asc')
        ->take(6)
        ->get();

        $chartData = [
            'status' => [
                ['value' => $stats['active'], 'name' => 'نشط', 'itemStyle' => ['color' => '#10b981']],
                ['value' => $stats['pending'], 'name' => 'معلق', 'itemStyle' => ['color' => '#f59e0b']],
                ['value' => $stats['suspended'], 'name' => 'معلق مؤقتاً', 'itemStyle' => ['color' => '#f97316']],
                ['value' => $stats['banned'], 'name' => 'محظور', 'itemStyle' => ['color' => '#f43f5e']],
            ],
            'growth' => [
                'categories' => $growthData->pluck('month')->map(fn($m) => date('M Y', strtotime($m . '-01')))->toArray(),
                'values' => $growthData->pluck('count')->toArray(),
            ]
        ];

        // 5. جلب البيانات للصفحة الحالية
        $branches = $query->latest()->paginate(20)->withQueryString();

        // 6. استجابة AJAX (للفلترة في الجدول)
        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.branches._table', compact('branches'))->render(),
                'stats' => $stats,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.branches.index', compact('branches', 'stats', 'chartData', 'searchableBranches'));
    }

    /**
     * عرض تفاصيل فرع.
     */
    public function show(Branch $branch): View
    {
        $branch->load([
            'user', 'store', 'documents', 'auditLogs.user', 'balance', 
            'approvedBy', 'shippingZones', 'shippingSettings', 'warehouses', 'suppliers'
        ]);

        $data = $this->getBranchViewData($branch);

        $recentProducts = $branch->products()->with('images')->latest()->take(5)->get();
        $recentOrders = $branch->subOrders()->with('order.customer')->latest()->take(5)->get();
        
        $deliveryAgents = $branch->deliveryAgents()
            ->withCount(['tasks as completed_tasks_count' => fn($q) => $q->where('status', 'delivered')])
            ->orderByDesc('rating_avg')
            ->get();

        return view('admin.branches.show', array_merge(
            $data,
            compact('branch', 'recentProducts', 'recentOrders', 'deliveryAgents')
        ));
    }

    /**
     * الموافقة على فرع.
     */
    public function approve(Request $request, Branch $branch): RedirectResponse|JsonResponse
    {
        try {
            $this->branchService->approve($branch, auth()->user());
            return $this->handleStatusResponse($request, $branch, 'تمت الموافقة على الفرع بنجاح');
        } catch (\Exception $e) {
            return $this->handleErrorResponse($request, $e->getMessage());
        }
    }

    /**
     * رفض فرع.
     */
    public function reject(Request $request, Branch $branch): RedirectResponse|JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500'], ['reason.required' => 'يجب إدخال سبب الرفض']);

        try {
            $this->branchService->reject($branch, $request->reason);
            return $this->handleStatusResponse($request, $branch, 'تم رفض الفرع');
        } catch (\Exception $e) {
            return $this->handleErrorResponse($request, $e->getMessage());
        }
    }

    /**
     * تعليق فرع.
     */
    public function suspend(Request $request, Branch $branch): RedirectResponse|JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500'], ['reason.required' => 'يجب إدخال سبب التعليق']);

        try {
            $this->branchService->suspend($branch, $request->reason);
            return $this->handleStatusResponse($request, $branch, 'تم تعليق الفرع');
        } catch (\Exception $e) {
            return $this->handleErrorResponse($request, $e->getMessage());
        }
    }

    /**
     * حظر فرع.
     */
    public function ban(Request $request, Branch $branch): RedirectResponse|JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500'], ['reason.required' => 'يجب إدخال سبب الحظر']);

        try {
            $this->branchService->ban($branch, $request->reason);
            return $this->handleStatusResponse($request, $branch, 'تم حظر الفرع');
        } catch (\Exception $e) {
            return $this->handleErrorResponse($request, $e->getMessage());
        }
    }

    /**
     * إعادة تنشيط فرع.
     */
        public function reactivate(Request $request, Branch $branch): RedirectResponse|JsonResponse
    {
        try {
            $this->branchService->reactivate($branch);
            return $this->handleStatusResponse($request, $branch, 'تم إعادة تنشيط الفرع');
        } catch (\Throwable $e) { // ✅ تم التعديل هنا لالتقاط كل الأخطاء
            return $this->handleErrorResponse($request, $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // دوال مساعدة
    // ═══════════════════════════════════════════════════════════════

    /**
     * تجهيز البيانات المشتركة لصفحة العرض وطلبات AJAX.
     */
    private function getBranchViewData(Branch $branch): array
    {
        $branch->refresh();

        // 1. حساب الإحصائيات ديناميكياً
        $stats = [
            'total_orders'   => $branch->subOrders()->count(),
            'total_revenue'  => $branch->subOrders()->where('status', '!=', 'cancelled')->sum('grand_total'),
            'total_products' => $branch->products()->count(),
            'rating'         => $branch->average_rating ?? 0,
        ];

        // 2. بيانات النمو
        $ordersData = $branch->subOrders()
            ->select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'), DB::raw('count(*) as count'), DB::raw('SUM(grand_total) as revenue'))
            ->where('status', '!=', 'cancelled')
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->take(6)
            ->get();

        // 3. حساب الحالات ديناميكياً (للمخطط الدائري)
        $orderStatuses = $branch->subOrders()->select('status', DB::raw('count(*) as count'))->groupBy('status')->pluck('count', 'status')->toArray();
        
        $statusConfig = [
            'pending'    => ['name' => 'قيد الانتظار', 'color' => '#f59e0b'],
            'confirmed'  => ['name' => 'مؤكد', 'color' => '#3b82f6'],
            'processing' => ['name' => 'قيد التجهيز', 'color' => '#6366f1'],
            'shipped'    => ['name' => 'تم الشحن', 'color' => '#8b5cf6'],
            'delivered'  => ['name' => 'مكتمل', 'color' => '#10b981'],
            'cancelled'  => ['name' => 'ملغي', 'color' => '#f43f5e'],
            'returned'   => ['name' => 'مرتجع', 'color' => '#64748b'],
        ];

        $chartStatusData = [];
        foreach ($orderStatuses as $status => $count) {
            $chartStatusData[] = [
                'value' => $count,
                'name' => $statusConfig[$status]['name'] ?? $status,
                'itemStyle' => ['color' => $statusConfig[$status]['color'] ?? '#94a3b8']
            ];
        }
        if (empty($chartStatusData)) {
            $chartStatusData = [['value' => 0, 'name' => 'لا توجد طلبات', 'itemStyle' => ['color' => '#e2e8f0']]];
        }

        $chartData = [
            'orders_growth' => [
                'categories' => $ordersData->pluck('month')->map(fn($m) => date('M Y', strtotime($m . '-01')))->toArray(),
                'counts'     => $ordersData->pluck('count')->toArray(),
                'revenues'   => $ordersData->pluck('revenue')->toArray(),
            ],
            'order_status' => $chartStatusData,
        ];

        return compact('stats', 'chartData');
    }

    /**
     * معالجة استجابة تغيير الحالة (AJAX أو Redirect).
     * تعيد البيانات كـ JSON لصفحة show.blade.php المحدثة.
     */
      private function handleStatusResponse(Request $request, Branch $branch, string $message): RedirectResponse|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            $branch->load('auditLogs.user');
            
            $logs = $branch->auditLogs->sortByDesc('created_at')->values()->map(function($log) {
                return [
                    'id' => $log->id,
                    'action' => $log->action,
                    'reason' => $log->reason,
                    // ✅ حماية من الخطأ إذا كان التاريخ فارغاً
                    'created_at' => $log->created_at ? $log->created_at->toIso8601String() : now()->toIso8601String(),
                    'user' => $log->user ? ['full_name' => $log->user->full_name] : null,
                ];
            });

            $data = $this->getBranchViewData($branch);
            $status = $branch->status instanceof \BackedEnum ? $branch->status->value : $branch->status;
            
            return response()->json(array_merge([
                'success' => true,
                'message' => $message,
                'new_status' => $status,
                'logs' => $logs,
            ], $data));
        }

        return redirect()->route('admin.branches.index')->with('success', $message);
    }

    /**
     * معالجة استجابة الخطأ.
     */
    private function handleErrorResponse(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 500);
        }
        return back()->with('error', 'حدث خطأ: ' . $message);
    }
}