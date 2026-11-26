@extends('layouts.app')
@section('title', 'الإسناد')

@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي المهام', 'value' => $stats['total'],    'icon' => 'fa-tasks',     'color' => 'indigo'],
        ['id' => 'stat-pending',  'title' => 'بانتظار الإسناد', 'value' => $stats['pending'],  'icon' => 'fa-clock',     'color' => 'slate'],
        ['id' => 'stat-offered',  'title' => 'معروضة',       'value' => $stats['offered'],  'icon' => 'fa-paper-plane','color' => 'amber'],
        ['id' => 'stat-rejected', 'title' => 'مرفوضة',       'value' => $stats['rejected'], 'icon' => 'fa-times-circle','color' => 'rose'],
    ];

    $chartItems = [['id' => 'assignmentStatusChart', 'title' => 'حالة المهام', 'height' => 'h-[250px]']];
    
    $manualAgents = \App\Models\DeliveryAgent::query()
        ->active()
        ->select(['id', 'full_name', 'short_name'])
        ->orderBy('full_name')
        ->get()
        ->map(function ($agent) {
            $fullName = trim((string) $agent->full_name);
            $shortName = trim((string) $agent->short_name);

            return [
                'id' => $agent->id,
                'name' => $fullName
                    ?: ($shortName ?: 'مندوب #' . $agent->id),
            ];
        })
        ->values()
        ->all();
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen relative" x-data="assignmentPanel()" x-init="init()">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        <x-hero 
            title="لوحة الإسناد"
            subtitle="إدارة وتوزيع المهام على مندوبي التوصيل"
            icon="fa-route"
            color="indigo"
            :count="$stats['total']"
            count-label="مهمة بانتظار المعالجة"
        />

        <x-stats-grid :items="$statItems" />
        <x-charts-grid :items="$chartItems" />

        {{-- Filters --}}
        <x-filters id="filterForm" @submit.prevent="fetchData(1)" reset-event="reset-filters">
            <div class="relative z-50">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">حالة المهمة</label>
                <x-smart-select name="status" :items="[
                    ['id'=>'pending_assignment','name'=>'بانتظار الإسناد'],
                    ['id'=>'offered_to_agent','name'=>'معروضة'],
                    ['id'=>'rejected','name'=>'مرفوضة'],
                    ['id'=>'expired_offer','name'=>'منتهية']
                ]" :selected-id="request('status')" placeholder="كل الحالات" empty-label="كل الحالات" />
            </div>
            <div class="relative z-40">
                <label class="block text-[11px] font-bold text-slate-600 mb-1.5">الأولوية</label>
                <x-smart-select name="priority" :items="[
                    ['id'=>'urgent','name'=>'عاجل'],
                    ['id'=>'high','name'=>'عالي'],
                    ['id'=>'normal','name'=>'عادي'],
                    ['id'=>'low','name'=>'منخفض']
                ]" :selected-id="request('priority')" placeholder="كل الأولويات" empty-label="كل الأولويات" />
            </div>
        </x-filters>

        {{-- Main Layout: Split Screen --}}
        <div class="grid lg:grid-cols-2 gap-4 sm:gap-6 relative">
            
            {{-- العمود الأيسر: قائمة المهام --}}
            <div class="space-y-4 relative">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 flex items-center gap-2 text-sm sm:text-base">
                        <i class="fas fa-list text-indigo-500"></i>
                        <span>المهام (<span id="tasks-count" class="tabular-nums">{{ $stats['total'] }}</span>)</span>
                    </h3>
                </div>

                {{-- حاوية المهام --}}
                <div class="relative min-h-[400px]">
                    <x-loading-overlay show="loadingTable" message="جارٍ تحديث المهام..." rounded="rounded-2xl" />
                    <div id="tasks-container" class="space-y-4">
                        @include('admin.delivery.assignments._tasks-list', ['tasks' => $tasks])
                    </div>
                </div>
            </div>

            {{-- العمود الأيمن: لوحة الاقتراحات (Sticky) --}}
            <div class="space-y-4 lg:sticky lg:top-4 self-start">
                <h3 class="font-bold text-slate-900 flex items-center gap-2 text-sm sm:text-base">
                    <i class="fas fa-user-check text-indigo-500"></i>
                    <span>اقتراحات المندوبين</span>
                </h3>

                {{-- Empty State للاقتراحات --}}
                <div x-show="!selectedTask" class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-8 sm:p-12 text-center">
                    <div class="w-20 h-20 bg-slate-50 rounded-2xl mx-auto flex items-center justify-center mb-4">
                        <i class="fas fa-mouse-pointer text-3xl text-slate-300"></i>
                    </div>
                    <p class="text-slate-600 text-sm font-bold">اختر مهمة من القائمة لعرض المندوبين المقترحين</p>
                    <p class="text-[11px] text-slate-400 mt-1">سيظهر أفضل 5 مندوبين مع نقاط الملاءمة</p>
                </div>

                {{-- لوحة الاقتراحات --}}
                <div x-show="selectedTask" x-cloak class="bg-white rounded-2xl border border-slate-200/70 p-4 sm:p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold">اقتراحات للمهمة</p>
                            <p class="text-sm font-bold text-slate-900 font-mono" x-text="selectedTaskNumber"></p>
                        </div>
                        <button @click="closePanel()" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition-colors inline-flex items-center justify-center">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>

                    <template x-if="loading">
                        <div class="py-12 text-center">
                            <div class="w-12 h-12 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin mx-auto mb-3"></div>
                            <p class="text-[11px] text-slate-500 font-bold">جاري تحليل المندوبين...</p>
                        </div>
                    </template>

                    <template x-if="!loading && suggestions.length === 0">
                        <div class="py-12 text-center">
                            <div class="w-16 h-16 bg-slate-50 rounded-2xl mx-auto flex items-center justify-center mb-3">
                                <i class="fas fa-user-slash text-2xl text-slate-300"></i>
                            </div>
                            <p class="text-slate-600 font-bold text-sm">لا يوجد مندوبون متاحون</p>
                        </div>
                    </template>

                    <div class="space-y-3" x-show="!loading && suggestions.length > 0">
                        <template x-for="(s, index) in suggestions" :key="s.agent_id">
                            <div class="border border-slate-200/60 rounded-xl p-3 hover:border-indigo-300 hover:shadow-sm transition-all">
                                {{-- ... (نفس كود الاقتراحات السابق) ... --}}
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-2 flex-1 min-w-0">
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold flex-shrink-0" :class="index === 0 ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600'">
                                            <span x-text="index + 1"></span>
                                        </div>
                                        <img :src="s.avatar || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(s.name)" class="w-10 h-10 rounded-full object-cover flex-shrink-0 ring-2 ring-white shadow-sm">
                                        <div class="min-w-0">
                                            <p class="font-bold text-sm truncate text-slate-900" x-text="s.name"></p>
                                            <div class="flex items-center gap-1.5 text-[10px] text-slate-500 mt-0.5">
                                                <span><i class="fas fa-star text-amber-400 text-[9px]"></i> <span x-text="parseFloat(s.rating).toFixed(1)"></span></span>
                                                <span>·</span>
                                                <span><i class="fas fa-motorcycle text-[9px]"></i> <span x-text="s.current_load"></span></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <p class="text-2xl font-black tabular-nums" :class="s.score.total >= 80 ? 'text-emerald-600' : 'text-indigo-600'" x-text="Math.round(s.score.total)"></p>
                                    </div>
                                </div>
                  <button
    type="button"
    @click="assign(selectedTask, s.agent_id)"
    :disabled="assigningAgentId !== null"
    class="w-full min-h-[40px] px-3 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold rounded-lg transition-all flex items-center justify-center gap-2 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed"
