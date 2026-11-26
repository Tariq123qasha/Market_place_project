@extends('layouts.app')
@section('title', 'الإشعارات الجماعية')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الإشعارات', 'value' => $stats['total'],      'icon' => 'fa-bell',        'color' => 'indigo'],
        ['id' => 'stat-unread',   'title' => 'غير مقروءة',       'value' => $stats['unread'],     'icon' => 'fa-envelope',    'color' => 'rose'],
        ['id' => 'stat-today',    'title' => 'إشعارات اليوم',    'value' => $stats['today'],      'icon' => 'fa-calendar-day','color' => 'emerald'],
        ['id' => 'stat-bulk',     'title' => 'الجماعية المرسلة', 'value' => $stats['bulk_sent'],  'icon' => 'fa-paper-plane', 'color' => 'violet'],
    ];

    $chartItems = [['id' => 'bulkStatusChart', 'title' => 'حالة الإشعارات الجماعية', 'height' => 'h-[280px]']];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="notificationsIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="إدارة الإشعارات"
            subtitle="{{ number_format($stats['total']) }} إشعار فردي · {{ number_format($stats['bulk_total']) }} إشعار جماعي"
            icon="fa-bullhorn"
            color="indigo"
            :action-url="route('admin.notifications.create')"
            action-label="إشعار جديد"
            action-icon="fa-plus"
        >
            <x-slot:actions>
                <form method="POST" action="{{ route('admin.notifications.mark-all-read') }}" class="inline">
                    @csrf
                    <button type="submit" onclick="return confirm('تعليم كل الإشعارات كمقروءة؟')" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-xs rounded-xl transition">
                        <i class="fas fa-check-double text-[10px]"></i> تعليم الكل مقروء
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.notifications.cleanup') }}" class="inline">
                    @csrf @method('DELETE')
                    <button type="submit" onclick="return confirm('حذف الإشعارات المقروءة الأقدم من 30 يوم؟')" class="inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-xs rounded-xl transition">
                        <i class="fas fa-broom text-[10px]"></i> تنظيف
                    </button>
                </form>
            </x-slot:actions>
        </x-hero>

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="عنوان أو نص الإشعار..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="status" :items="[['id'=>'draft','name'=>'مسودة'],['id'=>'scheduled','name'=>'مجدولة'],['id'=>'sent','name'=>'مُرسلة'],['id'=>'failed','name'=>'فشلت']]" :selected-id="request('status')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ التحديث..." />
            <div id="table-container">
                @include('admin.notifications._table', ['bulkNotifications' => $bulkNotifications])
            </div>
        </div>
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    window.NotificationActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        async action(id, url, method, confirmMsg) {
            if (confirmMsg && !confirm(confirmMsg)) return;
            try {
                const res = await fetch(url, {
                    method: method,
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                this.notify('success', data.message);
                window.dispatchEvent(new CustomEvent('refresh-notifications'));
            } catch (err) {
                this.notify('error', err.message);
            }
        }
    };

    function notificationsIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,
            searchTimer: null,

            init() {
                this.updateStats(this.stats);
                this.initCharts();
                this.bindPagination();
                window.addEventListener('refresh-notifications', () => this.fetchData(1));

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
                const fields = { total: 'stat-total', unread: 'stat-unread', today: 'stat-today', bulk_sent: 'stat-bulk' };
                Object.entries(fields).forEach(([key, id]) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = Number(stats[key] ?? 0).toLocaleString();
                });
            },

            initCharts() {
                const el = document.getElementById('bulkStatusChart');
                if (el) {
                    this.statusChart = echarts.init(el);
                    this.renderCharts();
                    window.addEventListener('resize', () => this.statusChart.resize());
                }
            },

            renderCharts() {
                if (!this.statusChart) return;
                const total = this.chartData.bulk_status.reduce((s, d) => s + d.value, 0);
                this.statusChart.setOption({
                    animation: false,
                    tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle' },
                    series: [{
                        type: 'pie', radius: ['55%', '75%'], data: this.chartData.bulk_status,
                        label: { show: false }
                    }],
                    graphic: { type: 'text', left: 'center', top: '42%', style: { text: total.toString(), fontSize: 20, fontWeight: 'bold' } }
                }, true);
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                const params = new URLSearchParams(new FormData(document.getElementById('filterForm')));
                params.append('page', page);

                fetch(`{{ route('admin.notifications.index') }}?${params.toString()}`, {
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
                .finally(() => { this.loadingTable = false; });
            },

            bindPagination() {
                document.querySelectorAll('#table-container .pagination-container a').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const page = new URL(link.href).searchParams.get('page');
                        this.fetchData(page);
                    });
                });
            }
        }
    }
</script>
@endpush