@extends('layouts.app')
@section('title', 'تقارير المرتجعات')

@php
    $currentRange = $range ?? request('range', 'month');
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="returnsReports()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <x-hero 
            title="تقارير المرتجعات"
            subtitle="تحليل شامل لأداء المرتجعات والاسترداد"
            icon="fa-chart-pie"
            color="indigo"
            :count="$stats['total']"
            count-label="طلب في الفترة"
        >
            <x-slot:actions>
                <a href="{{ route('admin.returns.index') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-list text-xs"></i> العودة للمرتجعات
                </a>
            </x-slot:actions>
        </x-hero>

        {{-- Filters --}}
        <x-filters id="reportsFilter" @submit.prevent="fetchData(1)" reset-event="reset-reports-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">النطاق الزمني</label>
                <x-smart-select name="range" :items="[
                    ['id' => 'today', 'name' => 'اليوم'],
                    ['id' => 'week', 'name' => 'آخر 7 أيام'],
                    ['id' => 'month', 'name' => 'آخر 30 يوم']
                ]" :selected-id="$currentRange" placeholder="اختر النطاق" empty-label="افتراضي" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition" dir="ltr">
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 outline-none transition" dir="ltr">
            </div>
        </x-filters>

        {{-- Content Container (updates via AJAX) --}}
        <div class="relative min-h-[500px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث التقارير..." rounded="rounded-3xl" />
            <div id="reports-content" class="space-y-4 sm:space-y-6 md:space-y-8">
                @include('admin.returns._reports_content')
            </div>
        </div>

    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    // ✅ البيانات الأولية من السيرفر
    window.reportsInitialData = {
        stats:        @json($stats),
        trendLabels:  @json($trendLabels),
        trendData:    @json($trendData),
        statusDist:   @json($statusDist),
        typeDist:     @json($typeDist),
        topReasons:   @json($topReasons),
        byBranch:     @json($byBranch),
        refundLabels: @json($refundLabels),
        refundData:   @json($refundData),
        approvalRate: @json($approvalRate),
    };

    function returnsReports() {
        return {
            loadingTable: false,
            charts: {},

            init() {
                this.initCharts();
                this.renderCharts(window.reportsInitialData);
                this.bindPagination();

                window.addEventListener('resize', () => {
                    Object.values(this.charts).forEach(c => c?.resize());
                });

                // Reset filters
                window.addEventListener('reset-reports-filters', () => {
                    document.getElementById('reportsFilter').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                // Instant filter changes
                document.querySelectorAll('[data-smart-select]').forEach(sel => {
                    sel.addEventListener('smartselect:change', () => this.fetchData(1));
                });
                document.querySelectorAll('input[type="date"]').forEach(inp => {
                    inp.addEventListener('change', () => this.fetchData(1));
                });
            },

            initCharts() {
                ['trendChart', 'statusChart', 'typeChart', 'reasonsChart', 'branchChart', 'refundChart', 'rateChart'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) this.charts[id] = echarts.init(el);
                });
            },

            renderCharts(data) {
                // Helper: Pie chart
                const pieOpt = (seriesData) => ({
                    animation: false,
                    tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle', textStyle: { fontSize: 10 } },
                    series: [{
                        type: 'pie', radius: ['45%', '70%'],
                        itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3 },
                        label: { show: true, formatter: '{d}%', position: 'outside', fontWeight: 'bold', fontSize: 11 },
                        data: seriesData
                    }]
                });

                // Helper: Horizontal bar
                const barOpt = (labels, values, color) => ({
                    animation: false,
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
                    grid: { left: 15, right: 45, bottom: 15, top: 15, containLabel: true },
                    xAxis: { type: 'value', show: false },
                    yAxis: { type: 'category', data: labels, axisLabel: { fontSize: 10, color: '#475569' }, axisLine: { show: false }, axisTick: { show: false } },
                    series: [{
                        type: 'bar', data: values, barMaxWidth: 20,
                        itemStyle: { borderRadius: [0, 6, 6, 0], color: color },
                        label: { show: true, position: 'right', formatter: '{c}', fontWeight: 'bold', fontSize: 11, color: '#475569' }
                    }]
                });

                // 1. Trend (Line)
                if (this.charts.trendChart) {
                    this.charts.trendChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'axis' },
                        grid: { left: '3%', right: '4%', bottom: '5%', top: '10%', containLabel: true },
                        xAxis: { type: 'category', data: data.trendLabels, axisLabel: { color: '#64748b', fontSize: 10 } },
                        yAxis: { type: 'value', axisLabel: { color: '#64748b', fontSize: 10 } },
                        series: [{
                            data: data.trendData, type: 'line', smooth: true, itemStyle: { color: '#6366f1' },
                            areaStyle: {
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                    { offset: 0, color: 'rgba(99, 102, 241, 0.3)' },
                                    { offset: 1, color: 'rgba(99, 102, 241, 0)' }
                                ])
                            }
                        }]
                    }, true);
                }

                // 2-3. Pie charts
                if (this.charts.statusChart) this.charts.statusChart.setOption(pieOpt(data.statusDist), true);
                if (this.charts.typeChart) this.charts.typeChart.setOption(pieOpt(data.typeDist), true);

                // 4-5. Bar charts
                if (this.charts.reasonsChart) {
                    this.charts.reasonsChart.setOption(barOpt(
                        data.topReasons.map(i => i.name),
                        data.topReasons.map(i => i.value),
                        '#f59e0b'
                    ), true);
                }
                if (this.charts.branchChart) {
                    this.charts.branchChart.setOption(barOpt(
                        data.byBranch.map(i => i.name),
                        data.byBranch.map(i => i.value),
                        '#10b981'
                    ), true);
                }

                // 6. Refund Trend (Bar)
                if (this.charts.refundChart) {
                    this.charts.refundChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'axis' },
                        grid: { left: '3%', right: '4%', bottom: '5%', top: '10%', containLabel: true },
                        xAxis: { type: 'category', data: data.refundLabels, axisLabel: { color: '#64748b', fontSize: 10 } },
                        yAxis: { type: 'value', axisLabel: { color: '#64748b', fontSize: 10 } },
                        series: [{
                            data: data.refundData, type: 'bar',
                            itemStyle: { color: '#8b5cf6', borderRadius: [6, 6, 0, 0] }
                        }]
                    }, true);
                }

                // 7. Approval Rate
                if (this.charts.rateChart) {
                    const processed = (data.stats.approved || 0) + (data.stats.rejected || 0) + (data.stats.refunded || 0) + (data.stats.replaced || 0);
                    const rejected = data.stats.rejected || 0;
                    const accepted = Math.max(0, processed - rejected);
                    this.charts.rateChart.setOption(pieOpt([
                        { name: 'مقبولة', value: accepted, itemStyle: { color: '#10b981' } },
                        { name: 'مرفوضة', value: rejected, itemStyle: { color: '#f43f5e' } },
                    ]), true);
                }
            },

            fetchData(page = 1) {
                if (this.loadingTable) return;
                this.loadingTable = true;

                const params = new URLSearchParams(new FormData(document.getElementById('reportsFilter')));
                if (page) params.append('returns_page', page);

                fetch(`{{ route('admin.returns.reports') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    // 1. استبدال المحتوى بالكامل
                    document.getElementById('reports-content').innerHTML = data.html;

                    // 2. تحديث الإحصائيات
                    const stats = data.chartData.stats;
                    const statMap = {
                        'stat-total': stats.total,
                        'stat-pending': stats.pending,
                        'stat-approved': stats.approved,
                        'stat-rejected': stats.rejected,
                        'stat-refunded': stats.refunded,
                        'stat-amount': Number(stats.total_refund).toLocaleString(),
                        'stat-days': stats.avg_days + ' يوم',
                        'stat-rate': data.chartData.approvalRate + '%',
                    };
                    Object.entries(statMap).forEach(([id, val]) => {
                        const el = document.getElementById(id);
                        if (el) el.textContent = val;
                    });

                    // 3. إعادة تهيئة المخططات (لأن DOM استُبدل)
                    this.charts = {};
                    this.initCharts();
                    this.renderCharts(data.chartData);

                    // 4. إعادة ربط الترقيم
                    this.bindPagination();

                    // 5. إشعار نجاح
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: 'تم تحديث البيانات بنجاح' } }));
                })
                .catch(err => {
                    console.error(err);
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', message: 'تعذر تحديث البيانات' } }));
                })
                .finally(() => {
                    this.loadingTable = false;
                });
            },

            bindPagination() {
                document.querySelectorAll('#reports-content .pagination-container a, #reports-content a[href*="page="]').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const url = new URL(link.href);
                        const page = url.searchParams.get('returns_page') || url.searchParams.get('page');
                        this.fetchData(page);
                        window.scrollTo({ top: document.getElementById('reports-content').offsetTop - 100, behavior: 'smooth' });
                    });
                });
            }
        }
    }
</script>
@endpush