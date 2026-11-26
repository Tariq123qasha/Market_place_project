@extends('layouts.app')
@section('title', 'بوابات الدفع')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي البوابات', 'value' => $stats['total'],    'icon' => 'fa-credit-card', 'color' => 'indigo'],
        ['id' => 'stat-active',   'title' => 'بوابات نشطة',    'value' => $stats['active'],   'icon' => 'fa-check-circle','color' => 'emerald'],
        ['id' => 'stat-sandbox',  'title' => 'وضع تجريبي',     'value' => $stats['sandbox'],  'icon' => 'fa-flask',       'color' => 'amber'],
        ['id' => 'stat-inactive', 'title' => 'بوابات معطلة',   'value' => $stats['inactive'], 'icon' => 'fa-times-circle','color' => 'rose'],
    ];

    $chartItems = [
        ['id' => 'statusChart', 'title' => 'حالة البوابات', 'height' => 'h-[280px]'],
        ['id' => 'envChart',    'title' => 'بيئة التشغيل',  'height' => 'h-[280px]'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="gatewaysIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="بوابات الدفع"
            subtitle="إدارة جميع بوابات الدفع المتاحة في المنصة"
            icon="fa-credit-card"
            color="indigo"
            :action-url="route('admin.payment-gateways.create')"
            action-label="إضافة بوابة جديدة"
            action-icon="fa-plus"
            :count="$stats['total']"
            count-label="بوابة"
        />

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        {{-- Quick Info Banner --}}
        <div class="bg-gradient-to-br from-indigo-50 to-purple-50 border border-indigo-100 rounded-2xl p-4 sm:p-5">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-indigo-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-info-circle text-indigo-600 text-sm"></i></div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-bold text-slate-900 mb-1 text-sm">البوابات المدعومة في النظام</h3>
                    <p class="text-[11px] sm:text-xs text-slate-600 mb-3">جميع هذه البوابات تدعم بطاقات مدى وتعمل مع لوحة التحكم:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shrink-0"><i class="fas fa-credit-card text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">Moyasar</p><p class="text-[9px] text-slate-500 truncate">ميسر 🇸🇦</p></div></div>
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-red-500 to-rose-600 flex items-center justify-center shrink-0"><i class="fas fa-shield-alt text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">HyperPay</p><p class="text-[9px] text-slate-500 truncate">هايبر باي</p></div></div>
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-500 flex items-center justify-center shrink-0"><i class="fas fa-hand-pointer text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">Tap</p><p class="text-[9px] text-slate-500 truncate">تاب MENA</p></div></div>
                        <div class="bg-white rounded-xl p-2.5 border border-slate-100 flex items-center gap-2"><div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0"><i class="fas fa-tags text-white text-[10px]"></i></div><div class="min-w-0"><p class="font-bold text-slate-900 text-xs truncate">PayTabs</p><p class="text-[9px] text-slate-500 truncate">باي تابس</p></div></div>
                    </div>
                </div>
            </div>
        </div>

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="اسم البوابة..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="is_active" :items="[['id'=>'1','name'=>'نشطة'],['id'=>'0','name'=>'معطلة']]" :selected-id="request('is_active')" placeholder="الكل" empty-label="الكل" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البيئة</label>
                <x-smart-select name="is_sandbox" :items="[['id'=>'1','name'=>'تجريبي'],['id'=>'0','name'=>'إنتاجي']]" :selected-id="request('is_sandbox')" placeholder="الكل" empty-label="الكل" />
            </div>
        </x-filters>

        {{-- Grid Container --}}
        <div class="relative min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحديث البوابات..." rounded="rounded-3xl" />
            <div id="gateways-container">
                @include('admin.payment-gateways._grid', ['gateways' => $gateways])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.GatewayActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        async toggle(id, url, isCod) {
            if (isCod && !confirm('هل أنت متأكد من إجراء العملية على بوابة الدفع عند الاستلام؟')) return;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-gateways'));
            } catch (err) {
                this.notify('error', err.message);
            }
        },
        async destroy(id, url) {
            if (!confirm('هل أنت متأكد من حذف هذه البوابة؟')) return;
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-gateways'));
            } catch (err) {
                this.notify('error', err.message);
            }
        }
    };

    function gatewaysIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,
            envChart: null,
            searchTimer: null,

            init() {
                this.updateStats(this.stats);
                this.initCharts();
                this.bindPagination();
                window.addEventListener('refresh-gateways', () => this.fetchData(1));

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
                const fields = { total: 'stat-total', active: 'stat-active', sandbox: 'stat-sandbox', inactive: 'stat-inactive' };
                Object.entries(fields).forEach(([key, id]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = Number(stats[key] ?? 0).toLocaleString();
                });
            },

            initCharts() {
                const statusEl = document.getElementById('statusChart');
                const envEl = document.getElementById('envChart');
                if (statusEl) this.statusChart = echarts.init(statusEl);
                if (envEl) this.envChart = echarts.init(envEl);
                this.renderCharts();
                window.addEventListener('resize', () => {
                    if (this.statusChart) this.statusChart.resize();
                    if (this.envChart) this.envChart.resize();
                });
            },

            renderCharts() {
                // 1. مخطط الحالة
                if (this.statusChart) {
                    const total = this.chartData.status.reduce((s, d) => s + d.value, 0);
                    this.statusChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                        legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8 },
                        series: [{
                            type: 'pie', 
                            radius: ['50%', '70%'], 
                            avoidLabelOverlap: true,
                            label: { 
                                show: true, 
                                formatter: '{d}%',
                                position: 'outside',
                                fontWeight: 'bold',
                                color: '#475569'
                            },
                            labelLine: { length: 8, length2: 8 },
                            data: this.chartData.status,
                        }],
                        graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 20, fontWeight: 'bold' } }
                    }, true);
                }

                // 2. مخطط البيئة
                if (this.envChart) {
                    const total = this.chartData.environment.reduce((s, d) => s + d.value, 0);
                    this.envChart.setOption({
                        animation: false,
                        tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                        legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8 },
                        series: [{
                            type: 'pie', 
                            radius: ['50%', '70%'], 
                            avoidLabelOverlap: true,
                            label: { 
                                show: true, 
                                formatter: '{d}%',
                                position: 'outside',
                                fontWeight: 'bold',
                                color: '#475569'
                            },
                            labelLine: { length: 8, length2: 8 },
                            data: this.chartData.environment,
                        }],
                        graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 20, fontWeight: 'bold' } }
                    }, true);
                }
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                params.append('page', page);

                fetch(`{{ route('admin.payment-gateways.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('gateways-container').innerHTML = data.html;
                    this.updateStats(data.stats);
                    this.chartData = data.chartData;
                    this.renderCharts();
                    this.bindPagination();
                })
                .catch(err => console.error(err))
                .finally(() => { this.loadingTable = false; });
            },

            bindPagination() {
                document.querySelectorAll('#gateways-container .pagination-container a').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const page = new URL(link.href).searchParams.get('page');
                        this.fetchData(page);
                        window.scrollTo({ top: document.getElementById('gateways-container').offsetTop - 100, behavior: 'smooth' });
                    });
                });
            }
        }
    }
</script>
@endpush