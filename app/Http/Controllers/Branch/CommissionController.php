<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\BranchEarning;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionController extends Controller
{
    /**
     * عرض أرباح الفرع وتفاصيل العمولات.
     */
    public function index(Request $request): View
    {
        $branch = auth()->user()->branch;

        $earnings = BranchEarning::with('subOrder.order')
            ->where('branch_id', $branch->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->latest()
            ->paginate(15);

        $summary = [
            'total_earned' => BranchEarning::where('branch_id', $branch->id)->sum('earning_amount'),
            'pending' => BranchEarning::where('branch_id', $branch->id)->where('status', 'pending')->sum('earning_amount'),
            'available' => BranchEarning::where('branch_id', $branch->id)->where('status', 'available')->sum('earning_amount'),
            'reversed' => BranchEarning::where('branch_id', $branch->id)->where('status', 'reversed')->sum('earning_amount'),
            'total_cost' => BranchEarning::where('branch_id', $branch->id)->sum('total_cost'),
            'total_profit_after_cost' => BranchEarning::where('branch_id', $branch->id)->sum('profit_after_cost'),
        ];

        return view('branch.commissions.index', compact('earnings', 'summary'));
    }

    /**
     * تصدير أرباح الفرع CSV.
     */
    public function export(Request $request): \Illuminate\Http\Response
    {
        $branch = auth()->user()->branch;

        $earnings = BranchEarning::with('subOrder')
            ->where('branch_id', $branch->id)
            ->get();

        $filename = 'branch-earnings-' . now()->format('Y-m-d-His') . '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
        ];

        $columns = [
            'رقم الطلب الفرعي',
            'إجمالي الطلب',
            'تكلفة المنتجات',
            'العمولة',
            'العائد من المنصة',
            'الربح الحقيقي',
            'الحالة',
            'تاريخ',
        ];

        $callback = function () use ($earnings, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($earnings as $e) {
                fputcsv($file, [
                    $e->sub_order_id,
                    $e->order_amount,
                    $e->total_cost ?? 0,
                    $e->commission_amount,
                    $e->earning_amount,
                    $e->profit_after_cost ?? 0,
                    $e->status,
                    $e->created_at->format('Y-m-d'),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}