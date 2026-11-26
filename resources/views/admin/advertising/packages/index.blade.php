@extends('layouts.app')
@section('title', 'الباقات الإعلانية')

@section('content')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الباقات', 'value' => $stats['total'],    'icon' => 'fa-ad',           'color' => 'indigo'],
        ['id' => 'stat-active',   'title' => 'باقات نشطة',     'value' => $stats['active'],   'icon' => 'fa-check-circle', 'color' => 'emerald'],
        ['id' => 'stat-inactive', 'title' => 'باقات معطلة',    'value' => $stats['inactive'], 'icon' => 'fa-power-off',    'color' => 'rose'],
        ['id' => 'stat-revenue',  'title' => 'إجمالي الإيرادات', 'value' => round($stats['revenue'], 0), 'icon' => 'fa-money-bill-wave', 'color' => 'amber'],
    ];
    $chartItems = [['id' => 'typeChart', 'title' => 'توزيع الباقات حسب النوع']];
    $typeOptions = [
        'featured_products' => 'منتجات',
        'featured_store'    => 'متجر',
        'banner'            => 'بنر',
        'search_priority'   => 'أولوية بحث',
    ];
@endphp

<div class="bg-slate-50/70 min-h-screen relative" x-data="packagesIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

   {{-- استبدل قسم الـ Hero القديم بهذا --}}
<x-hero 
    title="الباقات الإعلانية"
    subtitle="إدارة الباقات الإعلانية والمشتريات"
    icon="fa-ad"
    color="indigo"
    :action-url="route('admin.advertising.packages.create')"
    action-label="باقة جديدة"
    action-icon="fa-plus"
    :count="$stats['total']"
    count-label="باقة"
/>

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">اسم الباقة</label>
                <livewire:smart-select wire:key="package-search-livewire" model="App\Models\AdvertisingPackage" name="search" search-columns="name" label-column="name" placeholder="ابحث باسم الباقة..." empty-label="كل الباقات" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">النوع</label>
                <x-smart-select name="type" :items="collect($typeOptions)->map(fn($l, $v) => ['id' => $v, 'name' => $l])->values()->toArray()" placeholder="كل الأنواع" empty-label="كل الأنواع" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="status" :items="[['id' => 'active', 'name' => 'نشط'], ['id' => 'inactive', 'name' => 'معطل']]" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
        </x-filters>

        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <div x-show="loadingTable" class="absolute inset-0 bg-white/70 backdrop-blur-sm z-30 flex items-center justify-center rounded-2xl md:rounded-3xl" style="display: none;">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-indigo-600">جارٍ التحديث...</span>
                </div>
            </div>
            <div id="table-container">
                @include('admin.advertising.packages._table', ['packages' => $packages])
            </div>
        </div>

    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    // ═══════════════════════════════════════════════════════════════
    // 1. كائن الأزرار العام (Global — لا يعتمد على Alpine)
    // ═══════════════════════════════════════════════════════════════
    window.PackageActions = {
        loading: false,

        _notify(type, message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } }));
        },

        _refresh() {
            window.dispatchEvent(new CustomEvent('refresh-packages-data'));
        },

        async toggle(id, url) {
            if (this.loading) return;
            this.loading = true;

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this._notify('success', data.message);
                this._refresh();
            } catch (err) {
                this._notify('error', err.message);
            } finally {
                this.loading = false;
            }
        },

        async destroy(id, url) {
            if (!confirm('هل أنت متأكد من حذف الباقة؟')) return;
            if (this.loading) return;
            this.loading = true;

            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this._notify('success', data.message);
                this._refresh();
            } catch (err) {
                this._notify('error', err.message);
            } finally {
                this.loading = false;
            }
        }
    };

    // ═══════════════════════════════════════════════════════════════
    // 2. مكوّن Alpine (للفلترة والبطاقات والمخططات)
    // ═══════════════════════════════════════════════════════════════
    function packagesIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            typeChart: null,

            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();

                // ✅ الاستماع لحدث التحديث القادم من PackageActions
                window.addEventListener('refresh-packages-data', () => this.fetchData(1));

                // مسح الفلاتر
                window.addEventListener('reset-filters', () => {
                    document.querySelectorAll('[data-smart-select]').forEach(select => {
                        if (select._smartSelect) select._smartSelect.clear();
                    });
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    const hiddenInput = document.querySelector('input[type="hidden"][name="search"]');
                    if (hiddenInput) hiddenInput.value = '';
                    this.fetchData(1);
                });

                // الفلترة اللحظية
                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                window.addEventListener('smart-select-changed', (event) => {
                    if (event.detail.name === 'search') {
                        const hiddenInput = document.querySelector('input[type="hidden"][name="search"]');
                        if (hiddenInput) hiddenInput.value = event.detail.value;
                        this.fetchData(1);
                    }
                });
            },

            animateStats() {
                document.querySelectorAll('[data-value]').forEach(el => {
                    let target = parseInt(el.dataset.value) || 0;
                    let startTime = null;
                    const step = (timestamp) => {
                        if (!startTime) startTime = timestamp;
                        const progress = Math.min((timestamp - startTime) / 200, 1);
                        el.innerHTML = Math.floor(progress * target).toLocaleString();
                        if (progress < 1) requestAnimationFrame(step);
                        else el.innerHTML = target.toLocaleString();
                    };
                    requestAnimationFrame(step);
                });
            },

            initCharts() {
                const chartEl = document.getElementById('typeChart');
                if (chartEl) {
                    this.typeChart = echarts.init(chartEl);
                    this.renderCharts();
                    window.addEventListener('resize', () => this.typeChart.resize());
                }
            },

            renderCharts() {
                if (!this.typeChart) return;
                const total = this.chartData.type.reduce((s, d) => s + d.value, 0);
                this.typeChart.setOption({
                    tooltip: { trigger: 'item', backgroundColor: 'rgba(15, 23, 42, 0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' }, formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontFamily: 'Tahoma', fontSize: 11 } },
                    series: [{
                        type: 'pie', radius: ['60%', '80%'], avoidLabelOverlap: false,
                        itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3, shadowBlur: 10, shadowColor: 'rgba(0,0,0,0.05)' },
                        label: { show: false },
                        emphasis: { scale: true, scaleSize: 5, label: { show: false } },
                        data: this.chartData.type,
                        animationDuration: 200, animationEasing: 'cubicOut'
                    }],
                    graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 20, fontWeight: 'bold', fill: '#1e293b', fontFamily: 'Tahoma' } }
                }, true);
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const form = document.getElementById('filterForm');
                const params = new URLSearchParams(new FormData(form));
                params.append('page', page);

                fetch(`{{ route('admin.advertising.packages.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;

                    this.stats = data.stats;
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-active').dataset.value = data.stats.active;
                    document.getElementById('stat-inactive').dataset.value = data.stats.inactive;
                    document.getElementById('stat-revenue').dataset.value = Math.round(data.stats.revenue);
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