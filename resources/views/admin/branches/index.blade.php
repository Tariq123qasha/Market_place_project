{{-- resources/views/admin/branches/index.blade.php --}}
@extends('layouts.app')
@section('title', 'إدارة الفروع')

@section('content')

{{-- 1. تعريف مصفوفات البيانات --}}
@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الفروع',  'value' => $stats['total'],                        'icon' => 'fa-code-branch',  'color' => 'indigo'],
        ['id' => 'stat-active',   'title' => 'نشط',            'value' => $stats['active'],                       'icon' => 'fa-check-circle', 'color' => 'emerald'],
        ['id' => 'stat-pending',  'title' => 'قيد المراجعة',   'value' => $stats['pending'],                      'icon' => 'fa-clock',        'color' => 'amber'],
        ['id' => 'stat-banned',   'title' => 'محظور / معلق',   'value' => $stats['banned'] + $stats['suspended'], 'icon' => 'fa-ban',          'color' => 'rose'],
    ];

    $chartItems = [
        ['id' => 'statusChart', 'title' => 'توزيع حالات الفروع', 'height' => 'h-[260px]'],
        // زيادة الارتفاع على الموبايل لضمان ظهور الأرقام بشكل مريح
        ['id' => 'growthChart', 'title' => 'نمو تسجيل الفروع', 'height' => 'h-[300px] sm:h-[260px]'],
    ];
@endphp

