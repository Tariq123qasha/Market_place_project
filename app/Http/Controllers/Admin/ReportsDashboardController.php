<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsDashboardController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    /**
     * عرض لوحة تحكم المشرف مع جميع الإحصائيات.
     */
    public function dashboard(Request $request): View
{
    $range    = $request->get('range', 'today');
    $dateFrom = $request->get('date_from');
    $dateTo   = $request->get('date_to');

    if ($range === 'custom' && (!$dateFrom || !$dateTo)) {
        $range = 'today';
    }

    $data = $this->reportService->getAdminDashboard($range, $dateFrom, $dateTo);

    // ✅ [جديد] إذا كان طلب AJAX، أرجع الـ Partial فقط
    // لكن يجب أن يكون بنفس هيكل الحاوية حتى يعمل الاستخراج
    return view('admin.reports.dashboard', $data);
}
}