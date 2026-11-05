@extends('layouts.agent')
@section('title', 'المهام المتاحة')
@section('page-title', 'المهام المتاحة')

@section('content')
<div x-data="availablePage()" x-init="init()" class="space-y-4 sm:space-y-6">

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Header Banner --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if($canSelfAssign)
    {{-- Ready to Self-Assign --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 shadow-xl shadow-emerald-950/10 p-5 sm:p-6">
        <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-teal-500/15 rounded-full blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

        <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-md opacity-60"></div>
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-hand-pointer text-white text-xl sm:text-2xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="w-2.5 h-2.5 bg-emerald-400 rounded-full animate-pulse ring-4 ring-emerald-400/30"></span>
                        <span class="text-[11px] text-emerald-200 font-bold">جاهز للإسناد الذاتي</span>
                    </div>
                    <p class="text-2xl sm:text-3xl font-black text-white tabular-nums">{{ $tasks->count() }} <span class="text-base sm:text-lg font-bold">مهمة متاحة</span></p>
                    <p class="text-[11px] sm:text-xs text-emerald-200 mt-1 flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>اختر المهمة التي تريد إسنادها لنفسك</span>
                    </p>
                </div>
            </div>

            {{-- Bonus Info --}}
            @php $bonus = (float) config('delivery.self_assign_bonus_per_task', 5); @endphp
            @if($bonus > 0)
            <div class="shrink-0 bg-white/10 backdrop-blur-sm ring-1 ring-emerald-400/30 rounded-2xl p-4 text-center min-w-[120px]">
                <p class="text-[10px] text-emerald-200 font-bold">مكافأة الإسناد الذاتي</p>
                <p class="text-3xl font-black text-emerald-300 tabular-nums mt-0.5">+{{ number_format($bonus, 0) }}</p>
                <p class="text-[10px] text-emerald-200 mt-0.5">ريال / مهمة</p>
            </div>
            @endif
        </div>
    </div>
@else
    {{-- Not Ready --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 shadow-xl shadow-slate-950/10 p-5 sm:p-6">
        <div class="absolute -top-24 -end-24 w-72 h-72 bg-amber-500/10 rounded-full blur-3xl"></div>

        <div class="relative flex items-center gap-3 sm:gap-4">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 blur-md opacity-60"></div>
                <div class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-white text-xl sm:text-2xl"></i>
                </div>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-lg sm:text-xl font-black text-white mb-1">غير جاهز للإسناد الذاتي</p>
                <p class="text-[11px] sm:text-xs text-slate-300">
                    <i class="fas fa-info-circle text-[9px]"></i>
                    أكمل الشروط أدناه لتفعيل استقبال المهام
                </p>
            </div>
        </div>
    </div>
@endif

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Readiness Checker --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

    {{-- Header --}}
    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2 flex-wrap">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-clipboard-check text-white text-[10px]"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm sm:text-base">شروط الجاهزية</h3>
        </div>

        @if($canSelfAssign)
        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200/50 text-[11px] font-bold rounded-full">
            <i class="fas fa-check-circle text-[10px]"></i>
            <span>جاهز</span>
        </span>
        @else
        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-100 text-rose-700 ring-1 ring-rose-200/50 text-[11px] font-bold rounded-full">
            <i class="fas fa-times-circle text-[10px]"></i>
            <span>غير جاهز</span>
        </span>
        @endif
    </div>

    {{-- Conditions Grid --}}
    <div class="p-4 sm:p-5">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3">

            {{-- 1. Online --}}
            <div @class([
                'p-3 rounded-xl border-2 transition-all',
                'border-emerald-200 bg-emerald-50' => $agentOnline,
                'border-rose-200 bg-rose-50' => !$agentOnline,
            ])>
                <div class="flex items-center justify-between mb-2">
                    <div @class([
                        'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                        'bg-emerald-100' => $agentOnline,
                        'bg-rose-100' => !$agentOnline,
                    ])>
                        <i @class([
                            'fas fa-wifi text-xs',
                            'text-emerald-600' => $agentOnline,
                            'text-rose-600' => !$agentOnline,
                        ])></i>
                    </div>
                    <i @class([
                        'fas text-[10px]',
                        'fa-check-circle text-emerald-500' => $agentOnline,
                        'fa-times-circle text-rose-500' => !$agentOnline,
                    ])></i>
                </div>
                <p class="text-[11px] font-bold text-slate-800">متصل</p>
                <p class="text-[10px] text-slate-500">{{ $agentOnline ? 'Online' : 'Offline' }}</p>
            </div>

            {{-- 2. In Shift --}}
            <div @class([
                'p-3 rounded-xl border-2 transition-all',
                'border-emerald-200 bg-emerald-50' => $agentInShift,
                'border-rose-200 bg-rose-50' => !$agentInShift,
            ])>
                <div class="flex items-center justify-between mb-2">
                    <div @class([
                        'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                        'bg-emerald-100' => $agentInShift,
                        'bg-rose-100' => !$agentInShift,
                    ])>
                        <i @class([
                            'fas fa-clock text-xs',
                            'text-emerald-600' => $agentInShift,
                            'text-rose-600' => !$agentInShift,
                        ])></i>
                    </div>
                    <i @class([
                        'fas text-[10px]',
                        'fa-check-circle text-emerald-500' => $agentInShift,
                        'fa-times-circle text-rose-500' => !$agentInShift,
                    ])></i>
                </div>
                <p class="text-[11px] font-bold text-slate-800">في وردية</p>
                <p class="text-[10px] text-slate-500">{{ $agentInShift ? 'نشطة' : 'غير نشطة' }}</p>
            </div>

            {{-- 3. Available --}}
            <div @class([
                'p-3 rounded-xl border-2 transition-all',
                'border-emerald-200 bg-emerald-50' => $agentAvailable,
                'border-amber-200 bg-amber-50' => !$agentAvailable,
            ])>
                <div class="flex items-center justify-between mb-2">
                    <div @class([
                        'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                        'bg-emerald-100' => $agentAvailable,
                        'bg-amber-100' => !$agentAvailable,
                    ])>
                        <i @class([
                            'fas fa-user-check text-xs',
                            'text-emerald-600' => $agentAvailable,
                            'text-amber-600' => !$agentAvailable,
                        ])></i>
                    </div>
                    <i @class([
                        'fas text-[10px]',
                        'fa-check-circle text-emerald-500' => $agentAvailable,
                        'fa-exclamation-circle text-amber-500' => !$agentAvailable,
                    ])></i>
                </div>
                <p class="text-[11px] font-bold text-slate-800">متفرّغ</p>
                <p class="text-[10px] text-slate-500 truncate">{{ $agent->workload->label() ?? 'Unknown' }}</p>
            </div>

            {{-- 4. Concurrent Load --}}
            @php $loadPercent = $maxConcurrentTasks > 0 ? min(100, ($agent->current_load / $maxConcurrentTasks) * 100) : 0; @endphp
            <div @class([
                'p-3 rounded-xl border-2 transition-all',
                'border-emerald-200 bg-emerald-50' => !$agentAtMaxCapacity,
                'border-rose-200 bg-rose-50' => $agentAtMaxCapacity,
            ])>
                <div class="flex items-center justify-between mb-2">
                    <div @class([
                        'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                        'bg-emerald-100' => !$agentAtMaxCapacity,
                        'bg-rose-100' => $agentAtMaxCapacity,
                    ])>
                        <i @class([
                            'fas fa-motorcycle text-xs',
                            'text-emerald-600' => !$agentAtMaxCapacity,
                            'text-rose-600' => $agentAtMaxCapacity,
                        ])></i>
                    </div>
                    <i @class([
                        'fas text-[10px]',
                        'fa-check-circle text-emerald-500' => !$agentAtMaxCapacity,
                        'fa-times-circle text-rose-500' => $agentAtMaxCapacity,
                    ])></i>
                </div>
                <p class="text-[11px] font-bold text-slate-800">الحمل الحالي</p>
                <p class="text-[10px] text-slate-500 tabular-nums">{{ $agent->current_load }} / {{ $maxConcurrentTasks }}</p>
                <div class="w-full bg-slate-200 rounded-full h-1 mt-1.5 overflow-hidden">
                    <div @class([
                        'h-1 rounded-full transition-all duration-500',
                        'bg-rose-500' => $loadPercent >= 100,
                        'bg-amber-500' => $loadPercent >= 60 && $loadPercent < 100,
                        'bg-emerald-500' => $loadPercent < 60,
                    ]) style="width: {{ $loadPercent }}%"></div>
                </div>
            </div>

            {{-- 5. Daily Limit --}}
            @php $dailyPercent = $maxDailySelfAssign > 0 ? min(100, ($todaySelfAssigns / $maxDailySelfAssign) * 100) : 0; @endphp
            <div @class([
                'p-3 rounded-xl border-2 transition-all',
                'border-emerald-200 bg-emerald-50' => !$agentAtDailyLimit,
                'border-rose-200 bg-rose-50' => $agentAtDailyLimit,
            ])>
                <div class="flex items-center justify-between mb-2">
                    <div @class([
                        'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                        'bg-emerald-100' => !$agentAtDailyLimit,
                        'bg-rose-100' => $agentAtDailyLimit,
                    ])>
                        <i @class([
                            'fas fa-calendar-day text-xs',
                            'text-emerald-600' => !$agentAtDailyLimit,
                            'text-rose-600' => $agentAtDailyLimit,
                        ])></i>
                    </div>
                    <i @class([
                        'fas text-[10px]',
                        'fa-check-circle text-emerald-500' => !$agentAtDailyLimit,
                        'fa-times-circle text-rose-500' => $agentAtDailyLimit,
                    ])></i>
                </div>
                <p class="text-[11px] font-bold text-slate-800">الحد اليومي</p>
                <p class="text-[10px] text-slate-500 tabular-nums">{{ $todaySelfAssigns }} / {{ $maxDailySelfAssign }}</p>
                <div class="w-full bg-slate-200 rounded-full h-1 mt-1.5 overflow-hidden">
                    <div @class([
                        'h-1 rounded-full transition-all duration-500',
                        'bg-rose-500' => $dailyPercent >= 100,
                        'bg-amber-500' => $dailyPercent >= 80 && $dailyPercent < 100,
                        'bg-emerald-500' => $dailyPercent < 80,
                    ]) style="width: {{ $dailyPercent }}%"></div>
                </div>
            </div>
        </div>

        {{-- Fix Actions --}}
        @if(!$canSelfAssign)
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap gap-2">
            @if(!$agentOnline)
            <a href="{{ route('agent.dashboard') }}"
               class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-sky-600 hover:bg-sky-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-md shadow-sky-500/30 transition-all">
                <i class="fas fa-wifi text-[10px]"></i>
                <span>تفعيل الاتصال</span>
            </a>
            @endif

            @if(!$agentInShift)
            <a href="{{ route('agent.shifts.index') }}"
               class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-md shadow-indigo-500/30 transition-all">
                <i class="fas fa-play text-[10px]"></i>
                <span>بدء الوردية</span>
            </a>
            @endif

            @if(!$agentAvailable)
            <a href="{{ route('agent.shifts.index') }}"
               class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-amber-600 hover:bg-amber-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-md shadow-amber-500/30 transition-all">
                <i class="fas fa-coffee text-[10px]"></i>
                <span>إنهاء الاستراحة</span>
            </a>
            @endif

            @if($agentAtMaxCapacity)
            <a href="{{ route('agent.tasks.index', ['status' => 'accepted']) }}"
               class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-md shadow-rose-500/30 transition-all">
                <i class="fas fa-tasks text-[10px]"></i>
                <span>إكمال مهامك الحالية ({{ $agent->current_load }})</span>
            </a>
            @endif

            @if($agentAtDailyLimit)
            <div class="inline-flex items-center gap-1.5 min-h-[40px] px-4 py-2 bg-slate-100 text-slate-700 text-xs font-bold rounded-xl">
                <i class="fas fa-info-circle text-[10px]"></i>
                <span>وصلت الحد اليومي ({{ $maxDailySelfAssign }})</span>
            </div>
            @endif
        </div>
        @endif
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Tasks List --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if($canSelfAssign)
    @if($tasks->isEmpty())
    {{-- Empty State --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
        <div class="w-20 h-20 sm:w-24 sm:h-24 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-4">
            <i class="fas fa-search text-slate-400 text-3xl sm:text-4xl"></i>
        </div>
        <p class="text-slate-700 text-base sm:text-lg font-bold mb-1">لا توجد مهام متاحة</p>
        <p class="text-sm text-slate-500">جميع المهام في نطاقك مُسندة حالياً</p>

        <div class="mt-4 max-w-md mx-auto bg-sky-50 border border-sky-200/60 rounded-xl p-3 text-[11px] text-sky-800 flex items-start gap-2 text-start">
            <i class="fas fa-info-circle text-sky-500 mt-0.5 shrink-0"></i>
            <span>سيصلك إشعار فور إضافة مهام جديدة في منطقتك</span>
        </div>

        <button @click="refreshPage()"
                class="mt-4 inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
            <i class="fas fa-sync-alt text-xs"></i>
            <span>تحديث القائمة</span>
        </button>
    </div>
    @else

    {{-- Sort Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-3 sm:p-4 flex items-center justify-between flex-wrap gap-3">
        <p class="text-[11px] sm:text-sm text-slate-600 font-bold flex items-center gap-1.5">
            <i class="fas fa-list text-indigo-500"></i>
            <span><strong class="text-slate-900">{{ $tasks->count() }}</strong> مهمة متاحة</span>
        </p>

        <div class="flex items-center gap-2">
            <span class="text-[11px] text-slate-500 font-bold hidden sm:inline">ترتيب:</span>

            <select x-model="sortBy" @change="sortTasks()"
                    class="min-h-[36px] px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold focus:border-indigo-400 outline-none transition-all">
                <option value="priority">الأولوية</option>
                <option value="commission">العمولة</option>
                <option value="distance">الأقرب</option>
                <option value="newest">الأحدث</option>
            </select>

            <button @click="refreshPage()"
                    class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 active:scale-95 flex items-center justify-center text-slate-600 transition-all"
                    title="تحديث">
                <i class="fas fa-sync-alt text-xs"></i>
            </button>
        </div>
    </div>

    {{-- Tasks Grid --}}
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        @foreach($tasks as $task)
            @php
                $offeredToMe = $task->current_offered_agent_id === auth()->user()->deliveryAgent->id
                    && $task->current_offer_expires_at
                    && $task->current_offer_expires_at->isFuture();

                $priorityConfig = match($task->priority->value) {
                    'urgent' => ['bg-rose-500 text-white', 'fa-fire', 'عاجل'],
                    'high'   => ['bg-amber-500 text-white', 'fa-arrow-up', 'عالي'],
                    'normal' => null,
                    'low'    => ['bg-slate-200 text-slate-700', null, 'منخفض'],
                };

                $bonus = (float) config('delivery.self_assign_bonus_per_task', 5);
                $totalCommission = $task->base_commission + $bonus;
            @endphp

            <div @class([
                'bg-white rounded-2xl border-2 transition-all overflow-hidden',
                'border-amber-300 shadow-lg ring-2 ring-amber-200/50' => $offeredToMe,
                'border-slate-200/70 hover:border-emerald-300 hover:shadow-md hover:-translate-y-0.5' => !$offeredToMe,
            ])
                 data-priority="{{ $task->priority->weight() }}"
                 data-commission="{{ $totalCommission }}"
                 data-created="{{ $task->created_at->timestamp }}">

                {{-- Offer Banner --}}
                @if($offeredToMe)
                <div class="bg-gradient-to-l from-amber-500 to-orange-600 text-white text-[11px] font-bold px-3 py-2 flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-clock animate-pulse text-[10px]"></i>
                        <span>معروضة عليك — تنتهي قريباً</span>
                    </span>
                    <span class="font-mono text-[10px] bg-white/20 px-1.5 py-0.5 rounded"
                          data-expires="{{ $task->current_offer_expires_at->timestamp }}">
                        <span class="countdown">...</span>
                    </span>
                </div>
                @endif

                <div class="p-4">

                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 mb-1.5 flex-wrap">
                                <span class="font-mono text-[11px] font-bold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">{{ $task->task_number }}</span>

                                @if($priorityConfig)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $priorityConfig[0] }}">
                                    @if($priorityConfig[1])
                                    <i class="fas {{ $priorityConfig[1] }} text-[8px]"></i>
                                    @endif
                                    <span>{{ $priorityConfig[2] }}</span>
                                </span>
                                @endif
                            </div>

                            <p class="font-bold text-slate-900 text-sm truncate">{{ $task->customer->user->full_name ?? '—' }}</p>

                            <p class="text-[11px] text-slate-500 truncate mt-0.5 flex items-center gap-1">
                                <i class="fas fa-map-marker-alt text-[9px] text-rose-400"></i>
                                <span>{{ data_get($task->delivery_address_snapshot, 'city', '—') }}
                                @if(data_get($task->delivery_address_snapshot, 'district'))
                                    ، {{ data_get($task->delivery_address_snapshot, 'district') }}
                                @endif</span>
                            </p>
                        </div>
                    </div>

                    {{-- Meta Stats --}}
                    <div class="grid grid-cols-3 gap-2 text-center text-xs mb-3">
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-2">
                            <p class="font-bold text-slate-800 tabular-nums">{{ $task->pieces_count }}</p>
                            <p class="text-[9px] text-slate-500 font-bold">قطعة</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/60 rounded-lg py-2">
                            <p class="font-bold text-slate-800 tabular-nums">{{ $task->total_weight_kg ? number_format($task->total_weight_kg, 1) : '—' }}</p>
                            <p class="text-[9px] text-slate-500 font-bold">كجم</p>
                        </div>
                        <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg py-2">
                            <p class="font-bold text-emerald-700 tabular-nums">{{ number_format($totalCommission, 0) }}</p>
                            <p class="text-[9px] text-slate-500 font-bold">ر.س</p>
                        </div>
                    </div>

                    {{-- Bonus --}}
                    @if($bonus > 0)
                    <div class="bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 rounded-xl p-2 mb-3 text-[11px] flex items-center justify-between">
                        <span class="text-emerald-800 font-bold inline-flex items-center gap-1.5">
                            <i class="fas fa-coins text-emerald-600 text-[10px]"></i>
                            <span>عمولة + مكافأة</span>
                        </span>
                        <span class="font-bold text-emerald-700 tabular-nums">+{{ number_format($bonus, 0) }} ر.س</span>
                    </div>
                    @endif

                    {{-- Footer Info --}}
                    <div class="flex items-center justify-between text-[10px] text-slate-500 pt-3 border-t border-slate-100 mb-3 font-bold">
                        <span class="inline-flex items-center gap-1">
                            <i class="far fa-clock text-[9px]"></i>
                            <span>{{ $task->created_at->diffForHumans() }}</span>
                        </span>
                        @if($task->due_at)
                        <span @class([
                            'inline-flex items-center gap-1',
                            'text-rose-600' => $task->due_at->isPast(),
                        ])>
                            <i class="fas fa-hourglass-half text-[9px]"></i>
                            <span>{{ $task->due_at->diffForHumans() }}</span>
                        </span>
                        @endif
                    </div>

                    {{-- Action --}}
                    <button @click="selfAssign({{ $task->id }}, '{{ $task->task_number }}')"
                            :disabled="loading"
                            @class([
                                'w-full min-h-[44px] px-4 py-3 font-bold text-sm rounded-xl transition-all inline-flex items-center justify-center gap-2 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed',
                                'bg-gradient-to-l from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-lg shadow-amber-500/30 animate-pulse' => $offeredToMe,
                                'bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg shadow-emerald-500/30' => !$offeredToMe,
                            ])>
                        <i class="fas text-xs" :class="loading ? 'fa-spinner fa-spin' : 'fa-hand-pointer'"></i>
                        <span x-text="loading ? 'جاري الإسناد...' : 'أسند لنفسي'"></span>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    @endif
@else
    {{-- Not Available --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
        <div class="w-20 h-20 sm:w-24 sm:h-24 bg-amber-50 rounded-2xl mx-auto flex items-center justify-center mb-4">
            <i class="fas fa-user-lock text-amber-500 text-3xl sm:text-4xl"></i>
        </div>
        <p class="text-slate-700 text-base sm:text-lg font-bold mb-1">غير مصرح بالإسناد الذاتي</p>
        <p class="text-sm text-slate-500 mb-4">أكمل الشروط أعلاه لتتمكن من إسناد المهام لنفسك</p>
    </div>
@endif

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Confirmation Modal --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div x-show="showConfirm"
     x-cloak
     x-transition.opacity
     @keydown.escape.window="closeConfirm()"
     class="fixed inset-0 z-50 flex items-center justify-center p-4">

    {{-- Backdrop --}}
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click.self="closeConfirm()"></div>

    {{-- Content --}}
    <div @click.stop x-transition.scale
         class="relative bg-white rounded-2xl md:rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200/50">

        {{-- Header --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 p-5">
            <div class="absolute -top-16 -end-16 w-40 h-40 bg-emerald-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-11 h-11 bg-white/15 backdrop-blur-sm ring-1 ring-white/20 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-hand-pointer text-white"></i>
                </div>
                <div>
                    <h3 class="font-bold text-white text-base">تأكيد الإسناد الذاتي</h3>
                    <p class="text-[11px] text-emerald-200 mt-0.5">سيتم إسناد المهمة لك فوراً</p>
                </div>
            </div>
        </div>

        {{-- Body --}}
        <div class="p-5 space-y-4">

            {{-- Task Info --}}
            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] text-slate-500 font-bold">رقم المهمة</span>
                    <span class="font-mono font-bold text-sm text-indigo-700" x-text="confirmTaskNumber"></span>
                </div>

                @php $bonus = (float) config('delivery.self_assign_bonus_per_task', 5); @endphp
                @if($bonus > 0)
                <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                    <span class="text-[11px] text-slate-500 font-bold">مكافأة الإسناد الذاتي</span>
                    <span class="font-bold text-emerald-600 tabular-nums">+{{ number_format($bonus, 0) }} ر.س</span>
                </div>
                @endif
            </div>

            {{-- Info --}}
            <div class="bg-sky-50 border border-sky-200/60 rounded-xl p-3 text-[11px] text-sky-800 flex items-start gap-2">
                <i class="fas fa-info-circle text-sky-500 text-[10px] mt-0.5 shrink-0"></i>
                <span>سيتم إضافة المهمة إلى مهامك الحالية، وستحصل على مكافأة الإسناد الذاتي.</span>
            </div>

            {{-- Actions --}}
            <div class="flex gap-2 pt-2 border-t border-slate-100">
                <button @click="confirmAssign()"
                        :disabled="loading"
                        class="flex-1 min-h-[48px] px-4 py-3 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:from-slate-300 disabled:to-slate-400 disabled:cursor-not-allowed text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2">
                    <i class="fas text-xs" :class="loading ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                    <span x-text="loading ? 'جاري...' : 'تأكيد الإسناد'"></span>
                </button>
                <button type="button"
                        @click="closeConfirm()"
                        :disabled="loading"
                        class="min-h-[48px] px-4 py-3 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-sm rounded-xl active:scale-95 transition-all disabled:opacity-50">
                    إلغاء
                </button>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
function availablePage() {
    return {
        // ═══ State ═══
        loading: false,
        showConfirm: false,
        confirmTaskId: null,
        confirmTaskNumber: '',
        sortBy: 'priority',

        // ═══ Init ═══
        init() {
            this.startCountdowns();
            setInterval(() => this.startCountdowns(), 10000);
        },

        // ═══ Sort Tasks ═══
        sortTasks() {
            const container = document.querySelector('.grid.md\\:grid-cols-2');
            if (!container) return;

            const cards = Array.from(container.children);

            cards.sort((a, b) => {
                if (this.sortBy === 'priority') {
                    return parseInt(b.dataset.priority || 0) - parseInt(a.dataset.priority || 0);
                }
                if (this.sortBy === 'commission') {
                    return parseFloat(b.dataset.commission || 0) - parseFloat(a.dataset.commission || 0);
                }
                if (this.sortBy === 'newest') {
                    return parseInt(b.dataset.created || 0) - parseInt(a.dataset.created || 0);
                }
                return 0;
            });

            cards.forEach(card => container.appendChild(card));
        },

        // ═══ Self Assign Flow ═══
        selfAssign(taskId, taskNumber) {
            this.confirmTaskId = taskId;
            this.confirmTaskNumber = taskNumber;
            this.showConfirm = true;
            document.body.style.overflow = 'hidden';
        },

        closeConfirm() {
            if (this.loading) return;
            this.showConfirm = false;
            this.confirmTaskId = null;
            document.body.style.overflow = '';
        },

        async confirmAssign() {
            if (!this.confirmTaskId) return;

            this.loading = true;
            Alpine.store('app')?.start?.();

            try {
                const r = await fetch(`/agent/tasks/${this.confirmTaskId}/self-assign`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await r.json().catch(() => ({}));

                if (r.ok) {
                    toastr.success('✅ تم إسناد المهمة لك بنجاح');

                    this.showConfirm = false;
                    document.body.style.overflow = '';

                    setTimeout(() => {
                        window.location.href = `/agent/tasks/${this.confirmTaskId}`;
                    }, 800);
                } else {
                    toastr.error(data.message || 'تعذر إسناد المهمة');
                    this.loading = false;
                }
            } catch (e) {
                console.error(e);
                toastr.error('حدث خطأ في الاتصال');
                this.loading = false;
            } finally {
                Alpine.store('app')?.stop?.();
            }
        },

        // ═══ Countdown Timer ═══
        startCountdowns() {
            document.querySelectorAll('[data-expires]').forEach(el => {
                const expiresAt = parseInt(el.dataset.expires) * 1000;
                const diff = expiresAt - Date.now();

                const countdown = el.querySelector('.countdown');
                if (!countdown) return;

                if (diff <= 0) {
                    countdown.textContent = 'انتهت';
                    el.classList.add('text-rose-200');
                    return;
                }

                const minutes = Math.floor(diff / 60000);
                const seconds = Math.floor((diff % 60000) / 1000);
                countdown.textContent = `${minutes}:${String(seconds).padStart(2, '0')}`;
            });
        },

        // ═══ Refresh ═══
        refreshPage() {
            window.location.reload();
        },
    };
}
</script>
@endpush