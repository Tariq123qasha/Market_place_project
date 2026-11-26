{{-- resources/views/admin/users/index.blade.php --}}
@extends('layouts.app')
@section('title', 'إدارة المستخدمين')

@section('content')

{{-- 1. تعريف مصفوفات البيانات (يفضل تمريرها من الكنترولر لاحقاً) --}}
@php
    $statItems = [
        ['id' => 'stat-total',     'title' => 'الإجمالي',      'value' => $stats['total'],     'icon' => 'fa-users',          'color' => 'indigo'],
        ['id' => 'stat-active',    'title' => 'نشط',           'value' => $stats['active'],    'icon' => 'fa-user-check',     'color' => 'emerald'],
        ['id' => 'stat-suspended', 'title' => 'موقوف',         'value' => $stats['suspended'], 'icon' => 'fa-user-slash',     'color' => 'rose'],
        ['id' => 'stat-pending',   'title' => 'قيد المراجعة',  'value' => $stats['pending'],   'icon' => 'fa-clock',          'color' => 'amber'],
    ];

    $chartItems = [
        ['id' => 'statusChart', 'title' => 'توزيع حالات المستخدمين'],
        ['id' => 'typeChart',   'title' => 'توزيع أنواع المستخدمين'],
    ];
@endphp

<div class="bg-slate-50/70 min-h-screen relative" 
     x-data="usersIndex({{ json_encode($users->pluck('status', 'id')) }})" 
     x-init="init()">

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-users-cog text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إدارة المستخدمين</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>إدارة كل الحسابات (بما فيها العملاء)</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.users.create') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-200">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-200"></i> إضافة مستخدم
                </a>
            </div>
        </div>

        {{-- 2. Stats (تمرير المصفوفة فقط) --}}
        <x-stats-grid :items="$statItems" />

        {{-- 3. Charts (تمرير المصفوفة فقط) --}}
        <x-charts-grid :items="$chartItems" />

        {{-- 4. الفلاتر --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">بحث باسم المستخدم</label>
                <livewire:smart-select wire:key="user-search-livewire" model="App\Models\User" name="search" search-columns="first_name,last_name,email" label-column="full_name" placeholder="ابحث بالاسم..." empty-label="كل المستخدمين" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">نوع المستخدم</label>
                <x-smart-select name="user_type" :items="collect($userTypeOptions)->map(fn($t) => ['id' => $t->value, 'name' => $t->label()])->values()->toArray()" :selected-id="$filters['user_type'] ?? ''" placeholder="كل الأنواع" empty-label="كل الأنواع" />
            </div>
            <div class="relative z-30">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الحالة</label>
                <x-smart-select name="status" :items="collect($statusOptions)->map(fn($s) => ['id' => $s->value, 'name' => $s->label()])->values()->toArray()" :selected-id="$filters['status'] ?? ''" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
        </x-filters>

        {{-- 5. Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <div x-show="loadingTable" class="absolute inset-0 bg-white/70 backdrop-blur-sm z-30 flex items-center justify-center rounded-2xl md:rounded-3xl" style="display: none;">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-indigo-600">جارٍ التحديث...</span>
                </div>
            </div>

            <div id="table-container">
                @include('admin.users.partials._table', ['users' => $users])
            </div>
        </div>

        {{-- Suspend Modal --}}
        <div x-show="suspendModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity.duration.150ms>
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="suspendModal.open = false"></div>
            <div class="relative bg-white rounded-2xl md:rounded-3xl w-full max-w-md overflow-hidden shadow-2xl border border-slate-200/50" @click.outside="suspendModal.open = false">
                <div class="p-5 border-b border-slate-100 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center shrink-0"><i class="fas fa-pause text-amber-600"></i></div>
                    <div>
                        <h3 class="font-bold text-slate-900">إيقاف مستخدم</h3>
                        <p class="text-xs text-slate-500" x-text="suspendModal.name"></p>
                    </div>
                </div>
                <form @submit.prevent="submitSuspend" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب الإيقاف (اختياري)</label>
                        <textarea x-model="suspendModal.reason" rows="3" maxlength="500" placeholder="اذكر سبب الإيقاف..." class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition duration-150 resize-none"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="suspendModal.open = false" class="min-h-[44px] px-4 py-2 text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl transition duration-150">إلغاء</button>
                        <button type="submit" :disabled="loadingAction" class="min-h-[44px] px-6 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl shadow-lg font-bold text-sm active:scale-95 transition duration-150 disabled:opacity-50">
                            <span x-text="loadingAction ? 'جارٍ...' : 'إيقاف'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    {{-- 6. مكون الإشعارات العام --}}
    <x-toast />
    
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    function usersIndex(initialStatuses) {
        return {
            openMenu: null,
            loadingAction: false,
            loadingTable: false,
            userStatuses: initialStatuses,
            stats: @json($stats),
            chartData: @json($chartData ?? []),
            typeChartData: @json($typeChartData ?? []),
            suspendModal: { open: false, id: null, name: '', reason: '' },
            statusChart: null,
            typeChart: null,
            
            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();

                window.addEventListener('reset-filters', () => {
                    document.querySelectorAll('[data-smart-select]').forEach(select => {
                        if (select._smartSelect) select._smartSelect.clear();
                    });
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    
                    const hiddenInput = document.querySelector('input[type="hidden"][name="search"]');
                    if(hiddenInput) hiddenInput.value = '';

                    this.fetchData(1);
                });

                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                window.addEventListener('smart-select-changed', (event) => {
                    if (event.detail.name === 'search') {
                        const hiddenInput = document.querySelector('input[type="hidden"][name="search"]');
                        if(hiddenInput) hiddenInput.value = event.detail.value;
                        this.fetchData(1);
                    }
                });
            },

            animateStats() {
                document.querySelectorAll('[data-value]').forEach(el => {
                    let target = parseInt(el.dataset.value) || 0;
                    let start = 0;
                    let duration = 200;
                    let startTime = null;
                    const step = (timestamp) => {
                        if (!startTime) startTime = timestamp;
                        const progress = Math.min((timestamp - startTime) / duration, 1);
                        el.innerHTML = Math.floor(progress * target).toLocaleString();
                        if (progress < 1) requestAnimationFrame(step);
                        else el.innerHTML = target.toLocaleString();
                    };
                    requestAnimationFrame(step);
                });
            },

            initCharts() {
                this.statusChart = echarts.init(document.getElementById('statusChart'));
                this.typeChart = echarts.init(document.getElementById('typeChart'));
                this.renderCharts();
                
                window.addEventListener('resize', () => {
                    if(this.statusChart) this.statusChart.resize();
                    if(this.typeChart) this.typeChart.resize();
                });
            },

            renderCharts() {
                const totalUsers = this.stats.total || 0;
                this.statusChart.setOption({
                    tooltip: { trigger: 'item', backgroundColor: 'rgba(15, 23, 42, 0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' }, formatter: '{b}: {c} ({d}%)' },
                    series: [{
                        type: 'pie', radius: ['65%', '85%'], avoidLabelOverlap: false,
                        itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3, shadowBlur: 10, shadowColor: 'rgba(0,0,0,0.05)' },
                        label: { show: false }, emphasis: { scale: true, scaleSize: 5, label: { show: false } },
                        data: [
                            { value: this.stats.active, name: 'نشط', itemStyle: { color: '#10b981' } },
                            { value: this.stats.suspended, name: 'موقوف', itemStyle: { color: '#f43f5e' } },
                            { value: this.stats.pending, name: 'قيد المراجعة', itemStyle: { color: '#f59e0b' } }
                        ],
                        animationDuration: 200, animationEasing: 'cubicOut'
                    }],
                    graphic: { type: 'text', left: 'center', top: 'center', style: { text: totalUsers.toLocaleString(), fontSize: 20, fontWeight: 'bold', fill: '#1e293b', fontFamily: 'Tahoma' } }
                }, true);

                this.typeChart.setOption({
                    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, backgroundColor: 'rgba(15,23,42,0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' } },
                    grid: { left: '3%', right: '10%', bottom: '5%', top: '10%', containLabel: true },
                    xAxis: { type: 'value', show: false },
                    yAxis: { 
                        type: 'category', 
                        data: this.typeChartData.map(item => item.name), 
                        axisLabel: { fontFamily: 'Tahoma', fontWeight: 'bold', color: '#475569' }, 
                        axisLine: { show: false }, axisTick: { show: false } 
                    },
                    series: [{
                        type: 'bar', data: this.typeChartData, showBackground: true, backgroundStyle: { color: '#f1f5f9', borderRadius: 10 },
                        itemStyle: { borderRadius: 10 }, barWidth: '40%',
                        label: { show: true, position: 'right', fontFamily: 'Tahoma', fontWeight: 'bold', color: '#334155' },
                        animationDuration: 200, animationEasing: 'cubicOut'
                    }]
                }, true);
            },

            fetchData(page = 1) {
                this.loadingTable = true;
                
                const form = document.getElementById('filterForm');
                const formData = new FormData(form);
                const params = new URLSearchParams(formData);
                params.append('page', page);

                fetch(`{{ route('admin.users.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;
                    
                    this.stats = data.stats;
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-active').dataset.value = data.stats.active;
                    document.getElementById('stat-suspended').dataset.value = data.stats.suspended;
                    document.getElementById('stat-pending').dataset.value = data.stats.pending;

                    this.animateStats();

                    this.chartData = data.chartData;
                    this.typeChartData = data.typeChartData;
                    this.renderCharts();

                    this.bindPagination();
                })
                .catch(err => console.error(err))
                .finally(() => { this.loadingTable = false; });
            },

            bindPagination() {
                document.querySelectorAll('#table-container .pagination-container a').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const url = new URL(link.href);
                        const page = url.searchParams.get('page');
                        this.fetchData(page);
                        window.scrollTo({ top: document.getElementById('table-container').offsetTop - 100, behavior: 'smooth' });
                    });
                });
            },

            showToast(type, message) {
                window.dispatchEvent(new CustomEvent('toast', { 
                    detail: { type: type, message: message } 
                }));
            },

            suspendUser(id, name) {
                this.suspendModal = { open: true, id, name, reason: '' };
            },

            submitSuspend() {
                this.loadingAction = true;
                fetch(`/admin/users/${this.suspendModal.id}/suspend`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                    body: JSON.stringify({ reason: this.suspendModal.reason })
                })
                .then(async res => {
                    const data = await res.json();
                    if(!res.ok) throw new Error(data.message || 'Error');
                    return data;
                })
                .then(data => {
                    this.loadingAction = false;
                    this.suspendModal.open = false;
                    this.showToast('success', data.message);
                    this.userStatuses[this.suspendModal.id] = 'suspended';
                    this.fetchData(1); 
                })
                .catch(err => {
                    this.loadingAction = false;
                    this.showToast('error', err.message);
                });
            },

            changeStatus(id, action) {
                this.loadingAction = true;
                fetch(`/admin/users/${id}/${action}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                    body: JSON.stringify({})
                })
                .then(async res => {
                    const data = await res.json();
                    if(!res.ok) throw new Error(data.message || 'Error');
                    return data;
                })
                .then(data => {
                    this.loadingAction = false;
                    this.showToast('success', data.message);
                    this.userStatuses[id] = 'active';
                    this.fetchData(1);
                })
                .catch(err => {
                    this.loadingAction = false;
                    this.showToast('error', err.message);
                });
            },

            deleteUser(id, name) {
                if (!confirm(`هل أنت متأكد من حذف ${name}؟`)) return;
                this.loadingAction = true;
                fetch(`/admin/users/${id}`, {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
                })
                .then(async res => {
                    const data = await res.json();
                    if(!res.ok) throw new Error(data.message || 'Error');
                    return data;
                })
                .then(data => {
                    this.loadingAction = false;
                    this.showToast('success', data.message);
                    this.fetchData(1);
                })
                .catch(err => {
                    this.loadingAction = false;
                    this.showToast('error', err.message);
                });
            }
        }
    }
</script>
@endpush