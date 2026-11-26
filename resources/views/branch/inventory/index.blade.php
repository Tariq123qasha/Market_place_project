{{-- resources/views/branch/inventory/index.blade.php --}}
@extends('layouts.app')
@section('title', 'المخزون')

@section('content')
<div class="bg-slate-50/50 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- 1. HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-xl md:rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-cubes text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">المخزون</h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-warehouse text-slate-400 text-[10px]"></i>
                        <span>إدارة الكميات والمتغيرات عبر المستودعات</span>
                    </p>
                </div>
            </div>
            <a href="{{ route('branch.inventory.create') }}" class="group shrink-0 inline-flex items-center justify-center gap-2 px-4 sm:px-5 min-h-[44px] bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-slate-900/20 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300">
                <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                <span>إضافة مخزون</span>
            </a>
        </div>

        {{-- 2. STATS GRID (Glassmorphism) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-4 border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
                <p class="text-[11px] font-semibold text-slate-500 mb-1">إجمالي الكمية</p>
                <p id="stat-total-qty" class="text-2xl sm:text-3xl font-black text-slate-800 tabular-nums">{{ number_format($totalQuantity) }}</p>
            </div>
            <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-4 border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
                <p class="text-[11px] font-semibold text-slate-500 mb-1">المحجوز</p>
                <p id="stat-reserved" class="text-2xl sm:text-3xl font-black text-amber-600 tabular-nums">{{ number_format($totalReserved) }}</p>
            </div>
            <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-4 border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
                <p class="text-[11px] font-semibold text-slate-500 mb-1">المتاح</p>
                <p id="stat-available" class="text-2xl sm:text-3xl font-black text-emerald-600 tabular-nums">{{ number_format($totalAvailable) }}</p>
            </div>
            <div class="bg-white/80 backdrop-blur-xl rounded-2xl p-4 border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)]">
                <p class="text-[11px] font-semibold text-slate-500 mb-1">مخزون منخفض</p>
                <p id="stat-low" class="text-2xl sm:text-3xl font-black text-rose-600 tabular-nums">{{ number_format($lowStockCount) }}</p>
            </div>
        </div>

        {{-- 3. CHARTS SECTION (ECharts) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
            {{-- 1. Doughnut --}}
            <div class="bg-white rounded-3xl border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-5 flex flex-col relative overflow-hidden">
                <h3 class="text-sm font-bold text-slate-800 mb-2">توزيع حالات المخزون</h3>
                <div id="statusChart" class="w-full h-[220px]"></div>
            </div>

            {{-- 2. Horizontal Bar (Progress Style) --}}
            <div class="bg-white rounded-3xl border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-5 flex flex-col relative overflow-hidden">
                <h3 class="text-sm font-bold text-slate-800 mb-2">مقارنة الكميات (أعلى 5 مستودعات)</h3>
                <div id="horizontalWarehouseChart" class="w-full h-[220px]"></div>
            </div>

            {{-- 3. Stacked Bar (Horizontal) --}}
            <div class="bg-white rounded-3xl border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-5 flex flex-col relative overflow-hidden">
                <h3 class="text-sm font-bold text-slate-800 mb-2">المتاح مقابل المحجوز</h3>
                <div id="stackedChart" class="w-full h-[220px]"></div>
            </div>
        </div>

        {{-- 4. FILTERS FORM --}}
        <div class="bg-white rounded-3xl border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-5 relative z-20">
            <form id="filterForm" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end" onsubmit="event.preventDefault(); fetchData(1);">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-2">البحث (المنتج / المتغير)</label>
                    <x-smart-select name="searchable_id" :items="$searchableItems" :selected-id="request('searchable_id')" placeholder="ابحث بالاسم أو SKU..." empty-label="كل المنتجات" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">المستودع</label>
                    <x-smart-select name="warehouse_id" :items="$warehouses->map(fn($w) => ['id' => $w->id, 'name' => $w->name])->all()" :selected-id="request('warehouse_id')" placeholder="كل المستودعات" empty-label="كل المستودعات" />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">الحالة</label>
                    <x-smart-select name="stock_status" :items="[['id' => 'in_stock', 'name' => 'متوفر'], ['id' => 'low_stock', 'name' => 'منخفض'], ['id' => 'out_of_stock', 'name' => 'نفد']]" :selected-id="request('stock_status')" placeholder="كل الحالات" empty-label="كل الحالات" />
                </div>
                <div class="md:col-span-4 flex items-center gap-2 pt-2 border-t border-slate-100 mt-2">
                    <button type="submit" class="flex-1 md:flex-none md:w-36 inline-flex items-center justify-center gap-2 min-h-[44px] bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 transition-all">
                        <i class="fas fa-filter text-xs"></i> تصفية
                    </button>
                    <button type="button" id="btnReset" class="inline-flex items-center justify-center px-4 min-h-[44px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm rounded-xl transition-all">
                        <i class="fas fa-rotate-left text-sm me-1"></i> مسح
                    </button>
                </div>
            </form>
        </div>

        {{-- 5. TABLE CONTAINER --}}
        <div class="bg-white rounded-3xl border border-slate-200/60 shadow-[0_8px_30px_rgb(0,0,0,0.04)] relative min-h-[400px]">
            <div id="tableLoading" class="hidden absolute inset-0 bg-white/60 backdrop-blur-sm z-10 flex items-center justify-center rounded-3xl">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-12 h-12 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                    <span class="text-sm text-indigo-600 font-bold">جارٍ التحديث...</span>
                </div>
            </div>
            <div id="tableContainer">
                @include('branch.inventory._table', ['inventory' => $inventory])
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
{{-- تضمين مكتبة Apache ECharts --}}
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const initialChartData = @json($chartData);
    let statusChart, horizontalChart, stackedChart;

    // ألوان عصرية
    const colors = {
        emerald: '#10b981', amber: '#f59e0b', rose: '#f43f5e', 
        indigo: '#6366f1', indigoLight: '#a5b4fc'
    };

    // ═══════════════════════════════════════════════════════════════
    // 1. إعداد الرسوم البيانية (ECharts Aesthetics)
    // ═══════════════════════════════════════════════════════════════
    function initCharts(data) {
        // 1. Doughnut (تصميم دائري مع ظل ونص في المنتصف)
        statusChart = echarts.init(document.getElementById('statusChart'));
        statusChart.setOption({
            tooltip: { trigger: 'item', backgroundColor: 'rgba(15, 23, 42, 0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' } },
            legend: { bottom: '0%', left: 'center', icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontFamily: 'Tahoma', fontSize: 11, color: '#64748b' } },
            series: [{
                name: 'حالة المخزون',
                type: 'pie',
                radius: ['60%', '80%'],
                avoidLabelOverlap: false,
                itemStyle: {
                    borderRadius: 6,
                    borderColor: '#fff',
                    borderWidth: 3,
                    shadowBlur: 10,
                    shadowColor: 'rgba(0, 0, 0, 0.05)'
                },
                label: { show: false },
                emphasis: { scale: true, scaleSize: 5 },
                data: data.status
            }],
            // النص في المنتصف (إجمالي المخزون)
            graphic: {
                type: 'text',
                left: 'center',
                top: '42%',
                style: {
                    text: data.total_stock.toLocaleString(),
                    fontSize: 22,
                    fontWeight: 'bold',
                    fill: '#1e293b',
                    fontFamily: 'Tahoma'
                }
            }
        });

        // 2. Horizontal Bar (مقارنة الكميات - نمط Progress Bar)
        horizontalChart = echarts.init(document.getElementById('horizontalWarehouseChart'));
        horizontalChart.setOption({
            tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, backgroundColor: 'rgba(15, 23, 42, 0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' } },
            grid: { left: '3%', right: '8%', bottom: '3%', top: '3%', containLabel: true },
            xAxis: { type: 'value', show: false },
            yAxis: { 
                type: 'category', 
                data: data.warehouses_compare.categories, 
                axisLabel: { fontFamily: 'Tahoma', fontWeight: 'bold', color: '#475569' },
                axisLine: { show: false }, axisTick: { show: false }
            },
            series: [{
                type: 'bar',
                data: data.warehouses_compare.values,
                showBackground: true,
                backgroundStyle: { color: '#f1f5f9', borderRadius: 10 },
                itemStyle: {
                    borderRadius: 10,
                    color: new echarts.graphic.LinearGradient(1, 0, 0, 0, [
                        { offset: 0, color: colors.indigoLight },
                        { offset: 1, color: colors.indigo }
                    ])
                },
                barWidth: '40%',
                label: { show: true, position: 'right', fontFamily: 'Tahoma', fontWeight: 'bold', color: '#334155' }
            }]
        });

        // 3. Stacked Bar (أفقي - يظهر المتاح والمحجوز)
        stackedChart = echarts.init(document.getElementById('stackedChart'));
        stackedChart.setOption({
            tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, backgroundColor: 'rgba(15, 23, 42, 0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' } },
            legend: { bottom: '0%', left: 'center', icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontFamily: 'Tahoma', fontSize: 11, color: '#64748b' } },
            grid: { left: '3%', right: '5%', bottom: '15%', top: '3%', containLabel: true },
            xAxis: { type: 'value', show: false },
            yAxis: { 
                type: 'category', 
                data: data.stacked.categories, 
                axisLabel: { fontFamily: 'Tahoma', fontWeight: 'bold', color: '#475569' },
                axisLine: { show: false }, axisTick: { show: false }
            },
            series: [
                {
                    name: 'متاح',
                    type: 'bar',
                    stack: 'total',
                    data: data.stacked.available,
                    itemStyle: { color: colors.emerald, borderRadius: [0, 0, 10, 10] },
                    barWidth: '40%'
                },
                {
                    name: 'محجوز',
                    type: 'bar',
                    stack: 'total',
                    data: data.stacked.reserved,
                    itemStyle: { color: colors.amber, borderRadius: [10, 10, 0, 0] },
                    barWidth: '40%'
                }
            ]
        });

        // جعل الرسوم متجاوبة مع تغيير حجم الشاشة
        window.addEventListener('resize', () => {
            statusChart.resize();
            horizontalChart.resize();
            stackedChart.resize();
        });
    }

    initCharts(initialChartData);

    // ═══════════════════════════════════════════════════════════════
    // 2. التحديث الفوري عبر AJAX
    // ═══════════════════════════════════════════════════════════════
    const tableContainer = document.getElementById('tableContainer');
    const loadingOverlay = document.getElementById('tableLoading');
    let currentRequest = null;

    window.fetchData = function(page = 1) {
        if (currentRequest) currentRequest.abort();
        currentRequest = new AbortController();
        loadingOverlay.classList.remove('hidden');

        const searchableId = document.querySelector('input[name="searchable_id"]')?.value || '';
        const warehouseId = document.querySelector('input[name="warehouse_id"]')?.value || '';
        const stockStatus = document.querySelector('input[name="stock_status"]')?.value || '';

        const params = new URLSearchParams({
            searchable_id: searchableId,
            warehouse_id: warehouseId,
            stock_status: stockStatus,
            page: page
        });

        fetch(`${window.location.pathname}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: currentRequest.signal
        })
        .then(res => res.json())
        .then(data => {
            // تحديث الجدول
            tableContainer.innerHTML = data.html;
            bindPaginationLinks();

            // تحديث الإحصائيات
            document.getElementById('stat-total-qty').textContent = data.stats.totalQuantity;
            document.getElementById('stat-reserved').textContent = data.stats.totalReserved;
            document.getElementById('stat-available').textContent = data.stats.totalAvailable;
            document.getElementById('stat-low').textContent = data.stats.lowStockCount;

            // تحديث ECharts بشكل سلس
            statusChart.setOption({
                series: [{ data: data.chartData.status }],
                graphic: { style: { text: data.chartData.total_stock.toLocaleString() } }
            });

            horizontalChart.setOption({
                yAxis: [{ data: data.chartData.warehouses_compare.categories }],
                series: [{ data: data.chartData.warehouses_compare.values }]
            });

            stackedChart.setOption({
                yAxis: [{ data: data.chartData.stacked.categories }],
                series: [
                    { data: data.chartData.stacked.available },
                    { data: data.chartData.stacked.reserved }
                ]
            });
        })
        .catch(err => { if (err.name !== 'AbortError') console.error(err); })
        .finally(() => { loadingOverlay.classList.add('hidden'); });
    };

    // أحداث الفلاتر
    document.getElementById('btnReset').addEventListener('click', () => {
        document.querySelectorAll('[data-smart-select]').forEach(select => {
            if (select._smartSelect) select._smartSelect.clear();
        });
        fetchData(1);
    });

    document.querySelectorAll('[data-smart-select]').forEach(select => {
        select.addEventListener('smartselect:change', () => fetchData(1));
    });

    // ترقيم الصفحات
    function bindPaginationLinks() {
        document.querySelectorAll('#tableContainer a[href*="page="]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const url = new URL(link.href);
                const page = url.searchParams.get('page');
                fetchData(page);
                window.scrollTo({ top: document.getElementById('tableContainer').offsetTop - 100, behavior: 'smooth' });
            });
        });
    }
    bindPaginationLinks();
});
</script>
@endpush