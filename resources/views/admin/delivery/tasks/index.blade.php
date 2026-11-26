@extends('layouts.app')
@section('title', 'إدارة المهام')

@php
    $statItems = [
        ['id' => 'stat-total',       'title' => 'إجمالي المهام', 'value' => $stats['total'],       'icon' => 'fa-tasks',         'color' => 'indigo'],
        ['id' => 'stat-pending',     'title' => 'بانتظار الإسناد', 'value' => $stats['pending'],     'icon' => 'fa-clock',         'color' => 'slate'],
        ['id' => 'stat-in-progress', 'title' => 'قيد التوصيل',   'value' => $stats['in_progress'], 'icon' => 'fa-motorcycle',    'color' => 'amber'],
        ['id' => 'stat-completed',   'title' => 'مكتملة',        'value' => $stats['completed'],   'icon' => 'fa-check-circle',  'color' => 'emerald'],
        ['id' => 'stat-cancelled',   'title' => 'ملغاة',         'value' => $stats['cancelled'],   'icon' => 'fa-times-circle',  'color' => 'rose'],
    ];

    $chartItems = [['id' => 'statusChart', 'title' => 'توزيع حالات المهام', 'height' => 'h-[280px]']];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="tasksIndex()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="إدارة المهام"
            subtitle="متابعة وتتبع جميع مهام التوصيل"
            icon="fa-tasks"
            color="indigo"
            :count="$stats['total']"
            count-label="مهمة"
        />

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        {{-- Filters --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث</label>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="رقم المهمة، اسم العميل..." class="w-full px-4 min-h-[44px] text-sm border-2 border-slate-200 rounded-xl bg-slate-50 focus:border-indigo-400 focus:bg-white outline-none transition">
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="status" :items="collect(\App\Enums\Delivery\TaskStatus::cases())->map(fn($s) => ['id' => $s->value, 'name' => $s->label()])->toArray()" :selected-id="request('status')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">المندوب</label>
                <x-smart-select name="agent_id" :items="$searchableAgents" :selected-id="request('agent_id')" placeholder="كل المندوبين" empty-label="كل المندوبين" />
            </div>
            <div class="relative z-20">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الأولوية</label>
                <x-smart-select name="priority" :items="[
                    ['id'=>'urgent','name'=>'عاجل'],
                    ['id'=>'high','name'=>'عالي'],
                    ['id'=>'normal','name'=>'عادي'],
                    ['id'=>'low','name'=>'منخفض']
                ]" :selected-id="request('priority')" placeholder="كل الأولويات" empty-label="كل الأولويات" />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <x-loading-overlay show="loadingTable" message="جارٍ تحميل المهام..." />
            <div id="table-container">
                @include('admin.delivery.tasks._table', ['tasks' => $tasks])
            </div>
        </div>

        {{-- Cancel Modal --}}
        <div x-show="cancelModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity>
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="cancelModal.open = false"></div>
            <div class="relative bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-2xl" @click.outside="cancelModal.open = false">
                <div class="p-5 border-b border-slate-100 flex items-center gap-3 bg-rose-50/30">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-ban text-rose-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900">إلغاء المهمة</h3>
                        <p class="text-[11px] text-slate-500">سيتم إلغاء المهمة نهائياً ولا يمكن التراجع.</p>
                    </div>
                </div>
                <form @submit.prevent="submitCancel" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الإلغاء <span class="text-rose-500">*</span></label>
                        <textarea x-model="cancelModal.reason" rows="3" required placeholder="اذكر سبب الإلغاء..." class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 outline-none transition resize-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="cancelModal.open = false" class="min-h-[44px] px-4 py-2 text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl transition">إلغاء</button>
                        <button type="submit" :disabled="cancelModal.loading" class="min-h-[44px] px-6 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl shadow-lg font-bold text-sm active:scale-95 transition disabled:opacity-50">
                            <span x-text="cancelModal.loading ? 'جارٍ...' : 'تأكيد الإلغاء'"></span>
                        </button>
                    </div>
                </form>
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
    window.TaskActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        openCancel(id, url, taskNumber) {
            window.dispatchEvent(new CustomEvent('open-cancel-modal', { detail: { id, url, taskNumber } }));
        }
    };

    function tasksIndex() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,
            searchTimer: null,
            
            cancelModal: { open: false, id: null, url: '', taskNumber: '', reason: '', loading: false },

            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();
                
                // الاستماع للأحداث
                window.addEventListener('open-cancel-modal', (e) => {
                    this.cancelModal = { 
                        open: true, 
                        id: e.detail.id, 
                        url: e.detail.url, 
                        taskNumber: e.detail.taskNumber, 
                        reason: '', 
                        loading: false 
                    };
                });
                window.addEventListener('refresh-tasks-data', () => this.fetchData(1));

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

                fetch(`{{ route('admin.delivery.tasks.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    
                    this.stats = data.stats;
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-pending').dataset.value = data.stats.pending;
                    document.getElementById('stat-in-progress').dataset.value = data.stats.in_progress;
                    document.getElementById('stat-completed').dataset.value = data.stats.completed;
                    document.getElementById('stat-cancelled').dataset.value = data.stats.cancelled;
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
            },

            async submitCancel() {
                if (!this.cancelModal.reason.trim()) return;
                this.cancelModal.loading = true;
                try {
                    const res = await fetch(this.cancelModal.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ reason: this.cancelModal.reason })
                    });
                    const data = await res.json();
                    if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                    
                    TaskActions.notify('success', data.message);
                    this.cancelModal.open = false;
                    this.fetchData(1);
                } catch (err) {
                    TaskActions.notify('error', err.message);
                } finally {
                    this.cancelModal.loading = false;
                }
            }
        }
    }
</script>
@endpush