<?php

namespace App\Services;

use App\Models\Category;
use App\Models\DailySalesSummary;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Branch;
use App\Models\BranchEarning;
use App\Models\Wallet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ReportService
{
    /**
     * ═══════════════════════════════════════════════════════════════
     * 1) لوحة تحكم المشرف (Dashboard)
     * ═══════════════════════════════════════════════════════════════
     */
   public function getAdminDashboard(?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
{
    $range = $range ?? 'today';

    // ✅ 1. الإحصائيات (Cache آمن - لأنها Array من الأرقام)
    $stats = Cache::remember('admin_stats_v3', 300, fn () => $this->computeAdminStats());

    // ✅ 2. المخططات (Cache آمن - Arrays)
    $salesChart     = $this->getDailySalesChart(30, null, $range, $dateFrom, $dateTo);
    $ordersByStatus = $this->getOrdersByStatus($range, $dateFrom, $dateTo);

    // ⚠️ 3. المجموعات (بدون Cache - لحل مشكلة unserialize في Termux)
    $topBranches      = $this->getTopBranches(10);
    $topProducts      = $this->getTopProducts(10);
    $lowStockProducts = $this->getLowStockProducts(5);

    $alerts = Cache::remember('admin_alerts_v3', 120, fn () => $this->getAdminAlerts());

    $recentOrders = Order::with(['customer.user'])
        ->select('id', 'order_number', 'customer_id', 'grand_total', 'status', 'created_at')
        ->latest()
        ->take(10)
        ->get();

    return [
        'stats'            => $stats,
        'salesChart'       => $salesChart,
        'ordersByStatus'   => $ordersByStatus,
        'topBranches'      => $topBranches,
        'topProducts'      => $topProducts,
        'recentOrders'     => $recentOrders,
        'lowStockProducts' => $lowStockProducts,
        'alerts'           => $alerts,
        'range'            => $range,
        'dateFrom'         => $dateFrom,
        'dateTo'           => $dateTo,
    ];
}

    /**
     * حساب الإحصائيات الرقمية (scalars فقط - آمنة للـ Cache)
     */
    private function computeAdminStats(): array
    {
        $today       = now()->today();
        $thisMonth   = now()->startOfMonth();
        $lastMonth   = now()->subMonth()->startOfMonth();

        // ✅ عدّادات مبسطة (يمكن دمجها في استعلامات aggregated لاحقاً)
        $totalUsers       = User::count();
        $totalCustomers   = User::where('user_type', 'customer')->count();
        $totalBranches    = Branch::where('status', 'active')->count();
        $pendingBranches  = Branch::where('status', 'pending')->count();
        $totalProducts    = Product::where('status', 'active')->count();

        // ✅ إحصائيات اليوم (منفصلة عن range - عنوانها "اليوم" في الـ Blade)
        $ordersToday   = Order::whereDate('created_at', $today)->count();
        $revenueToday  = (float) Order::whereDate('created_at', $today)
            ->where('payment_status', 'paid')
            ->sum('grand_total');

        // ✅ إيرادات الشهر الحالي/الماضي (لحساب النمو)
        $revenueThisMonth = (float) Order::where('created_at', '>=', $thisMonth)
            ->where('payment_status', 'paid')
            ->sum('grand_total');

        $revenueLastMonth = (float) Order::where('created_at', '>=', $lastMonth)
            ->where('created_at', '<', $thisMonth)
            ->where('payment_status', 'paid')
            ->sum('grand_total');

        // ✅ المستخدمون هذا الشهر/الماضي (لحساب users_growth المطلوب في الـ Blade)
        $usersThisMonth = User::where('created_at', '>=', $thisMonth)->count();
        $usersLastMonth = User::where('created_at', '>=', $lastMonth)
            ->where('created_at', '<', $thisMonth)
            ->count();

        // ✅ الطلبات هذا الشهر/الماضي (لحساب orders_growth)
        $ordersThisMonth = Order::where('created_at', '>=', $thisMonth)->count();
        $ordersLastMonth = Order::where('created_at', '>=', $lastMonth)
            ->where('created_at', '<', $thisMonth)
            ->count();

        return [
            'total_users'         => $totalUsers,
            'total_customers'     => $totalCustomers,
            'total_branches'      => $totalBranches,
            'pending_branches'    => $pendingBranches,
            'total_products'      => $totalProducts,
            'total_orders_today'  => $ordersToday,
            'revenue_today'       => $revenueToday,
            'revenue_this_month'  => $revenueThisMonth,
            'revenue_last_month'  => $revenueLastMonth,
            'users_growth'        => $this->calculateGrowth($usersThisMonth, $usersLastMonth),
            'revenue_growth'      => $this->calculateGrowth($revenueThisMonth, $revenueLastMonth),
            'orders_growth'       => $this->calculateGrowth($ordersThisMonth, $ordersLastMonth),
        ];
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 2) لوحة تحكم الفرع
     * ═══════════════════════════════════════════════════════════════
     */
    public function getBranchDashboard(Branch $branch, ?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $cacheKey = "branch_dashboard_{$branch->id}_{$range}_{$dateFrom}_{$dateTo}";

        return Cache::remember($cacheKey, 300, function () use ($branch, $range, $dateFrom, $dateTo) {
            [$from, $to] = $this->getDateRangeFromRequest($range, $dateFrom, $dateTo);

            $thisMonth = now()->startOfMonth();
            $lastMonth = now()->subMonth()->startOfMonth();

            $stats = [
                'total_products'      => $branch->products()->count(),
                'active_products'     => $branch->products()->where('status', 'active')->count(),
                'total_orders'        => $branch->subOrders()->count(),
                'orders_today'        => $branch->subOrders()->whereDate('created_at', now()->today())->count(),
                'revenue_this_month'  => $branch->subOrders()->where('created_at', '>=', $thisMonth)->sum('grand_total'),
                'revenue_last_month'  => $branch->subOrders()->where('created_at', '>=', $lastMonth)
                    ->where('created_at', '<', $thisMonth)->sum('grand_total'),
                'average_rating'      => $branch->average_rating ?? 0,
                'total_reviews'       => $branch->total_reviews ?? 0,
            ];

            $stats['revenue_growth'] = $this->calculateGrowth($stats['revenue_this_month'], $stats['revenue_last_month']);

            $salesChart         = $this->getBranchDailySalesChart($branch, 30, $range, $dateFrom, $dateTo);
            $ordersByStatus     = $this->getBranchOrdersByStatus($branch, $range, $dateFrom, $dateTo);
            $topProducts        = $this->getBranchTopProducts($branch, 5);
            $lowStockProducts   = $this->getBranchLowStockProducts($branch);

            $earningsSummary = [
                'pending'      => $branch->user->wallet?->pending_balance ?? 0,
                'available'    => $branch->user->wallet?->available_balance ?? 0,
                'total_earned' => $branch->user->wallet?->total_earned ?? 0,
                'total_cost'   => BranchEarning::where('branch_id', $branch->id)->sum('total_cost'),
                'total_profit' => BranchEarning::where('branch_id', $branch->id)->sum('profit_after_cost'),
            ];

            $recentOrders = $branch->subOrders()
                ->with('order.customer.user')
                ->latest()
                ->take(10)
                ->get();

            $recentReviews = Review::whereHas('product', fn($q) => $q->where('branch_id', $branch->id))
                ->with('product', 'customer.user')
                ->approved()
                ->latest()
                ->take(5)
                ->get();

            return [
                'stats'            => $stats,
                'salesChart'       => $salesChart,
                'ordersByStatus'   => $ordersByStatus,
                'topProducts'      => $topProducts,
                'lowStockProducts' => $lowStockProducts,
                'earningsSummary'  => $earningsSummary,
                'recentOrders'     => $recentOrders,
                'recentReviews'    => $recentReviews,
                'range'            => $range,
                'dateFrom'         => $dateFrom,
                'dateTo'           => $dateTo,
            ];
        });
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 3) تحديد النطاق الزمني
     * ═══════════════════════════════════════════════════════════════
     */
    private function getDateRangeFromRequest(?string $range, ?string $dateFrom, ?string $dateTo): array
    {
        $range = $range ?? 'today';

        switch ($range) {
            case 'today':
                $from = now()->startOfDay();
                $to   = now()->endOfDay();
                break;
            case 'week':
                $from = now()->subDays(6)->startOfDay();
                $to   = now()->endOfDay();
                break;
            case 'month':
                $from = now()->subDays(29)->startOfDay();
                $to   = now()->endOfDay();
                break;
            case 'custom':
                if ($dateFrom && $dateTo) {
                    $from = Carbon::parse($dateFrom)->startOfDay();
                    $to   = Carbon::parse($dateTo)->endOfDay();
                } else {
                    $from = now()->startOfDay();
                    $to   = now()->endOfDay();
                }
                break;
            default:
                $from = now()->startOfDay();
                $to   = now()->endOfDay();
        }

        return [$from, $to];
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 4) رسم المبيعات اليومية (مع Fallback وتعبئة الأيام الفارغة)
     * ═══════════════════════════════════════════════════════════════
     */
   public function getDailySalesChart(int $days = 30, ?int $branchId = null, ?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
{
    [$from, $to] = $this->getDateRangeFromRequest($range, $dateFrom, $dateTo);

    // ✅ قراءة البيانات الحية مباشرة من الطلبات لضمان دقة اللحظة
    $orderQuery = SubOrder::where('status', '!=', 'cancelled')
        ->whereBetween('created_at', [$from, $to]);

    if ($branchId) {
        $orderQuery->where('branch_id', $branchId);
    }

    $rawSales = $orderQuery
        ->selectRaw('DATE(created_at) as date, SUM(grand_total) as total, COUNT(*) as orders')
        ->groupBy('date')
        ->get()
        ->keyBy('date');

    $labels     = [];
    $dataSales  = [];
    $dataOrders = [];

    // ✅ تعبئة كل الأيام (حتى الفارغة = 0) لتظهر كخط متصل
    foreach (CarbonPeriod::create($from, $to) as $date) {
        $dateStr      = $date->format('Y-m-d');
        $labels[]     = $dateStr;
        $dataSales[]  = (float) ($rawSales[$dateStr]->total ?? 0);
        $dataOrders[] = (int)   ($rawSales[$dateStr]->orders ?? 0);
    }

    return [
        'labels'   => $labels,
        'datasets' => [
            [
                'label'           => 'المبيعات',
                'data'            => $dataSales,
                'borderColor'     => '#4CAF50',
                'backgroundColor' => 'rgba(76, 175, 80, 0.1)',
            ],
            [
                'label'           => 'الطلبات',
                'data'            => $dataOrders,
                'borderColor'     => '#2196F3',
                'backgroundColor' => 'rgba(33, 150, 243, 0.1)',
                'yAxisID'         => 'y1',
            ],
        ],
    ];
}

    /**
     * ═══════════════════════════════════════════════════════════════
     * 5) رسم مبيعات الفرع (بنفس منطق Admin)
     * ═══════════════════════════════════════════════════════════════
     */
    public function getBranchDailySalesChart(Branch $branch, int $days = 30, ?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        return $this->getDailySalesChart($days, $branch->id, $range, $dateFrom, $dateTo);
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 6) تقارير أخرى (CSV/PDF) — كما هي
     * ═══════════════════════════════════════════════════════════════
     */
    public function generateReportData(string $type, string $dateFrom, string $dateTo): array
    {
        return match ($type) {
            'sales'     => $this->getSalesReportData($dateFrom, $dateTo),
            'financial' => $this->getFinancialReportData($dateFrom, $dateTo),
            'products'  => $this->getProductsReportData($dateFrom, $dateTo),
            'customers' => $this->getCustomersReportData($dateFrom, $dateTo),
            default     => [],
        };
    }

    private function getSalesReportData(string $dateFrom, string $dateTo): array
    {
        $sales = SubOrder::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as orders, SUM(grand_total) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'headers' => ['التاريخ', 'عدد الطلبات', 'إجمالي المبيعات'],
            'rows'    => $sales->map(fn($s) => [$s->date, $s->orders, number_format($s->total, 2)])->toArray(),
        ];
    }

    private function getFinancialReportData(string $dateFrom, string $dateTo): array
    {
        $commissions = \App\Models\CommissionTransaction::whereBetween('created_at', [$dateFrom, $dateTo])
            ->sum('commission_amount');

        $refunds = \App\Models\Transaction::where('type', 'refund')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->sum('amount');

        return [
            'headers' => ['البند', 'القيمة'],
            'rows'    => [
                ['إجمالي العمولات',  number_format($commissions, 2)],
                ['إجمالي المستردات', number_format($refunds, 2)],
            ],
        ];
    }

    private function getProductsReportData(string $dateFrom, string $dateTo): array
    {
        $products = Product::withCount(['orderItems as total_sold' => function ($q) use ($dateFrom, $dateTo) {
                $q->whereHas('subOrder', fn($sq) => $sq->whereBetween('created_at', [$dateFrom, $dateTo]));
            }])
            ->withSum(['orderItems as total_revenue' => function ($q) use ($dateFrom, $dateTo) {
                $q->whereHas('subOrder', fn($sq) => $sq->whereBetween('created_at', [$dateFrom, $dateTo]));
            }], 'line_total')
            ->orderByDesc('total_sold')
            ->take(20)
            ->get();

        return [
            'headers' => ['المنتج', 'عدد المبيعات', 'الإيراد'],
            'rows'    => $products->map(fn($p) => [$p->name, $p->total_sold, number_format($p->total_revenue, 2)])->toArray(),
        ];
    }

    private function getCustomersReportData(string $dateFrom, string $dateTo): array
    {
        $customers = \App\Models\Customer::query()
            ->withSum(['orders as total_spent' => function ($q) use ($dateFrom, $dateTo) {
                $q->where('payment_status', 'paid')
                  ->whereBetween('created_at', [$dateFrom, $dateTo]);
            }], 'grand_total')
            ->with('user')
            ->orderByDesc('total_spent')
            ->take(20)
            ->get();

        return [
            'headers' => ['العميل', 'إجمالي المشتريات'],
            'rows'    => $customers->map(fn($c) => [
                optional($c->user)->full_name ?? "عميل #{$c->id}",
                number_format($c->total_spent ?? 0, 2),
            ])->toArray(),
        ];
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 7) الطلبات حسب الحالة (Admin)
     * ═══════════════════════════════════════════════════════════════
     */
    public function getOrdersByStatus(?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        [$from, $to] = $this->getDateRangeFromRequest($range, $dateFrom, $dateTo);

        $statuses = Order::whereBetween('created_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn($item) => [$item->status => $item->count]);

        $labels = [
            'pending_payment' => 'بانتظار الدفع',
            'confirmed'       => 'مؤكد',
            'processing'      => 'قيد التجهيز',
            'shipped'         => 'تم الشحن',
            'delivered'       => 'تم التسليم',
            'cancelled'       => 'ملغي',
            'returned'        => 'مرتجع',
            'refunded'        => 'مسترجع',
        ];

        $data   = [];
        $colors = [];

        foreach ($labels as $key => $label) {
            $data[]   = $statuses[$key] ?? 0;
            $colors[] = match ($key) {
                'pending_payment' => '#9E9E9E',
                'confirmed'       => '#2196F3',
                'processing'      => '#FF9800',
                'shipped'         => '#3F51B5',
                'delivered'       => '#4CAF50',
                'cancelled'       => '#F44336',
                'returned'        => '#FF5722',
                'refunded'        => '#795548',
                default           => '#CCCCCC',
            };
        }

        return [
            'labels' => array_values($labels),
            'data'   => $data,
            'colors' => $colors,
        ];
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 8) الطلبات حسب الحالة (Branch)
     * ═══════════════════════════════════════════════════════════════
     */
    public function getBranchOrdersByStatus(Branch $branch, ?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        [$from, $to] = $this->getDateRangeFromRequest($range, $dateFrom, $dateTo);

        $statuses = $branch->subOrders()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn($item) => [$item->status => $item->count]);

        $labels = [
            'pending'    => 'قيد الانتظار',
            'confirmed'  => 'مؤكد',
            'processing' => 'قيد التجهيز',
            'shipped'    => 'تم الشحن',
            'delivered'  => 'تم التسليم',
            'cancelled'  => 'ملغي',
            'returned'   => 'مرتجع',
            'refunded'   => 'مسترجع',
        ];

        $data   = [];
        $colors = [];

        foreach ($labels as $key => $label) {
            $data[]   = $statuses[$key] ?? 0;
            $colors[] = match ($key) {
                'pending'    => '#9E9E9E',
                'confirmed'  => '#2196F3',
                'processing' => '#FF9800',
                'shipped'    => '#3F51B5',
                'delivered'  => '#4CAF50',
                'cancelled'  => '#F44336',
                'returned'   => '#FF5722',
                'refunded'   => '#795548',
                default      => '#CCCCCC',
            };
        }

        return [
            'labels' => array_values($labels),
            'data'   => $data,
            'colors' => $colors,
        ];
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 9) أعلى الفروع / المنتجات / المخزون
     * ═══════════════════════════════════════════════════════════════
     */
    public function getTopBranches(int $limit = 10): Collection
    {
        return Branch::with('store')
            ->where('status', 'active')
            ->withSum(['subOrders as total_sales' => function ($query) {
                $query->where('status', '!=', 'cancelled');
            }], 'grand_total')
            ->orderByDesc('total_sales')
            ->take($limit)
            ->get();
    }

    public function getTopProducts(int $limit = 10): Collection
    {
        return Product::withCount(['orderItems as total_sold' => function ($query) {
                $query->whereHas('subOrder', fn($q) => $q->where('status', '!=', 'cancelled'));
            }])
            ->withSum(['orderItems as total_revenue' => function ($query) {
                $query->whereHas('subOrder', fn($q) => $q->where('status', '!=', 'cancelled'));
            }], 'line_total')
            ->where('status', 'active')
            ->orderByDesc('total_sold')
            ->take($limit)
            ->get();
    }

    public function getBranchTopProducts(Branch $branch, int $limit = 5): Collection
    {
        return Product::withCount(['orderItems as total_sold' => function ($query) {
                $query->whereHas('subOrder', fn($q) => $q->where('status', '!=', 'cancelled'));
            }])
            ->withSum(['orderItems as total_revenue' => function ($query) {
                $query->whereHas('subOrder', fn($q) => $q->where('status', '!=', 'cancelled'));
            }], 'line_total')
            ->where('branch_id', $branch->id)
            ->where('status', 'active')
            ->orderByDesc('total_sold')
            ->take($limit)
            ->get();
    }

    public function getLowStockProducts(int $limit = 5): Collection
    {
        return Product::with('variants')
            ->whereHas('variants', function ($q) {
                $q->where('quantity', '<=', 5)->where('quantity', '>', 0);
            })
            ->where('status', 'active')
            ->take($limit)
            ->get();
    }

    public function getBranchLowStockProducts(Branch $branch): Collection
    {
        return Product::with('variants')
            ->where('branch_id', $branch->id)
            ->whereHas('variants', function ($q) {
                $q->where('quantity', '<=', 5)->where('quantity', '>', 0);
            })
            ->where('status', 'active')
            ->get();
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 10) توزيع طرق الدفع + التنبيهات
     * ═══════════════════════════════════════════════════════════════
     */
    public function getPaymentBreakdown(?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        [$from, $to] = $this->getDateRangeFromRequest($range, $dateFrom, $dateTo);

        $payments = Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('payment_method, COUNT(*) as count, SUM(grand_total) as total')
            ->groupBy('payment_method')
            ->get();

        $labels = [];
        $data   = [];
        $colors = ['#4CAF50', '#2196F3', '#FF9800', '#9C27B0'];
        $i      = 0;

        foreach ($payments as $payment) {
            $labels[] = match ($payment->payment_method) {
                'card'              => 'بطاقة',
                'cash_on_delivery'  => 'دفع عند الاستلام',
                'wallet'            => 'محفظة',
                default             => $payment->payment_method,
            };
            $data[] = $payment->total;
            $i++;
        }

        return [
            'labels' => $labels,
            'data'   => $data,
            'colors' => array_slice($colors, 0, count($labels)),
        ];
    }

    public function getAdminAlerts(): array
    {
        $alerts = [];

        $pendingBranches = Branch::where('status', 'pending')->count();
        if ($pendingBranches > 0) {
            $alerts[] = [
                'type'    => 'warning',
                'message' => "{$pendingBranches} فرع بانتظار المراجعة",
            ];
        }

        $lowStock = Product::whereHas('variants', fn($q) => $q->where('quantity', '<=', 5)->where('quantity', '>', 0))
            ->where('status', 'active')
            ->count();
        if ($lowStock > 0) {
            $alerts[] = [
                'type'    => 'danger',
                'message' => "{$lowStock} منتج منخفض المخزون",
            ];
        }

        $inactiveBranches = Branch::where('last_active_at', '<', now()->subDays(7))->count();
        if ($inactiveBranches > 0) {
            $alerts[] = [
                'type'    => 'info',
                'message' => "{$inactiveBranches} فرع لم يسجل دخول منذ 7 أيام",
            ];
        }

        return $alerts;
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 11) الأدوات المساعدة
     * ═══════════════════════════════════════════════════════════════
     */
    private function calculateGrowth(float $current, float $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100 : 0;
        }
        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * ✅ إبطال Cache لوحة التحكم (يُستدعى من Observer عند تغيير الطلبات/الفروع/المنتجات)
     */
    public function clearDashboardCache(): void
    {
        foreach (['today', 'week', 'month'] as $r) {
            Cache::forget("admin_dash_v3_{$r}");
        }

        Cache::forget('admin_stats_v3');
        Cache::forget('admin_top_branches_v3');
        Cache::forget('admin_top_products_v3');
        Cache::forget('admin_low_stock_v3');
        Cache::forget('admin_alerts_v3');
    }

    /**
     * ═══════════════════════════════════════════════════════════════
     * 12) تجميع المبيعات اليومية (Cron)
     * ═══════════════════════════════════════════════════════════════
     */
    public function aggregateDailySales(?string $date = null): void
    {
        $date = $date ?: now()->yesterday()->format('Y-m-d');

        $this->aggregateForDate($date, null);

        Branch::where('status', 'active')->chunk(100, function ($branches) use ($date) {
            foreach ($branches as $branch) {
                $this->aggregateForDate($date, $branch->id);
            }
        });
    }

    private function aggregateForDate(string $date, ?int $branchId): void
    {
        $dateObj = Carbon::parse($date)->startOfDay();

        $query = SubOrder::whereDate('created_at', $dateObj)
            ->where('status', '!=', 'cancelled');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $stats = $query->selectRaw('
            COUNT(*) as total_orders,
            COALESCE(SUM(subtotal), 0) as gross_sales,
            COALESCE(SUM(discount_total), 0) as discounts,
            COALESCE(SUM(grand_total), 0) as net_sales,
            COALESCE(SUM(shipping_total), 0) as shipping_revenue,
            COALESCE(SUM(tax_total), 0) as tax_collected,
            COALESCE(SUM(commission_amount), 0) as commissions
        ')->first();

        $refunds = (clone $query)->where('status', 'returned')->sum('grand_total');

        DailySalesSummary::updateOrCreate(
            ['date' => $dateObj->format('Y-m-d'), 'branch_id' => $branchId],
            [
                'total_orders'     => $stats->total_orders ?? 0,
                'gross_sales'      => $stats->gross_sales ?? 0,
                'discounts'        => $stats->discounts ?? 0,
                'net_sales'        => $stats->net_sales ?? 0,
                'shipping_revenue' => $stats->shipping_revenue ?? 0,
                'tax_collected'    => $stats->tax_collected ?? 0,
                'commissions'      => $stats->commissions ?? 0,
                'refunds'          => $refunds ?? 0,
                'net_revenue'      => ($stats->net_sales ?? 0) - ($refunds ?? 0),
            ]
        );
    }
        /**
     * ✅ مخطط أفضل الفروع (أعلى 5)
     */
    public function getTopBranchesChart(int $limit = 5): array
    {
        return $this->getTopBranches($limit)
            ->map(fn($b) => [
                'name'  => \Illuminate\Support\Str::limit($b->store->name ?? 'فرع', 15),
                'value' => (float) ($b->total_sales ?? 0)
            ])->toArray();
    }

    /**
     * ✅ مخطط أفضل المنتجات (أعلى 5)
     */
    public function getTopProductsChart(int $limit = 5): array
    {
        return $this->getTopProducts($limit)
            ->map(fn($p) => [
                'name'  => \Illuminate\Support\Str::limit($p->name, 15),
                'value' => (float) ($p->total_revenue ?? 0)
            ])->toArray();
    }
        /**
     * ✅ مخطط مبيعات التصنيفات (أعلى 5)
     */
    public function getCategorySalesChart(?string $range = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        [$from, $to] = $this->getDateRangeFromRequest($range, $dateFrom, $dateTo);

        $data = DB::table('order_items')
            ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('sub_orders.created_at', [$from, $to])
            ->where('sub_orders.status', '!=', 'cancelled')
            ->selectRaw('categories.name as name, SUM(order_items.line_total) as value')
            ->groupBy('categories.name')
            ->orderByDesc('value')
            ->limit(5)
            ->get();

        return $data->map(fn($item) => ['name' => $item->name, 'value' => (float) $item->value])->toArray();
    }

    /**
     * ✅ مخطط نمو المستخدمين (آخر 30 يوم)
     */
    public function getUserGrowthChart(int $days = 30): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $to = now()->endOfDay();

        $users = User::whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->get()
            ->keyBy('date');

        $labels = [];
        $data = [];

        foreach (CarbonPeriod::create($from, $to) as $date) {
            $dateStr = $date->format('Y-m-d');
            $labels[] = $dateStr;
            $data[] = (int) ($users[$dateStr]->count ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * ✅ مخطط توزيع حالات الفروع
     */
    public function getBranchStatusChart(): array
    {
        return [
            ['name' => 'نشط', 'value' => Branch::where('status', 'active')->count(), 'itemStyle' => ['color' => '#10b981']],
            ['name' => 'قيد المراجعة', 'value' => Branch::where('status', 'pending')->count(), 'itemStyle' => ['color' => '#f59e0b']],
            ['name' => 'موقوف', 'value' => Branch::where('status', 'suspended')->count(), 'itemStyle' => ['color' => '#f97316']],
            ['name' => 'محظور', 'value' => Branch::where('status', 'banned')->count(), 'itemStyle' => ['color' => '#f43f5e']],
        ];
    }
}