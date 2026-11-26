@extends('layouts.app')
@section('title', 'لوحة تحكم المشرف - التقارير')

@php
    $statItems = [
        ['id' => 'stat-users',    'title' => 'المستخدمين',       'value' => $stats['total_users'] ?? 0,        'icon' => 'fa-users',           'color' => 'indigo'],
        ['id' => 'stat-branches', 'title' => 'الفروع النشطة',    'value' => $stats['total_branches'] ?? 0,     'icon' => 'fa-store',           'color' => 'emerald'],
        ['id' => 'stat-products', 'title' => 'المنتجات النشطة',  'value' => $stats['total_products'] ?? 0,     'icon' => 'fa-box',             'color' => 'violet'],
        ['id' => 'stat-orders',   'title' => 'طلبات اليوم',      'value' => $stats['total_orders_today'] ?? 0, 'icon' => 'fa-shopping-cart',   'color' => 'amber'],
        ['id' => 'stat-revenue',  'title' => 'إيرادات اليوم',    'value' => round($stats['revenue_today'] ?? 0, 0), 'icon' => 'fa-money-bill-wave', 'color' => 'rose'],
        ['id' => 'stat-month',    'title' => 'إيرادات الشهر',    'value' => round($stats['revenue_this_month'] ?? 0, 0), 'icon' => 'fa-calendar-alt', 'color' => 'sky'],
        ['id' => 'stat-customers','title' => 'إجمالي العملاء',   'value' => $stats['total_customers'] ?? 0,    'icon' => 'fa-user-friends',    'color' => 'cyan'],
        ['id' => 'stat-pending',  'title' => 'فروع قيد المراجعة','value' => $stats['pending_branches'] ?? 0,   'icon' => 'fa-clock',           'color' => 'orange'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="reportsDashboard()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="لوحة التحكم والتقارير"
            subtitle="نظرة شاملة ومتقدمة على أداء المنصة"
            icon="fa-chart-pie"
            color="indigo"
        >
            <x-slot:actions>
                <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-5 bg-white/10 hover:bg-white/20 text-white font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-file-alt text-xs"></i> التقارير المتقدمة
                </a>
            </x-slot:actions>
        </x-hero>

        {{-- الفلاتر --}}
        <x-filters id="filterForm" @submit.prevent="fetchData()" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">النطاق الزمني</label>
                <x-smart-select name="range" :items="[['id' => 'today', 'name' => 'اليوم'], ['id' => 'week', 'name' => 'آخر 7 أيام'], ['id' => 'month', 'name' => 'آخر 30 يوم']]" :selected-id="request('range', 'today')" placeholder="اختر النطاق" empty-label="افتراضي" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">من تاريخ</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition" dir="ltr">
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition" dir="ltr">
            </div>
        </x-filters>

        {{-- حاوية المحتوى --}}
        <div class="relative min-h-[500px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث التقارير..." rounded="rounded-3xl" />
            
            <div class="space-y-6">
                {{-- Stats (8 cards) --}}
                <x-stats-grid :items="$statItems" />

                {{-- Charts (8 charts) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6">
                    {{-- Sales Chart (Large) --}}
                    <div class="md:col-span-2 xl:col-span-2 bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[350px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">المبيعات والطلبات خلال الفترة</h3>
                        <div id="salesChart" class="w-full flex-1"></div>
                    </div>
                    {{-- Status Chart --}}
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[350px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">حالات الطلبات</h3>
                        <div id="statusChart" class="w-full flex-1"></div>
                    </div>
                    
                    {{-- Payment, Category, User Growth --}}
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[300px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">طرق الدفع</h3>
                        <div id="paymentChart" class="w-full flex-1"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[300px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">مبيعات التصنيفات</h3>
                        <div id="categoryChart" class="w-full flex-1"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[300px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">نمو المستخدمين (30 يوم)</h3>
                        <div id="userGrowthChart" class="w-full flex-1"></div>
                    </div>

                    {{-- Branch Status, Top Branches, Top Products --}}
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[300px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">حالة الفروع</h3>
                        <div id="branchStatusChart" class="w-full flex-1"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[300px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">أفضل 5 فروع مبيعاً</h3>
                        <div id="topBranchesChart" class="w-full flex-1"></div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 flex flex-col h-[300px]">
                        <h3 class="text-xs font-bold text-slate-700 mb-2">أفضل 5 منتجات مبيعاً</h3>
                        <div id="topProductsChart" class="w-full flex-1"></div>
                    </div>
                </div>

                {{-- Tables --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mt-6">
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                        <h2 class="font-bold text-slate-900 text-sm mb-4 border-b pb-3">أحدث الطلبات</h2>
                        <div id="recent-orders-container">
                            @include('admin.reports.partials._recent-orders', ['recentOrders' => $recentOrders])
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                        <h2 class="font-bold text-slate-900 text-sm mb-4 border-b pb-3">التنبيهات والمخزون</h2>
                        <div id="alerts-container">
                            @include('admin.reports.partials._alerts', ['alerts' => $alerts, 'lowStockProducts' => $lowStockProducts])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.initialDashboardData = {
        sales: { labels: @json($salesChart['labels'] ?? []), data: @json($salesChart['datasets'][0]['data'] ?? []) },
        status: @json($ordersByStatus ?? []),
        payment: @json($paymentChart ?? []),
        category: @json($categoryChart ?? []),
        userGrowth: @json($userGrowthChart ?? []),
        branchStatus: @json($branchStatusChart ?? []),
        topBranches: @json($topBranchesChart ?? []),
        topProducts: @json($topProductsChart ?? [])
    };

    function reportsDashboard() {
        return {
            loadingTable: false,
            charts: {},

            init() {
                this.initCharts();
                this.renderCharts(window.initialDashboardData);
                window.addEventListener('resize', () => Object.values(this.charts).forEach(c => c && c.resize()));
                
                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData();
                });
                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData());
                });
                document.querySelectorAll('input[type="date"]').forEach(input => {
                    input.addEventListener('change', () => this.fetchData());
                });
            },

            initCharts() {
                ['salesChart', 'statusChart', 'paymentChart', 'categoryChart', 'userGrowthChart', 'branchStatusChart', 'topBranchesChart', 'topProductsChart'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) this.charts[id] = echarts.init(el);
                });
            },

            renderCharts(data) {
                const pieOpt = (seriesData) => ({
                    animation: false, tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle', textStyle: { fontSize: 10 } },
                    series: [{ type: 'pie', radius: ['45%', '70%'], itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3 }, label: { show: true, formatter: '{d}%', position: 'outside', fontWeight: 'bold', fontSize: 10 }, data: seriesData }]
                });
                const barOpt = (labels, values, color) => ({
                    animation: false, tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
                    grid: { left: 15, right: 35, bottom: 15, top: 15, containLabel: true },
                    xAxis: { type: 'value', show: false }, yAxis: { type: 'category', data: labels, axisLabel: { fontSize: 10 }, axisLine: { show: false }, axisTick: { show: false } },
                    series: [{ type: 'bar', data: values, barMaxWidth: 20, itemStyle: { borderRadius: [0, 6, 6, 0], color: color }, label: { show: true, position: 'right', formatter: '{c}', fontWeight: 'bold', fontSize: 10 } }]
                });

                if (this.charts.salesChart) {
                    this.charts.salesChart.setOption({
                        animation: false, tooltip: { trigger: 'axis' }, grid: { left: '3%', right: '4%', bottom: '5%', top: '10%', containLabel: true },
                        xAxis: { type: 'category', data: data.sales.labels, axisLabel: { fontSize: 10 } }, yAxis: { type: 'value', axisLabel: { fontSize: 10 } },
                        series: [{ data: data.sales.data, type: 'line', smooth: true, itemStyle: { color: '#6366f1' }, areaStyle: { color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [{ offset: 0, color: 'rgba(99, 102, 241, 0.3)' }, { offset: 1, color: 'rgba(99, 102, 241, 0)' }]) } }]
                    }, true);
                }
                if (this.charts.statusChart) this.charts.statusChart.setOption(pieOpt(data.status.labels.map((l, i) => ({ name: l, value: data.status.data[i], itemStyle: { color: data.status.colors[i] } }))), true);
                if (this.charts.paymentChart) this.charts.paymentChart.setOption(pieOpt(data.payment.labels.map((l, i) => ({ name: l, value: data.payment.data[i], itemStyle: { color: data.payment.colors[i] } }))), true);
                if (this.charts.categoryChart) this.charts.categoryChart.setOption(pieOpt(data.category), true);
                if (this.charts.branchStatusChart) this.charts.branchStatusChart.setOption(pieOpt(data.branchStatus), true);
                
                if (this.charts.userGrowthChart) {
                    this.charts.userGrowthChart.setOption({
                        animation: false, tooltip: { trigger: 'axis' }, grid: { left: '3%', right: '4%', bottom: '5%', top: '10%', containLabel: true },
                        xAxis: { type: 'category', data: data.userGrowth.labels, axisLabel: { fontSize: 10, interval: 4 } }, yAxis: { type: 'value', axisLabel: { fontSize: 10 } },
                        series: [{ data: data.userGrowth.data, type: 'bar', itemStyle: { borderRadius: [4, 4, 0, 0], color: '#0ea5e9' } }]
                    }, true);
                }

                if (this.charts.topBranchesChart) this.charts.topBranchesChart.setOption(barOpt(data.topBranches.map(i => i.name), data.topBranches.map(i => i.value), '#10b981'), true);
                if (this.charts.topProductsChart) this.charts.topProductsChart.setOption(barOpt(data.topProducts.map(i => i.name), data.topProducts.map(i => i.value), '#8b5cf6'), true);
            },

            fetchData() {
                if (this.loadingTable) return; // منع التكرار
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                
                fetch(`{{ route('admin.reports.dashboard') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) throw new Error('فشل جلب البيانات');
                    
                    // تحديث الإحصائيات الـ 8
                    const statMap = {
                        'stat-users': data.stats.total_users,
                        'stat-branches': data.stats.total_branches,
                        'stat-products': data.stats.total_products,
                        'stat-orders': data.stats.total_orders_today,
                        'stat-revenue': data.stats.revenue_today,
                        'stat-month': data.stats.revenue_this_month,
                        'stat-customers': data.stats.total_customers,
                        'stat-pending': data.stats.pending_branches
                    };
                    Object.keys(statMap).forEach(id => {
                        const el = document.getElementById(id);
                        if(el) el.textContent = Number(statMap[id] || 0).toLocaleString();
                    });

                    this.renderCharts(data.charts);
                    document.getElementById('recent-orders-container').innerHTML = data.tables.recentOrders;
                    document.getElementById('alerts-container').innerHTML = data.tables.alerts;

                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'تم تحديث البيانات بنجاح' } }));
                })
                .catch(err => window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: err.message } })))
                .finally(() => { this.loadingTable = false; });
            }
        }
    }
</script>
@endpush