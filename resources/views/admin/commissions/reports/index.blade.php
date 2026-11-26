@extends('layouts.app')
@section('title', 'تقرير العمولات')

@php
    $statItems = [
        ['id' => 'stat-commissions', 'title' => 'إجمالي العمولات', 'value' => round($summary['total_commissions'], 2), 'icon' => 'fa-coins',        'color' => 'emerald'],
        ['id' => 'stat-orders',      'title' => 'عدد الطلبات',     'value' => $summary['total_orders'],                  'icon' => 'fa-shopping-bag', 'color' => 'indigo'],
        ['id' => 'stat-avg',         'title' => 'متوسط النسبة',    'value' => round($summary['average_rate'], 2),        'icon' => 'fa-percentage',   'color' => 'amber'],
    ];

    $chartItems = [
        ['id' => 'dailyCommissionChart', 'title' => 'تطور العمولات اليومية', 'height' => 'h-[300px]']
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="reportsIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <x-hero 
            title="تقرير العمولات"
            subtitle="ملخص العمولات والطلبات حسب الفترة"
            icon="fa-file-invoice-dollar"
            color="indigo"
            :count="$summary['total_orders']"
            count-label="طلب"
        >
            <x-slot:actions>
                <a href="{{ route('admin.commissions.reports.export', request()->query()) }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white font-bold text-xs sm:text-sm rounded-xl border border-white/20 transition-all duration-300">
                    <i class="fas fa-file-export text-xs text-indigo-300 group-hover:translate-x-1 transition-transform"></i>
                    <span>تصدير CSV</span>
                </a>
            </x-slot:actions>
        </x-hero>

        {{-- Stats --}}
        <x-stats-grid :items="$statItems" />

        {{-- Charts --}}
        <x-charts-grid :items="$chartItems" />

        {{-- Filters --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full min-h-[44px] px-3 text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition-all" dir="ltr">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full min-h-[44px] px-3 text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition-all" dir="ltr">
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الفرع</label>
                {{-- ✅ هنا استخدمنا المكون الذكي بدلاً من select --}}
                <x-smart-select name="branch_id" :items="$searchableBranches" :selected-id="request('branch_id')" placeholder="كل الفروع" empty-label="كل الفروع" />
            </div>
        </x-filters>

        {{-- Table --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <div x-show="loadingTable" class="absolute inset-0 bg-white/70 backdrop-blur-sm z-30 flex items-center justify-center rounded-2xl md:rounded-3xl" style="display: none;">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-indigo-600">جارٍ التحديث...</span>
                </div>
            </div>
            <div id="table-container">
                @include('admin.commissions.reports._table', ['commissions' => $commissions])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    function reportsIndex() {
        return {
            loadingTable: false,
            stats: @json($summary),
            chartData: @json($chartData),
            dailyChart: null,

            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();

                // 1. مسح الفلاتر
                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                // 2. التحديث الفوري عند تغيير التواريخ
                document.querySelectorAll('input[type="date"]').forEach(input => {
                    input.addEventListener('change', () => this.fetchData(1));
                });

                // 3. التحديث الفوري عند اختيار فرع
                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });
            },

            animateStats() {
                document.querySelectorAll('[data-value]').forEach(el => {
                    let target = parseFloat(el.dataset.value) || 0;
                    let startTime = null;
                    const step = (timestamp) => {
                        if (!startTime) startTime = timestamp;
                        const progress = Math.min((timestamp - startTime) / 200, 1);
                        let current = progress * target;
                        el.innerHTML = target % 1 === 0 ? Math.floor(current).toLocaleString() : current.toFixed(2);
                        if (progress < 1) requestAnimationFrame(step);
                        else el.innerHTML = target % 1 === 0 ? target.toLocaleString() : target.toFixed(2);
                    };
                    requestAnimationFrame(step);
                });
            },

            initCharts() {
                const el = document.getElementById('dailyCommissionChart');
                if (el) {
                    this.dailyChart = echarts.init(el);
                    this.renderCharts();
                    window.addEventListener('resize', () => this.dailyChart.resize());
                }
            },

            renderCharts() {
                if (!this.dailyChart) return;
                const data = this.chartData.daily;
                
                this.dailyChart.setOption({
                    tooltip: { 
                        trigger: 'axis',
                        backgroundColor: 'rgba(15, 23, 42, 0.9)', 
                        borderWidth: 0, 
                        textStyle: { color: '#fff', fontFamily: 'Tahoma' },
                        formatter: (params) => `<div dir="rtl">${params[0].name}<br/><b class="text-emerald-400">${params[0].value} ر.س</b></div>`
                    },
                    grid: { left: '10', right: '15', bottom: '25', top: '15', containLabel: true },
                    xAxis: { 
                        type: 'category', 
                        data: data.categories, 
                        axisLabel: { fontFamily: 'Tahoma', fontSize: 10 },
                        axisLine: { lineStyle: { color: '#e2e8f0' } }
                    },
                    yAxis: { 
                        type: 'value', 
                        axisLabel: { fontFamily: 'Tahoma', fontSize: 10 },
                        splitLine: { lineStyle: { color: '#f1f5f9' } }
                    },
                    series: [{
                        type: 'line', smooth: true, data: data.values,
                        itemStyle: { color: '#10b981' }, lineStyle: { width: 3 },
                        areaStyle: {
                            color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                { offset: 0, color: 'rgba(16, 185, 129, 0.3)' },
                                { offset: 1, color: 'rgba(16, 185, 129, 0)' }
                            ])
                        },
                        animationDuration: 200
                    }]
                }, true);
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const form = document.getElementById('filterForm');
                const params = new URLSearchParams(new FormData(form));
                params.append('page', page);

                fetch(`{{ route('admin.commissions.reports.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    
                    this.stats = data.stats;
                    document.getElementById('stat-commissions').dataset.value = data.stats.total_commissions;
                    document.getElementById('stat-orders').dataset.value = data.stats.total_orders;
                    document.getElementById('stat-avg').dataset.value = data.stats.average_rate;
                    this.animateStats();

                    this.chartData = data.chartData;
                    this.renderCharts();
                    this.bindPagination();
                })
                .catch(err => console.error(err))
                .finally(() => { this.loadingTable = false; });
            },

            bindPagination() {
                document.querySelectorAll('#table-container .pagination-container a, #table-container a[href*="page="]').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const page = new URL(link.href).searchParams.get('page');
                        this.fetchData(page);
                        window.scrollTo({ top: document.getElementById('table-container').offsetTop - 100, behavior: 'smooth' });
                    });
                });
            }
        }
    }
</script>
@endpush