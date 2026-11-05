<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionTransaction;
use App\Models\BranchEarning;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionReportController extends Controller
{
    /**
     * عرض تقرير العمولات.
     */
    public function index(Request $request): View
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth();
        $dateTo = $request->date_to ?? now()->endOfMonth();

        $commissions = CommissionTransaction::with(['subOrder.order', 'branch.user'])
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->when($request->branch_id, fn($q) => $q->where('branch_id', $request->branch_id))
            ->latest()
            ->paginate(20);

        $summary = [
            'total_commissions' => CommissionTransaction::whereBetween('created_at', [$dateFrom, $dateTo])->sum('commission_amount'),
            'total_orders' => CommissionTransaction::whereBetween('created_at', [$dateFrom, $dateTo])->count(),
            'average_rate' => CommissionTransaction::whereBetween('created_at', [$dateFrom, $dateTo])->avg('commission_rate') ?? 0,
        ];

        $topBranches = CommissionTransaction::with('branch.store')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('branch_id, SUM(commission_amount) as total_commission')
            ->groupBy('branch_id')
            ->orderByDesc('total_commission')
            ->take(5)
            ->get();

        $branches = \App\Models\Branch::with('user')->get();

        return view('admin.commissions.reports.index', compact('commissions', 'summary', 'topBranches', 'branches'));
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