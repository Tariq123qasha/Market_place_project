<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsDashboardController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    public function dashboard(Request $request): View
    {
        $branch = auth()->user()->branch;

        if (!$branch) {
            abort(403, 'حساب الفرع غير موجود');
        }

        // استخراج النطاق الزمني من الطلب
        $range = $request->get('range');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        // الحصول على بيانات لوحة التحكم مع النطاق
        $data = $this->reportService->getBranchDashboard($branch, $range, $dateFrom, $dateTo);

        return view('branch.reports.dashboard', $data);
    }
}