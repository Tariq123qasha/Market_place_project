@extends('layouts.app')
@section('title', 'إدارة المندوبين')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي المندوبين', 'value' => $stats['total'],       'icon' => 'fa-users',      'color' => 'indigo'],
        ['id' => 'stat-active',   'title' => 'نشط',              'value' => $stats['active'],      'icon' => 'fa-user-check', 'color' => 'emerald'],
        ['id' => 'stat-online',   'title' => 'متصل الآن',        'value' => $stats['online'],      'icon' => 'fa-wifi',       'color' => 'sky'],
        ['id' => 'stat-kyc',      'title' => 'KYC معلق',         'value' => $stats['pending_kyc'], 'icon' => 'fa-id-card',    'color' => 'amber'],
    ];

    $chartItems = [['id' => 'statusChart', 'title' => 'توزيع حالات المندوبين', 'height' => 'h-[280px]']];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="agentsIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="مندوبو التوصيل"
            subtitle="إدارة كاملة للمندوبين، الورديات، والتوصيلات"
            icon="fa-motorcycle"
            color="indigo"
            :action-url="route('admin.delivery.agents.create')"
            action-label="إضافة مندوب"
            action-icon="fa-plus"
            :count="$stats['total']"
            count-label="مندوب"
        >
            <x-slot:actions>
                <a href="{{ route('admin.delivery.reports.dashboard') }}" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl transition-all">
                    <i class="fas fa-chart-line text-xs"></i> التقارير
                </a>
            </x-slot:actions>
        </x-hero>

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
         <div class="relative z-50">
    <label class="block text-[11px] font-bold text-slate-600 mb-1.5">
        البحث عن مندوب
    </label>

    <x-smart-select
        name="agent_id"
        :items="$searchableAgents"
        :selected-id="request('agent_id')"
        placeholder="ابحث باسم المندوب..."
        emptyLabel="كل المندوبين"
    />
</div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الفرع</label>
                <x-smart-select name="branch_id" :items="$searchableBranches" :selected-id="request('branch_id')" placeholder="كل الفروع" empty-label="كل الفروع" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="status" :items="collect(\App\Enums\Delivery\AgentStatus::cases())->map(fn($s) => ['id' => $s->value, 'name' => $s->label()])->toArray()" :selected-id="request('status')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
            <div class="relative z-20">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">KYC</label>
                <x-smart-select name="kyc" :items="[['id'=>'verified','name'=>'موثّق'],['id'=>'pending','name'=>'معلق'],['id'=>'rejected','name'=>'مرفوض']]" :selected-id="request('kyc')" placeholder="الكل" empty-label="الكل" />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" />
            <div id="table-container">
                @include('admin.delivery.agents._table', ['agents' => $agents])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    // ✅ كائن الأزرار العام (للأكشنز)
    window.AgentActions = {
        loading: false,
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        
        async toggleSuspend(id, url, isSuspended) {
            if (isSuspended && !confirm('هل أنت متأكد من إيقاف هذا المندوب؟ سيتم إنهاء ورديته الحالية.')) return;
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message || 'تم التحديث بنجاح');
                window.dispatchEvent(new CustomEvent('refresh-agents-data'));
            } catch (err) {
                this.notify('error', err.message);
            } finally {
                this.loading = false;
            }
        },

        async verifyKyc(id, url) {
            if (!confirm('توثيق KYC لهذا المندوب؟')) return;
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message || 'تم التوثيق بنجاح');
                window.dispatchEvent(new CustomEvent('refresh-agents-data'));
            } catch (err) {
                this.notify('error', err.message);
            } finally {
                this.loading = false;
            }
        },

        async destroy(id, url, name) {
            if (!confirm(`هل أنت متأكد من حذف «${name}»؟`)) return;
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message || 'تم الحذف بنجاح');
                window.dispatchEvent(new CustomEvent('refresh-agents-data'));
            } catch (err) {
                this.notify('error', err.message);
            } finally {
                this.loading = false;
            }
        }
    };

    function agentsIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,
            searchTimer: null,

            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();
                
                window.addEventListener('refresh-agents-data', () => this.fetchData(1));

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
                const el = document.getElementById('statusChart');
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

                fetch(`{{ route('admin.delivery.agents.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    
                    this.stats = data.stats;
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-active').dataset.value = data.stats.active;
                    document.getElementById('stat-online').dataset.value = data.stats.online;
                    document.getElementById('stat-kyc').dataset.value = data.stats.pending_kyc;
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