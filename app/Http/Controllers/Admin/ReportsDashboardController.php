<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class ReportsDashboardController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    public function dashboard(Request $request): View|JsonResponse
    {
        $range    = $request->get('range', 'today');
        $dateFrom = $request->get('date_from');
        $dateTo   = $request->get('date_to');

        if ($range === 'custom' && (!$dateFrom || !$dateTo)) {
            $range = 'today';
        }

        $data = $this->reportService->getAdminDashboard($range, $dateFrom, $dateTo);

        // جلب بيانات المخططات الإضافية
        $data['paymentChart']      = $this->reportService->getPaymentBreakdown($range, $dateFrom, $dateTo);
        $data['categoryChart']     = $this->reportService->getCategorySalesChart($range, $dateFrom, $dateTo);
        $data['userGrowthChart']   = $this->reportService->getUserGrowthChart(30);
        $data['branchStatusChart'] = $this->reportService->getBranchStatusChart();
        $data['topBranchesChart']  = $this->reportService->getTopBranchesChart(5);
        $data['topProductsChart']  = $this->reportService->getTopProductsChart(5);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'stats'   => $data['stats'],
                'charts'  => [
                    'sales'        => ['labels' => $data['salesChart']['labels'], 'data' => $data['salesChart']['datasets'][0]['data']],
                    'status'       => $data['ordersByStatus'],
                    'payment'      => $data['paymentChart'],
                    'category'     => $data['categoryChart'],
                    'userGrowth'   => $data['userGrowthChart'],
                    'branchStatus' => $data['branchStatusChart'],
                    'topBranches'  => $data['topBranchesChart'],
                    'topProducts'  => $data['topProductsChart'],
                ],
                'tables'  => [
                    'recentOrders' => view('admin.reports.partials._recent-orders', ['recentOrders' => $data['recentOrders']])->render(),
                    'alerts'       => view('admin.reports.partials._alerts', ['alerts' => $data['alerts'], 'lowStockProducts' => $data['lowStockProducts']])->render(),
                ]
            ]);
        }

        return view('admin.reports.dashboard', array_merge($data, [
            'paymentChart'      => $data['paymentChart'],
            'categoryChart'     => $data['categoryChart'],
            'userGrowthChart'   => $data['userGrowthChart'],
            'branchStatusChart' => $data['branchStatusChart'],
            'topBranchesChart'  => $data['topBranchesChart'],
            'topProductsChart'  => $data['topProductsChart'],
        ]));
    }
}