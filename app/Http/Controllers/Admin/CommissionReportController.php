<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionTransaction;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionReportController extends Controller
{
    public function index(Request $request)
    {
        // 1. إعداد التواريخ (الافتراضي: الشهر الحالي)
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->endOfMonth()->format('Y-m-d');

        // 2. الاستعلام الأساسي
        $query = CommissionTransaction::with(['subOrder.order', 'branch.user'])
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->when($request->filled('branch_id'), fn($q) => $q->where('branch_id', $request->branch_id));

        // 3. جلب البيانات
        $commissions = (clone $query)->latest()->paginate(20);

        // قائمة الفروع للبحث الذكي
        $searchableBranches = Branch::with('user')
            ->get()
            ->map(fn($b) => ['id' => (string) $b->id, 'name' => $b->user->full_name ?? 'فرع #'.$b->id])
            ->toArray();

        // 4. الإحصائيات
        $summary = [
            'total_commissions' => (clone $query)->sum('commission_amount'),
            'total_orders'      => (clone $query)->count(),
            'average_rate'      => (clone $query)->avg('commission_rate') ?? 0,
        ];

        // 5. المخططات (العمولات اليومية)
        $dailyCommissions = (clone $query)
            ->selectRaw('DATE(created_at) as date, SUM(commission_amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $chartData = [
            'daily' => [
                'categories' => $dailyCommissions->pluck('date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('m-d'))->toArray(),
                'values'     => $dailyCommissions->pluck('total')->map(fn($v) => (float) $v)->toArray(),
            ]
        ];

        // 6. استجابة AJAX
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'html'      => view('admin.commissions.reports._table', compact('commissions'))->render(),
                'stats'     => $summary,
                'chartData' => $chartData,
            ]);
        }

        return view('admin.commissions.reports.index', compact('commissions', 'summary', 'chartData', 'searchableBranches', 'dateFrom', 'dateTo'));
    }

    /**
     * تصدير تقرير العمولات CSV.
     */
    public function export(Request $request): \Illuminate\Http\Response
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth();
        $dateTo = $request->date_to ?? now()->endOfMonth();

        $commissions = CommissionTransaction::with(['subOrder', 'branch.user'])
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->when($request->branch_id, fn($q) => $q->where('branch_id', $request->branch_id))
            ->get();

        $filename = 'commissions-' . now()->format('Y-m-d-His') . '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
        ];

        $columns = ['رقم الطلب الفرعي', 'الفرع', 'نوع العمولة', 'النسبة', 'المبلغ', 'الحالة', 'التاريخ'];

        $callback = function () use ($commissions, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($commissions as $c) {
                fputcsv($file, [
                    $c->sub_order_id,
                    $c->branch->user->full_name ?? '',
                    $c->commission_type,
                    $c->commission_rate,
                    $c->commission_amount,
                    $c->status,
                    $c->created_at->format('Y-m-d'),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}