<div class="bg-slate-50/70 min-h-screen relative" 
     x-data="branchesIndex()" 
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
                            <i class="fas fa-code-branch text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إدارة الفروع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> 
                            <span>متابعة واعتماد فروع المتاجر</span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="font-bold text-white" x-text="stats.total + ' فرع'"></span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Stats --}}
        <x-stats-grid :items="$statItems" />

        {{-- Charts --}}
        <x-charts-grid :items="$chartItems" />

        {{-- الفلاتر --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">البحث عن فرع</label>
                <x-smart-select 
                    name="branch_id" 
                    :items="$searchableBranches" 
                    :selected-id="request('branch_id')" 
                    placeholder="اسم المتجر أو البريد..." 
                    empty-label="كل الفروع" 
                />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">حالة الفرع</label>
                <x-smart-select 
                    name="status" 
                    :items="[
                        ['id' => 'active',    'name' => 'نشط'],
                        ['id' => 'pending',   'name' => 'معلق'],
                        ['id' => 'suspended', 'name' => 'معلق مؤقتاً'],
                        ['id' => 'banned',    'name' => 'محظور'],
                    ]" 
                    :selected-id="request('status')" 
                    placeholder="كل الحالات" 
                    empty-label="كل الحالات" 
                />
            </div>
        </x-filters>

        {{-- Table Container --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm relative overflow-hidden min-h-[400px]">
            <div x-show="loadingTable" class="absolute inset-0 bg-white/70 backdrop-blur-sm z-30 flex items-center justify-center rounded-2xl md:rounded-3xl" style="display: none;">
                <div class="flex flex-col items-center gap-3">
                    <div class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-indigo-600">جارٍ التحديث...</span>
                </div>
            </div>

            <div id="table-container">
                @include('admin.branches._table', ['branches' => $branches])
            </div>
        </div>

        {{-- Approve Modal --}}
        <div x-show="approveModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-transition.opacity.duration.150ms>
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="approveModal.open = false"></div>
            <div class="relative bg-white rounded-2xl md:rounded-3xl w-full max-w-md overflow-hidden shadow-2xl border border-slate-200/50" @click.outside="approveModal.open = false">
                <div class="p-5 border-b border-slate-100 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center shrink-0">
                        <i class="fas fa-check-circle text-emerald-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900">موافقة على الفرع</h3>
                        <p class="text-xs text-slate-500">سيتم تفعيل الفرع مباشرة بعد الموافقة.</p>
                    </div>
                </div>
                <div class="p-5 flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="approveModal.open = false" class="min-h-[44px] px-4 py-2 text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl transition duration-150">إلغاء</button>
                    <button type="button" @click="submitApprove" :disabled="loadingAction" class="min-h-[44px] px-6 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl shadow-lg font-bold text-sm active:scale-95 transition duration-150 disabled:opacity-50">
                        <span x-text="loadingAction ? 'جارٍ...' : 'موافقة'"></span>
                    </button>
                </div>
            </div>
        </div>

    </div>

    {{-- الإشعارات --}}
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    function branchesIndex() {
        return {
            loadingAction: false,
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData ?? []),
            approveModal: { open: false, id: null },
            statusChart: null,
            growthChart: null,

            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();

                // الاستماع لحدث مسح الفلاتر
                window.addEventListener('reset-filters', () => {
                    document.querySelectorAll('[data-smart-select]').forEach(select => {
                        if (select._smartSelect) select._smartSelect.clear();
                    });
                    if (window.Livewire) Livewire.dispatch('reset-smart-select');
                    const hiddenInput = document.querySelector('input[type="hidden"][name="branch_id"]');
                    if (hiddenInput) hiddenInput.value = '';
                    this.fetchData(1);
                });

                // التحديث الفوري عند تغيير الفلاتر
                document.querySelectorAll('[data-smart-select]').forEach(select => {
                    select.addEventListener('smartselect:change', () => this.fetchData(1));
                });

                window.addEventListener('smart-select-changed', (event) => {
                    if (event.detail.name === 'branch_id' || event.detail.name === 'status') {
                        const hiddenInput = document.querySelector(`input[type="hidden"][name="${event.detail.name}"]`);
                        if (hiddenInput) hiddenInput.value = event.detail.value;
                        this.fetchData(1);
                    }
                });

                // فتح المودال من الجدول
                window.addEventListener('open-approve-branch', (e) => {
                    this.approveModal = { open: true, id: e.detail.id };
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
                this.growthChart = echarts.init(document.getElementById('growthChart'));
                this.renderCharts();

                window.addEventListener('resize', () => {
                    if (this.statusChart) this.statusChart.resize();
                    if (this.growthChart) this.growthChart.resize();
                });
            },

            renderCharts() {
                // 1. مخطط الحالات
                const statusData = this.chartData.status || [];
                const totalStatus = statusData.reduce((s, d) => s + (d.value || 0), 0);

                this.statusChart.setOption({
                    tooltip: { trigger: 'item', backgroundColor: 'rgba(15, 23, 42, 0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' }, formatter: '{b}: {c} ({d}%)' },
                    legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, textStyle: { fontFamily: 'Tahoma', fontSize: 11 } },
                    series: [{
                        type: 'pie', radius: ['60%', '80%'], avoidLabelOverlap: false,
                        itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 3, shadowBlur: 10, shadowColor: 'rgba(0,0,0,0.05)' },
                        label: { show: false },
                        emphasis: { scale: true, scaleSize: 5, label: { show: false } },
                        data: statusData,
                        animationDuration: 200, animationEasing: 'cubicOut'
                    }],
                    graphic: {
                        type: 'text', left: 'center', top: '42%',
                        style: { text: totalStatus.toString(), fontSize: 20, fontWeight: 'bold', fill: '#1e293b', fontFamily: 'Tahoma' }
                    }
                }, true);

                // 2. مخطط النمو (مع إصلاح أرقام المحاور للموبايل)
                const growth = this.chartData.growth || { categories: [], values: [] };

                this.growthChart.setOption({
                    tooltip: { trigger: 'axis', backgroundColor: 'rgba(15,23,42,0.9)', borderWidth: 0, textStyle: { color: '#fff', fontFamily: 'Tahoma' } },
                    
                    // ✅ تعديل الهوامش لضمان ظهور الأرقام
                    grid: { 
                        left: '10', 
                        right: '15', 
                        bottom: '30', 
                        top: '15', 
                        containLabel: true 
                    },
                    
                    xAxis: { 
                        type: 'category', 
                        data: growth.categories, 
                        axisLabel: { 
                            fontFamily: 'Tahoma', 
                            fontSize: 10,
                            interval: 0,
                            formatter: function (value) {
                                if (value && value.includes('-')) {
                                    const parts = value.split('-');
                                    return parts[1] + '/' + parts[0].slice(2); // يختصر التاريخ ليكون 10/23
                                }
                                return value;
                            }
                        }, 
                        axisLine: { show: false } 
                    },
                    
                    yAxis: { 
                        type: 'value', 
                        axisLabel: { fontFamily: 'Tahoma', fontSize: 10 }, 
                        splitLine: { lineStyle: { color: '#f1f5f9' } } 
                    },
                    
                    series: [{
                        type: 'line', smooth: true, data: growth.values,
                        itemStyle: { color: '#6366f1' }, lineStyle: { width: 3 },
                        areaStyle: {
                            color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                                { offset: 0, color: 'rgba(99, 102, 241, 0.3)' },
                                { offset: 1, color: 'rgba(99, 102, 241, 0)' }
                            ])
                        },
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

                fetch(`{{ route('admin.branches.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('table-container').innerHTML = data.html;

                    this.stats = data.stats;
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-active').dataset.value = data.stats.active;
                    document.getElementById('stat-pending').dataset.value = data.stats.pending;
                    document.getElementById('stat-banned').dataset.value = data.stats.banned + data.stats.suspended;
                    this.animateStats();

                    if (data.chartData) {
                        this.chartData = data.chartData;
                        this.renderCharts();
                    }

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

            showToast(type, message) {
                window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } }));
            },

            submitApprove() {
                if (!this.approveModal.id) return;
                this.loadingAction = true;

                fetch(`/admin/branches/${this.approveModal.id}/approve`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(async res => {
                    const data = await res.json();
                    if (!res.ok || data.success === false) throw new Error(data.message || 'حدث خطأ');
                    return data;
                })
                .then(data => {
                    this.loadingAction = false;
                    this.approveModal.open = false;
                    this.showToast('success', data.message || 'تمت الموافقة على الفرع بنجاح');
                    this.fetchData(1);
                })
                .catch(err => {
                    this.loadingAction = false;
                    this.showToast('error', err.message);
                });
            }
        }
    }

    // دالة تُستدعى من الجدول لفتح المودال
    function approveBranch(id) {
        window.dispatchEvent(new CustomEvent('open-approve-branch', { detail: { id: id } }));
    }
</script>
@endpush