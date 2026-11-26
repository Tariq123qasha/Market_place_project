@extends('layouts.app')
@section('title', 'إدارة التصنيفات')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي التصنيفات', 'value' => $stats['total'],    'icon' => 'fa-layer-group', 'color' => 'indigo'],
        ['id' => 'stat-active',   'title' => 'التصنيفات النشطة', 'value' => $stats['active'],   'icon' => 'fa-check',       'color' => 'emerald'],
        ['id' => 'stat-inactive', 'title' => 'غير نشطة',         'value' => $stats['inactive'], 'icon' => 'fa-times',       'color' => 'rose'],
        ['id' => 'stat-products', 'title' => 'إجمالي المنتجات',  'value' => $stats['products'], 'icon' => 'fa-box',         'color' => 'cyan'],
    ];

    $chartItems = [['id' => 'categoryStatusChart', 'title' => 'حالة التصنيفات', 'height' => 'h-[280px]']];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="categoriesIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="إدارة التصنيفات"
            subtitle="إدارة شجرة التصنيفات بصورها وخصائصها"
            icon="fa-layer-group"
            color="indigo"
            :action-url="route('admin.categories.create')"
            action-label="إضافة تصنيف جديد"
            action-icon="fa-plus"
            :count="$stats['total']"
            count-label="تصنيف"
        />

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">اسم التصنيف</label>
                <x-smart-select name="search" :items="$allCategories" :selected-id="request('search')" placeholder="ابحث بالاسم..." empty-label="كل التصنيفات" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="is_active" :items="[['id' => '1', 'name' => 'نشط'], ['id' => '0', 'name' => 'غير نشط']]" :selected-id="request('is_active')" placeholder="كل الحالات" empty-label="كل الحالات" />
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
                @include('admin.categories._table', ['categories' => $categories])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.CategoryActions = {
        loading: false,
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        async destroy(id, url, name) {
            if (!confirm(`هل أنت متأكد من حذف «${name}»؟ سيتم حذف كل التصنيفات الفرعية المرتبطة به.`)) return;
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-categories-data'));
            } catch (err) {
                this.notify('error', err.message);
            } finally {
                this.loading = false;
            }
        }
    };

    function categoriesIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,

            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();
                window.addEventListener('refresh-categories-data', () => this.fetchData(1));

                window.addEventListener('reset-filters', () => {
                    document.getElementById('filterForm').reset();
                    document.querySelectorAll('input[type="hidden"]').forEach(i => i.value = '');
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    this.fetchData(1);
                });

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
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
                const el = document.getElementById('categoryStatusChart');
                if (el) {
                    this.statusChart = echarts.init(el);
                    this.renderCharts();
                    window.addEventListener('resize', () => this.statusChart.resize());
                }
            },

            renderCharts() {
                if (!this.statusChart) return;
                const total = this.chartData.status.reduce((s, d) => s + d.value, 0);
                this.statusChart.setOption({
                    tooltip: { trigger: 'item', backgroundColor: 'rgba(15, 23, 42, 0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' }, formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontFamily: 'Tahoma', fontSize: 11 } },
                    series: [{
                        type: 'pie', radius: ['55%', '75%'], avoidLabelOverlap: false,
                        itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3 },
                        label: { show: false },
                        data: this.chartData.status,
                        animationDuration: 200
                    }],
                    graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 20, fontWeight: 'bold', fill: '#1e293b', fontFamily: 'Tahoma' } }
                }, true);
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const form = document.getElementById('filterForm');
                const params = new URLSearchParams(new FormData(form));
                params.append('page', page);

                fetch(`{{ route('admin.categories.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    this.stats = data.stats;
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-active').dataset.value = data.stats.active;
                    document.getElementById('stat-inactive').dataset.value = data.stats.inactive;
                    document.getElementById('stat-products').dataset.value = data.stats.products;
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