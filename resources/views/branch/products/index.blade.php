@extends('layouts.app')
@section('title', 'منتجات الفرع — ' . ($branch->store?->name ?? ''))

@php
    $statItems = [
        ['id' => 'stat-total',            'title' => 'إجمالي المنتجات', 'value' => $stats['total'] ?? 0,            'icon' => 'fa-box',           'color' => 'indigo'],
        ['id' => 'stat-active',           'title' => 'النشطة',          'value' => $stats['active'] ?? 0,           'icon' => 'fa-check-circle',  'color' => 'emerald'],
        ['id' => 'stat-pending',          'title' => 'قيد المراجعة',    'value' => $stats['pending'] ?? 0,          'icon' => 'fa-clock',         'color' => 'amber'],
        ['id' => 'stat-draft',            'title' => 'المسودات',        'value' => $stats['draft'] ?? 0,            'icon' => 'fa-pen',           'color' => 'slate'],
        ['id' => 'stat-views',            'title' => 'المشاهدات',       'value' => $stats['views'] ?? 0,            'icon' => 'fa-eye',           'color' => 'sky'],
        ['id' => 'stat-orders',           'title' => 'الطلبات',         'value' => $stats['orders'] ?? 0,           'icon' => 'fa-shopping-cart', 'color' => 'violet'],
        ['id' => 'stat-delivered-orders', 'title' => 'طلبات التسليم',   'value' => $stats['delivered_orders'] ?? 0, 'icon' => 'fa-truck',         'color' => 'teal'],
        ['id' => 'stat-sold-quantity',    'title' => 'الكمية المباعة',  'value' => $stats['sold_quantity'] ?? 0,    'icon' => 'fa-cubes',         'color' => 'rose'],
    ];

    $chartItems = [
        ['id' => 'statusChart',       'title' => 'توزيع حالات المنتجات', 'height' => 'h-[300px]'],
        ['id' => 'categoryChart',     'title' => 'أعلى 5 تصنيفات',       'height' => 'h-[300px]'],
        ['id' => 'viewsChart',        'title' => 'أعلى 5 منتجات مشاهدة', 'height' => 'h-[300px]'],
        ['id' => 'ordersChart',       'title' => 'أعلى 5 منتجات طلباً',  'height' => 'h-[300px]'],
        ['id' => 'soldQuantityChart', 'title' => 'أعلى 5 منتجات مبيعاً', 'height' => 'h-[300px]'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="branchProductsIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-5 sm:space-y-7">

        {{-- Hero --}}
        <x-hero 
            title="منتجات الفرع"
            subtitle="إحصائيات ومخططات فرع {{ $branch->store?->name ?? ('#'.$branch->id) }} فقط"
            icon="fa-box"
            color="indigo"
            :count="$stats['total'] ?? 0"
            count-label="منتج"
        >
            <x-slot:actions>
                <a href="{{ route('branch.products.create') }}" class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md hover:shadow-lg active:scale-95 transition-all">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform"></i>
                    <span>إضافة منتج جديد</span>
                </a>
            </x-slot:actions>
        </x-hero>

        {{-- ✅ بانر يوضح الفرع الحالي (تأكيد بصري) --}}
        <div class="bg-gradient-to-l from-indigo-50 to-white border border-indigo-200/60 rounded-2xl p-3.5 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shrink-0">
                <i class="fas fa-store text-white text-xs"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[10px] text-indigo-700 font-bold uppercase tracking-wider">أنت تشاهد بيانات</p>
                <p class="text-sm font-bold text-slate-900 truncate">
                    {{ $branch->store?->name ?? ('فرع #'.$branch->id) }}
                    <span class="text-[10px] text-slate-500 font-normal ms-2">(ID: {{ $branch->id }})</span>
                </p>
            </div>
            <i class="fas fa-shield-alt text-emerald-500 text-xs" title="كل البيانات معزولة بهذا الفرع"></i>
        </div>

        {{-- Stats --}}
        <x-stats-grid :items="$statItems" />

        {{-- Charts --}}
        <x-charts-grid :items="$chartItems" />

        {{-- Filters --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث عن منتج</label>
                <livewire:smart-select 
                    wire:key="branch-product-search-{{ auth()->id() }}-{{ $branch->id }}"
                    model="App\Models\Product"
                    name="search"
                    search-columns="name,sku"
                    label-column="name"
                    :filter-column="'branch_id'"
                    :filter-value="$branch->id"
                    placeholder="ابحث بالاسم أو SKU..."
                    empty-label="كل منتجات الفرع"
                />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">حالة المنتج</label>
                <x-smart-select name="status" :items="[
                    ['id' => 'active', 'name' => 'نشط'],
                    ['id' => 'pending_review', 'name' => 'قيد المراجعة'],
                    ['id' => 'draft', 'name' => 'مسودة']
                ]" :selected-id="request('status')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث المنتجات..." />
            <div id="table-container">
                @include('branch.products._table', ['products' => $products])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.BranchProductActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        async delete(id, url, productName) {
            if (!confirm(`حذف «${productName}»؟`)) return;
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'تعذر الحذف');
                this.notify('success', data.message || 'تم الحذف');
                window.dispatchEvent(new CustomEvent('refresh-branch-products'));
            } catch (err) {
                this.notify('error', err.message);
            }
        }
    };

    function branchProductsIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null, categoryChart: null, viewsChart: null, ordersChart: null, soldQuantityChart: null,
            requestController: null, requestSequence: 0,

            init() {
                this.updateStats(this.stats);
                this.initCharts();
                this.bindEvents();

                window.addEventListener('smart-select-changed', (event) => {
                    if (event.detail.name === 'search') {
                        const hidden = document.querySelector('input[type="hidden"][name="search"]');
                        if (hidden) hidden.value = event.detail.value;
                        this.fetchData(1);
                    }
                });

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                window.addEventListener('refresh-branch-products', () => this.fetchData(1));
            },

            bindEvents() {
                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                document.getElementById('table-container').addEventListener('click', (event) => {
                    const link = event.target.closest('a[href*="page="]');
                    if (!link) return;
                    event.preventDefault();
                    const page = new URL(link.href).searchParams.get('page');
                    if (page) {
                        this.fetchData(page);
                        window.scrollTo({ top: document.getElementById('table-container').offsetTop - 100, behavior: 'smooth' });
                    }
                });
            },

            updateStats(stats) {
                const fields = {
                    total: 'stat-total', active: 'stat-active', pending: 'stat-pending', draft: 'stat-draft',
                    views: 'stat-views', orders: 'stat-orders', delivered_orders: 'stat-delivered-orders', sold_quantity: 'stat-sold-quantity'
                };
                Object.entries(fields).forEach(([k, id]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = Number(stats[k] ?? 0).toLocaleString('en-US');
                });
            },

            initCharts() {
                ['statusChart', 'categoryChart', 'viewsChart', 'ordersChart', 'soldQuantityChart'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) this[id] = echarts.init(el);
                });
                this.renderCharts();
                window.addEventListener('resize', () => {
                    ['statusChart', 'categoryChart', 'viewsChart', 'ordersChart', 'soldQuantityChart'].forEach(id => {
                        if (this[id]) this[id].resize();
                    });
                });
            },

            emptyChart(chart) {
                if (!chart) return;
                chart.clear();
                chart.setOption({
                    animation: false,
                    title: { text: 'لا توجد بيانات متاحة', left: 'center', top: 'middle', textStyle: { color: '#94a3b8', fontSize: 13, fontWeight: 'normal' } }
                });
            },

            renderCharts() {
                this.renderStatusChart();
                this.renderHorizontalChart(this.categoryChart, this.chartData.categories || [], '#6366f1', 'منتج');
                this.renderHorizontalChart(this.viewsChart, this.chartData.views || [], '#0ea5e9', 'مشاهدة');
                this.renderHorizontalChart(this.ordersChart, this.chartData.orders || [], '#8b5cf6', 'طلب');
                this.renderHorizontalChart(this.soldQuantityChart, this.chartData.sold_quantity || [], '#e11d48', 'قطعة');
            },

            renderStatusChart() {
                const chart = this.statusChart;
                const data = this.chartData.status || [];
                if (!chart) return;
                if (!data.some(item => Number(item.value) > 0)) { this.emptyChart(chart); return; }
                const total = data.reduce((sum, item) => sum + Number(item.value || 0), 0);

                chart.setOption({
                    animation: false,
                    tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontSize: 11, color: '#64748b' } },
                    series: [{
                        type: 'pie',
                        radius: ['45%', '70%'],
                        avoidLabelOverlap: true,
                        itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3 },
                        label: { show: true, formatter: '{d}%', position: 'outside', fontWeight: 'bold', color: '#475569', fontSize: 11 },
                        labelLine: { show: true, length: 10, length2: 10, lineStyle: { color: '#cbd5e1' } },
                        data
                    }],
                    graphic: [{ type: 'text', left: 'center', top: '42%', style: { text: total.toLocaleString('en-US'), fontSize: 22, fontWeight: 'bold', fill: '#334155' } }]
                }, true);
            },

            renderHorizontalChart(chart, data, color, unit) {
                if (!chart) return;
                if (!data.length || !data.some(item => Number(item.value) > 0)) { this.emptyChart(chart); return; }
                chart.setOption({
                    animation: false,
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, formatter: (params) => {
                        const item = params[0];
                        return `<div style="font-weight:bold;margin-bottom:5px">${item.name}</div><div>${Number(item.value).toLocaleString('en-US')} ${unit}</div>`;
                    }},
                    grid: { left: 15, right: 45, bottom: 15, top: 15, containLabel: true },
                    xAxis: { type: 'value', show: false },
                    yAxis: { type: 'category', data: data.map(i => i.name), axisLabel: { fontSize: 10, color: '#475569' }, axisLine: { show: false }, axisTick: { show: false } },
                    series: [{ type: 'bar', data: data.map(i => Number(i.value || 0)), barMaxWidth: 22, itemStyle: { borderRadius: [0, 7, 7, 0], color }, label: { show: true, position: 'right', fontWeight: 'bold', fontSize: 11, color: '#475569' } }]
                }, true);
            },

            async fetchData(page = 1) {
                if (this.requestController) this.requestController.abort();
                const controller = new AbortController();
                this.requestController = controller;
                const sequence = ++this.requestSequence;
                this.loadingTable = true;

                const form = document.getElementById('filterForm');
                const params = new URLSearchParams(new FormData(form));
                params.set('page', page);

                try {
                    const response = await fetch(`{{ route('branch.products.index') }}?${params.toString()}`, {
                        signal: controller.signal,
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    if (!response.ok) throw new Error('تعذر تحميل المنتجات');
                    const data = await response.json();
                    if (sequence !== this.requestSequence) return;
                    if (Number(page) > data.lastPage && data.lastPage > 0) { this.fetchData(data.lastPage); return; }

                    document.getElementById('table-container').innerHTML = data.html;
                    this.updateStats(data.stats || {});
                    this.chartData = data.chartData || {};
                    this.renderCharts();
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error(error);
                        BranchProductActions.notify('error', 'حدث خطأ أثناء تحديث المنتجات');
                    }
                } finally {
                    if (sequence === this.requestSequence) this.loadingTable = false;
                }
            }
        }
    }
</script>
@endpush