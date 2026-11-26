@extends('layouts.app')
@section('title', 'العروض والكوبونات')

@php
    $statItems = [
        ['id' => 'stat-total',      'title' => 'الإجمالي',        'value' => $stats['total'],      'icon' => 'fa-chart-bar',   'color' => 'indigo'],
        ['id' => 'stat-active',     'title' => 'نشطة',            'value' => $stats['active'],     'icon' => 'fa-check-circle','color' => 'emerald'],
        ['id' => 'stat-auto',       'title' => 'تلقائية',         'value' => $stats['auto_apply'], 'icon' => 'fa-bolt',        'color' => 'sky'],
        ['id' => 'stat-exclusive',  'title' => 'حصرية',           'value' => $stats['exclusive'],  'icon' => 'fa-lock',        'color' => 'rose'],
        ['id' => 'stat-platform',   'title' => 'المنصة',          'value' => $stats['platform'],   'icon' => 'fa-globe',       'color' => 'purple'],
        ['id' => 'stat-branch',     'title' => 'الفروع',          'value' => $stats['branch'],     'icon' => 'fa-store',       'color' => 'amber'],
    ];

    $chartItems = [
        ['id' => 'typeChart',  'title' => 'توزيع العروض حسب النوع',  'height' => 'h-[300px]'],
        ['id' => 'scopeChart', 'title' => 'توزيع العروض حسب النطاق', 'height' => 'h-[300px]'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="promotionsIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <x-hero 
            title="العروض والكوبونات"
            subtitle="إدارة جميع العروض والخصومات على مستوى المنصة والفروع"
            icon="fa-ticket-alt"
            color="indigo"
            :action-url="route('admin.promotions.create')"
            action-label="إضافة عرض جديد"
            action-icon="fa-plus"
            :count="$stats['total']"
            count-label="عرض"
        />

        {{-- Info Banner --}}
        <div class="bg-purple-50 border border-purple-200/60 rounded-2xl p-4 flex items-start gap-3">
            <i class="fas fa-info-circle text-purple-600 mt-0.5"></i>
            <div class="text-xs sm:text-sm text-purple-800">
                <p class="font-bold mb-1">ملاحظات مهمة (Admin):</p>
                <ul class="space-y-0.5 text-[11px] sm:text-xs text-purple-700 list-disc list-inside">
                    <li>يمكنك إنشاء عروض على <strong>كل المنصة</strong> أو <strong>فرع معين</strong></li>
                    <li>العروض على مستوى المنصة تنطبق على جميع الفروع</li>
                    <li>العروض على مستوى الفرع تنطبق فقط على منتجات ذلك الفرع</li>
                </ul>
            </div>
        </div>

        {{-- Stats --}}
        <x-stats-grid :items="$statItems" />

        {{-- Charts --}}
        <x-charts-grid :items="$chartItems" />

        {{-- Filters --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="اسم العرض أو الكود..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الفرع / المنصة</label>
                <x-smart-select name="branch_id" :items="$branchOptions" :selected-id="request('branch_id')" placeholder="الكل" empty-label="الكل" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">النوع</label>
                <x-smart-select name="type" :items="[
                    ['id'=>'percentage_discount','name'=>'خصم نسبي'],
                    ['id'=>'fixed_discount','name'=>'خصم ثابت'],
                    ['id'=>'buy_x_get_y','name'=>'اشترِ X احصل Y'],
                    ['id'=>'free_shipping','name'=>'شحن مجاني'],
                    ['id'=>'bundle_discount','name'=>'خصم حزمة'],
                    ['id'=>'tiered_discount','name'=>'خصم متدرج'],
                    ['id'=>'second_item_discount','name'=>'القطعة الثانية'],
                    ['id'=>'volume_discount','name'=>'خصم الكمية'],
                    ['id'=>'cross_sell_discount','name'=>'بيع متقاطع'],
                    ['id'=>'cheapest_free','name'=>'أرخص مجاناً']
                ]" :selected-id="request('type')" placeholder="كل الأنواع" empty-label="كل الأنواع" />
            </div>
            <div class="relative z-20">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="is_active" :items="[['id'=>'1','name'=>'نشط'],['id'=>'0','name'=>'معطل']]" :selected-id="request('is_active')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث العروض..." />
            <div id="table-container">
                @include('admin.promotions._table', ['promotions' => $promotions])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
  window.PromotionActions = {
    notify(type, message) {
        window.dispatchEvent(new CustomEvent('toast', {
            detail: { type, message }
        }));
    },

    async toggle(button, id, url) {
        try {
            await GlobalLoader.run(button, async () => {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await res.json();

                if (!res.ok || data.success === false) {
                    throw new Error(data.message || 'حدث خطأ');
                }

                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-promotions'));
            });
        } catch (err) {
            this.notify('error', err.message);
        }
    },

    async destroy(button, id, url) {
        if (!confirm('هل أنت متأكد من حذف هذا العرض؟')) return;

        try {
            await GlobalLoader.run(button, async () => {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await res.json();

                if (!res.ok || data.success === false) {
                    throw new Error(data.message || 'حدث خطأ');
                }

                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-promotions'));
            });
        } catch (err) {
            this.notify('error', err.message);
        }
    }
};

    function promotionsIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            typeChart: null,
            scopeChart: null,
            searchTimer: null,

            init() {
                this.updateStats(this.stats);
                this.initCharts();
                this.bindPagination();
                window.addEventListener('refresh-promotions', () => this.fetchData(1));

                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                document.getElementById('filterForm').addEventListener('input', (e) => {
                    if (e.target.name === 'search') {
                        clearTimeout(this.searchTimer);
                        this.searchTimer = setTimeout(() => this.fetchData(1), 400);
                    }
                });
            },

            updateStats(stats) {
                const fields = { total: 'stat-total', active: 'stat-active', auto_apply: 'stat-auto', exclusive: 'stat-exclusive', platform: 'stat-platform', branch: 'stat-branch' };
                Object.entries(fields).forEach(([key, id]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = Number(stats[key] ?? 0).toLocaleString();
                });
            },

            initCharts() {
                const typeEl = document.getElementById('typeChart');
                const scopeEl = document.getElementById('scopeChart');
                if (typeEl) this.typeChart = echarts.init(typeEl);
                if (scopeEl) this.scopeChart = echarts.init(scopeEl);
                this.renderCharts();
                window.addEventListener('resize', () => {
                    if (this.typeChart) this.typeChart.resize();
                    if (this.scopeChart) this.scopeChart.resize();
                });
            },

            renderCharts() {
                // 1. مخطط النوع (مع النسب المئوية)
                if (this.typeChart) {
                    const total = this.chartData.type.reduce((s, d) => s + d.value, 0);
                    this.typeChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                        legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontSize: 10 } },
                        series: [{
                            type: 'pie',
                            radius: ['45%', '68%'],
                            avoidLabelOverlap: true,
                            itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3 },
                            label: {
                                show: true,
                                formatter: '{d}%',
                                position: 'outside',
                                fontWeight: 'bold',
                                fontSize: 11,
                                color: '#475569'
                            },
                            labelLine: { length: 8, length2: 8 },
                            data: this.chartData.type,
                        }],
                        graphic: {
                            type: 'text', left: 'center', top: '40%',
                            style: { text: total.toString(), fontSize: 22, fontWeight: 'bold', fill: '#1e293b' }
                        }
                    }, true);
                }

                // 2. مخطط النطاق (مع النسب المئوية)
                if (this.scopeChart) {
                    const total = this.chartData.scope.reduce((s, d) => s + d.value, 0);
                    this.scopeChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                        legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontSize: 11 } },
                        series: [{
                            type: 'pie',
                            radius: ['50%', '72%'],
                            avoidLabelOverlap: true,
                            itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3 },
                            label: {
                                show: true,
                                formatter: '{d}%',
                                position: 'outside',
                                fontWeight: 'bold',
                                fontSize: 11,
                                color: '#475569'
                            },
                            labelLine: { length: 8, length2: 8 },
                            data: this.chartData.scope,
                        }],
                        graphic: {
                            type: 'text', left: 'center', top: '42%',
                            style: { text: total.toString(), fontSize: 22, fontWeight: 'bold', fill: '#1e293b' }
                        }
                    }, true);
                }
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                params.append('page', page);

                fetch(`{{ route('admin.promotions.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    this.updateStats(data.stats);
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