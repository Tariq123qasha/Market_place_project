<?php

namespace App\Http\Controllers;
use Barryvdh\DomPDF\Facade\Pdf;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
class ReportController extends Controller
{
    public function __construct(protected ReportService $reportService) {}

    /**
     * عرض صفحة التقارير الرئيسية مع إمكانية إنشاء تقرير.
     */
    public function index(Request $request): View
    {
        $reportType = $request->get('type', 'sales');
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->endOfMonth()->format('Y-m-d'));

        $data = $this->generateReportData($reportType, $dateFrom, $dateTo);

        return view('reports.index', array_merge([
            'reportType' => $reportType,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ], $data));
    }

/**
 * تصدير التقرير PDF.
 */
public function exportPdf(Request $request)
{
    $type = $request->get('type', 'sales');
    $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
    $dateTo = $request->get('date_to', now()->endOfMonth()->format('Y-m-d'));

    $data = $this->generateReportData($type, $dateFrom, $dateTo);

    $pdf = Pdf::loadView('reports.pdf.template', [
        'type' => $type,
        'dateFrom' => $dateFrom,
        'dateTo' => $dateTo,
        'data' => $data,
    ]);

    $fileName = "report-{$type}-{$dateFrom}-to-{$dateTo}.pdf";

    return $pdf->download($fileName);
}
    /**
     * توليد بيانات التقرير حسب النوع.
     */
    private function generateReportData(string $type, string $dateFrom, string $dateTo): array
    {
        return match ($type) {
            'sales' => $this->getSalesReport($dateFrom, $dateTo),
            'financial' => $this->getFinancialReport($dateFrom, $dateTo),
            'products' => $this->getProductsReport($dateFrom, $dateTo),
            'customers' => $this->getCustomersReport($dateFrom, $dateTo),
            default => [],
        };
    }

    private function getSalesReport(string $dateFrom, string $dateTo): array
    {
        $sales = \App\Models\SubOrder::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as orders, SUM(grand_total) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $summary = \App\Models\SubOrder::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('COUNT(*) as total_orders, SUM(grand_total) as total_sales, AVG(grand_total) as avg_order')
            ->first();

        return [
            'sales' => $sales,
            'summary' => $summary,
        ];
    }

    private function getFinancialReport(string $dateFrom, string $dateTo): array
    {
        $commissions = \App\Models\CommissionTransaction::whereBetween('created_at', [$dateFrom, $dateTo])
            ->sum('commission_amount');

        $refunds = \App\Models\Transaction::where('type', 'refund')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->sum('amount');

        $payments = \App\Models\Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('payment_method, SUM(grand_total) as total')
            ->groupBy('payment_method')
            ->get();

        return [
            'commissions' => $commissions,
            'refunds' => $refunds,
            'payments' => $payments,
        ];
    }

    private function getProductsReport(string $dateFrom, string $dateTo): array
    {
        $topProducts = \App\Models\Product::withCount(['orderItems as total_sold' => function ($q) use ($dateFrom, $dateTo) {
                $q->whereHas('subOrder', fn($sq) => $sq->whereBetween('created_at', [$dateFrom, $dateTo]));
            }])
            ->withSum(['orderItems as total_revenue' => function ($q) use ($dateFrom, $dateTo) {
                $q->whereHas('subOrder', fn($sq) => $sq->whereBetween('created_at', [$dateFrom, $dateTo]));
            }], 'line_total')
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        return ['topProducts' => $topProducts];
    }

    private function getCustomersReport(string $dateFrom, string $dateTo): array
    {
        $newCustomers = \App\Models\User::where('user_type', 'customer')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->count();

   // ✅ الكود الصحيح
$topCustomers = \App\Models\Customer::query()
    ->withSum(
        ['orders' => fn($q) => $q->where('payment_status', 'paid')],
        'grand_total'
    )
    ->orderByDesc('orders_sum_grand_total')
    ->take(10)
    ->get();

        return [
            'newCustomers' => $newCustomers,
            'topCustomers' => $topCustomers,
        ];
    }

    /**
     * تصدير التقرير CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $type = $request->get('type', 'sales');
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->endOfMonth()->format('Y-m-d'));

        $filename = "report-{$type}-{$dateFrom}-to-{$dateTo}.csv";
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
        ];

        $callback = function () use ($type, $dateFrom, $dateTo) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['التقرير', $type, 'من', $dateFrom, 'إلى', $dateTo]);

            // بيانات حسب النوع
            if ($type === 'sales') {
                $sales = \App\Models\SubOrder::where('status', '!=', 'cancelled')
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->selectRaw('DATE(created_at) as date, COUNT(*) as orders, SUM(grand_total) as total')
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get();

                fputcsv($file, ['التاريخ', 'عدد الطلبات', 'إجمالي المبيعات']);
                foreach ($sales as $s) {
                    fputcsv($file, [$s->date, $s->orders, $s->total]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}