>
    {{-- مؤشر التحميل للزر المضغوط فقط --}}
    <template x-if="String(assigningAgentId) === String(s.agent_id)">
        <span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
    </template>

    {{-- أيقونة الأزرار الأخرى --}}
    <template x-if="String(assigningAgentId) !== String(s.agent_id)">
        <i class="fas fa-check-circle text-[10px]"></i>
    </template>

    <span
        x-text="String(assigningAgentId) === String(s.agent_id) ? 'جاري الإسناد...' : 'إسناد المهمة'"
    ></span>
</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal: Manual Assign (تم الحفاظ عليه كما هو) --}}
        @include('admin.delivery.assignments._manual-assign-modal')
    </div>
    <x-toast />
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script>
    // ✅ كائن عام للتحكم بالمهام (لأن المهام يتم تحميلها عبر AJAX)
    window.AssignmentActions = {
        notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); },
        suggestFor(taskId, taskNumber) {
            window.dispatchEvent(new CustomEvent('trigger-suggest', { detail: { taskId, taskNumber } }));
        },
        openManualAssign(taskId, taskNumber) {
            window.dispatchEvent(new CustomEvent('trigger-manual-assign', { detail: { taskId, taskNumber } }));
        }
    };

    function assignmentPanel() {
        return {
            loadingTable: false,
            stats: @json($stats),
            chartData: @json($chartData),
            statusChart: null,

            selectedTask: null,
            selectedTaskNumber: '',
            suggestions: [],
            loading: false,
            assigningAgentId: null,
manualAgentError: '',
manualAgentDropdownOpen: false,
            showManual: false,
            manualTaskId: null,
            manualTaskNumber: '',
            manualAssigning: false,
          allAgents: @json($manualAgents),
            agentSearch: '',
            selectedAgent: null,
            showAgentDropdown: false,

            init() {
                this.animateStats();
                this.initCharts();
                this.bindPagination();
                this.startCountdowns();
document.addEventListener('smartselect:change', (event) => {
    const selectName = event.target?.dataset?.ssName;

    if (selectName !== 'manual_agent_id') return;

    const agentId = String(event.detail?.id ?? '');

    this.selectedAgent = this.allAgents.find(
        agent => String(agent.id) === agentId
    ) || null;

    this.manualAgentError = '';
});
                // الاستماع لأحداث الجدول (AJAX)
                window.addEventListener('trigger-suggest', (e) => this.suggestFor(e.detail.taskId, e.detail.taskNumber));
                window.addEventListener('trigger-manual-assign', (e) => this.openManualAssign(e.detail.taskId, e.detail.taskNumber));
                window.addEventListener('refresh-assignments-data', () => this.fetchData(1));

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
                const el = document.getElementById('assignmentStatusChart');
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

                fetch(`{{ route('admin.delivery.assignments.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    document.getElementById('tasks-container').innerHTML = data.html;
                    document.getElementById('tasks-count').innerText = data.stats.total;
                    
                    this.stats = data.stats;
                    document.getElementById('stat-total').dataset.value = data.stats.total;
                    document.getElementById('stat-pending').dataset.value = data.stats.pending;
                    document.getElementById('stat-offered').dataset.value = data.stats.offered;
                    document.getElementById('stat-rejected').dataset.value = data.stats.rejected;
                    this.animateStats();

                    this.chartData = data.chartData;
                    this.renderCharts();
                    this.bindPagination();
                    this.startCountdowns();
                })
                .catch(err => console.error(err))
                .finally(() => { this.loadingTable = false; });
            },

            bindPagination() {
                document.querySelectorAll('#tasks-container .pagination-container a, #tasks-container a[href*="page="]').forEach(link => {
                    link.addEventListener('click', (e) => {
                        e.preventDefault();
                        const page = new URL(link.href).searchParams.get('page');
                        this.fetchData(page);
                    });
                });
            },

            // ... (باقي دوال suggestFor, assign, manualAssignSubmit, closePanel, startCountdowns كما هي بدون تغيير)
            async suggestFor(taskId, taskNumber) {
                this.selectedTask = taskId;
                this.selectedTaskNumber = taskNumber;
                this.loading = true;
                this.suggestions = [];
                try {
                    const r = await fetch(`/admin/delivery/assignments/${taskId}/suggest`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    const data = await r.json();
                    this.suggestions = data.suggestions || [];
                } catch (e) {
                    this.notify('error', 'فشل تحميل الاقتراحات');
                } finally {
                    this.loading = false;
                }
            },
async assign(taskId, agentId) {
    // منع إرسال طلب آخر أثناء تنفيذ الإسناد
    if (this.assigningAgentId !== null) return;

    if (!confirm('هل تريد إسناد هذه المهمة للمندوب المحدد؟')) {
        return;
    }

    this.assigningAgentId = agentId;

    try {
        const response = await fetch(
            `/admin/delivery/assignments/${taskId}/assign`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    agent_id: agentId
                })
            }
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'حدث خطأ أثناء الإسناد.');
        }

        this.notify('success', data.message || 'تم إسناد المهمة بنجاح.');

        this.closePanel();
        this.fetchData(1);

    } catch (error) {
        this.notify('error', error.message || 'تعذر إسناد المهمة.');

    } finally {
        this.assigningAgentId = null;
    }
},
openManualAssign(taskId, taskNumber) {
    this.manualTaskId = taskId;
    this.manualTaskNumber = taskNumber;
    this.selectedAgent = null;
    this.manualAgentError = '';
    this.manualAgentDropdownOpen = false;
    this.manualAssigning = false;
    this.showManual = true;

    document.body.style.overflow = 'hidden';

    // إعادة ضبط قيمة SmartSelect
    this.$nextTick(() => {
        const input = document.querySelector(
            '[name="manual_agent_id"]'
        );

        if (input) {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
},

closeManual() {
    if (this.manualAssigning) return;

    this.showManual = false;
    this.manualTaskId = null;
    this.manualTaskNumber = '';
    this.selectedAgent = null;
    this.manualAgentError = '';
    this.manualAgentDropdownOpen = false;

    document.body.style.overflow = '';
},

async manualAssignSubmit() {
    if (this.manualAssigning) return;

    if (!this.selectedAgent || !this.manualTaskId) {
        this.manualAgentError = 'الرجاء اختيار مندوب صحيح.';
        return;
    }

    this.manualAssigning = true;
    this.manualAgentError = '';

    try {
        const response = await fetch(
            `/admin/delivery/assignments/${this.manualTaskId}/assign`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    agent_id: this.selectedAgent.id
                })
            }
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'تعذر إسناد المهمة.');
        }

        this.notify('success', data.message || 'تم إسناد المهمة بنجاح.');

        // الإغلاق بعد نجاح العملية فقط
        this.showManual = false;
        this.manualTaskId = null;
        this.manualTaskNumber = '';
        this.selectedAgent = null;
        this.manualAgentError = '';

        document.body.style.overflow = '';

        this.fetchData(1);

    } catch (error) {
        this.notify('error', error.message || 'حدث خطأ أثناء الإسناد.');

    } finally {
        this.manualAssigning = false;
    }
},

            closePanel() { this.selectedTask = null; this.selectedTaskNumber = ''; this.suggestions = []; },
            
            startCountdowns() {
                document.querySelectorAll('[data-expires]').forEach(el => {
                    const expiresAt = parseInt(el.dataset.expires) * 1000;
                    const diff = expiresAt - Date.now();
                    if (diff <= 0) { el.innerHTML = '<i class="fas fa-hourglass-end"></i> انتهت'; return; }
                    const minutes = Math.floor(diff / 60000);
                    const seconds = Math.floor((diff % 60000) / 1000);
                    const span = el.querySelector('.countdown');
                    if (span) span.textContent = `${minutes}:${String(seconds).padStart(2, '0')}`;
                });
                setTimeout(() => this.startCountdowns(), 10000); // update every 10s
            },
            
            notify(type, message) { window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } })); }
        }
    }
</script>
@endpush