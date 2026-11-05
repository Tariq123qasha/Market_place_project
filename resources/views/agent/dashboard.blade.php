@extends('layouts.agent')
@section('title', 'لوحة التحكم')
@section('page-title', 'لوحة التحكم')

@section('content')
<div x-data="agentDashboard({
        initialAddressHasId: {{ $agent->address_id ? 'true' : 'false' }},
        initialCurrentLoad:  {{ $agent->current_load }},
        initialActiveTasks:  {{ $stats['active_tasks'] }},
        maxConcurrent:       {{ (int) config('delivery.max_concurrent_tasks', 5) }},
        stayAfterSelfAssign: true
    })" x-init="init()" class="space-y-4 sm:space-y-6">

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Hero Header --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6 md:p-8 text-white">
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>

    <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex-1 min-w-0">
            <h2 class="text-xl sm:text-2xl md:text-3xl font-black mb-1.5 flex items-center gap-2 flex-wrap">
                <span>مرحباً، {{ auth()->user()->first_name }}</span>
                <span class="text-2xl">👋</span>
            </h2>
            <p class="text-[11px] sm:text-xs md:text-sm text-indigo-200 flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full {{ $agent->in_shift ? 'bg-emerald-400 animate-pulse' : 'bg-slate-400' }}"></span>
                    <span>{{ $agent->in_shift ? 'أنت في وردية نشطة' : 'لم تبدأ ورديتك بعد' }}</span>
                </span>
                <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                <span>{{ now()->translatedFormat('l j F Y') }}</span>
            </p>

            @if($agent->current_load > 0)
            <div class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 bg-amber-500/20 backdrop-blur-sm ring-1 ring-amber-400/30 rounded-full text-[11px] font-bold text-amber-200">
                <i class="fas fa-motorcycle text-[10px]"></i>
                <span>لديك <strong class="text-white tabular-nums" x-text="currentLoad">{{ $agent->current_load }}</strong> مهمة نشطة</span>
            </div>
            @endif
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0">
            {{-- زر تحديد/تعديل العنوان --}}
            <button type="button" onclick="openAddressModal()"
                    class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5
                           bg-white/10 hover:bg-white/20 text-white
                           ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm
                           font-bold text-xs sm:text-sm rounded-xl
                           transition-all duration-300">
                <i class="fas fa-map-marker-alt text-xs group-hover:scale-110 transition-transform"></i>
                <span x-text="addressHasId ? 'تعديل عنواني' : 'تحديد عنواني'">
                    {{ $agent->address_id ? 'تعديل عنواني' : 'تحديد عنواني' }}
                </span>
            </button>

            @if(!$agent->in_shift)
            <a href="{{ route('agent.shifts.index') }}"
               class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                <i class="fas fa-play text-xs group-hover:scale-110 transition-transform"></i>
                <span>بدء الوردية</span>
            </a>
            @endif

            <a href="{{ route('agent.tasks.available') }}"
               class="group inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                <i class="fas fa-plus-circle text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                <span>مهام متاحة</span>
            </a>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Warning: No Address (inline) --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div x-show="!addressHasId" x-transition.opacity.duration.200ms x-cloak
     class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-amber-50 to-orange-50 border-2 border-amber-300 p-4 shadow-sm">
    <div class="absolute -top-8 -end-8 w-32 h-32 bg-amber-200/30 rounded-full blur-2xl"></div>
    <div class="relative flex flex-col sm:flex-row items-start sm:items-center gap-3">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
            <i class="fas fa-map-marker-alt text-white text-lg"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-bold text-amber-900 text-sm">⚠️ لم تحدد عنوانك بعد</p>
            <p class="text-[11px] text-amber-700 mt-0.5">
                بدون عنوان، لن تتمكن من إسناد المهام لنفسك — النظام يحتاج موقعك للتحقق من التغطية
            </p>
        </div>
        <button type="button" onclick="openAddressModal()"
                class="shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 py-2.5
                       bg-gradient-to-l from-amber-600 to-orange-600 hover:from-amber-700 hover:to-orange-700
                       text-white text-xs font-bold rounded-xl
                       shadow-lg shadow-amber-500/30 active:scale-95 transition-all">
            <i class="fas fa-plus-circle"></i>
            <span>حدد عنوانك الآن</span>
        </button>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Stats Grid --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">

    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md hover:-translate-y-0.5 transition-all duration-300">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-tasks text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">مهام اليوم</p>
        </div>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ $stats['today_tasks'] }}</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md hover:-translate-y-0.5 transition-all duration-300">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-check-double text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">تم التسليم</p>
        </div>
        <p class="text-2xl sm:text-3xl font-bold text-emerald-600 tabular-nums">{{ $stats['today_delivered'] }}</p>
    </div>

    <div class="bg-white rounded-2xl border-2 border-amber-300/70 shadow-sm shadow-amber-200/20 p-4 sm:p-5 hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 ring-1 ring-amber-100">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-motorcycle text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">مهام نشطة</p>
        </div>
        <p class="text-2xl sm:text-3xl font-bold text-amber-600 tabular-nums"
           data-stat="active_tasks"
           x-text="activeTasksCount">{{ $stats['active_tasks'] }}</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md hover:-translate-y-0.5 transition-all duration-300">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-star text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">التقييم</p>
        </div>
        <p class="text-2xl sm:text-3xl font-bold text-violet-600 tabular-nums">{{ number_format($stats['rating_avg'], 1) }}</p>
        <p class="text-[10px] text-slate-400 font-bold mt-0.5 tabular-nums">{{ $stats['total_deliveries'] }} توصيل</p>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Wallet + Load --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="grid lg:grid-cols-3 gap-3 sm:gap-4">

    <div class="lg:col-span-2 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-wallet text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">المحفظة</h3>
            </div>
            <a href="{{ route('agent.wallet.index') }}"
               class="group inline-flex items-center gap-1 text-[11px] text-indigo-600 hover:text-indigo-700 font-bold transition-colors">
                <span>التفاصيل</span>
                <i class="fas fa-arrow-left text-[9px] group-hover:-translate-x-1 transition-transform rtl:group-hover:translate-x-1"></i>
            </a>
        </div>

        <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-4 shadow-md shadow-emerald-500/20">
                <div class="absolute -top-8 -end-8 w-24 h-24 bg-white/10 rounded-full blur-xl"></div>
                <div class="relative">
                    <p class="text-[11px] text-emerald-100 font-bold mb-1 inline-flex items-center gap-1">
                        <i class="fas fa-coins text-[10px]"></i>
                        <span>رصيد متاح</span>
                    </p>
                    <p class="text-2xl font-bold text-white tabular-nums">{{ number_format($stats['wallet_balance'], 2) }}</p>
                    <p class="text-[10px] text-emerald-200 mt-1 font-bold">ر.س</p>
                </div>
            </div>

            <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white p-4 shadow-md shadow-amber-500/20">
                <div class="absolute -top-8 -end-8 w-24 h-24 bg-white/10 rounded-full blur-xl"></div>
                <div class="relative">
                    <p class="text-[11px] text-amber-100 font-bold mb-1 inline-flex items-center gap-1">
                        <i class="fas fa-hourglass-half text-[10px]"></i>
                        <span>أرباح معلقة</span>
                    </p>
                    <p class="text-2xl font-bold text-white tabular-nums">{{ number_format($stats['pending_balance'], 2) }}</p>
                    <p class="text-[10px] text-amber-100 mt-1 font-bold">
                        تُحرَّر بعد {{ config('delivery.holding_period_days', 7) }} أيام
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Current Load (Alpine-driven) --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-tachometer-alt text-white text-[10px]"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm sm:text-base">الحمل الحالي</h3>
        </div>

        <div class="p-4 sm:p-5">
            <div class="flex flex-col items-center">
                <div class="relative inline-flex items-center justify-center w-28 h-28 rounded-full bg-slate-50 mb-3 shadow-inner">
                    <div class="absolute inset-0 rounded-full transition-all duration-500"
                         :style="`background: conic-gradient(from 0deg, ${loadColor} ${loadPercent}%, #E2E8F0 0);`"></div>
                    <div class="absolute inset-1.5 bg-white rounded-full flex flex-col items-center justify-center shadow-sm">
                        <p class="text-2xl font-bold text-slate-900 tabular-nums leading-none"
                           data-stat="current_load" x-text="currentLoad">{{ $agent->current_load }}</p>
                        <p class="text-[10px] text-slate-500 font-bold mt-0.5 tabular-nums">/ <span x-text="maxConcurrent">{{ (int) config('delivery.max_concurrent_tasks', 5) }}</span></p>
                    </div>
                </div>

                {{-- Load Status Badges --}}
                <span x-show="loadPercent >= 100" x-cloak class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-100 text-rose-700 rounded-full text-[11px] font-bold ring-1 ring-rose-200/50">
                    <i class="fas fa-exclamation-triangle text-[9px]"></i>
                    <span>وصلت الحد الأقصى</span>
                </span>
                <span x-show="loadPercent >= 80 && loadPercent < 100" x-cloak class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-100 text-amber-700 rounded-full text-[11px] font-bold ring-1 ring-amber-200/50">
                    <i class="fas fa-exclamation-triangle text-[9px]"></i>
                    <span>اقتربت من الحد</span>
                </span>
                <span x-show="loadPercent >= 50 && loadPercent < 80" x-cloak class="inline-flex items-center gap-1.5 px-3 py-1 bg-sky-100 text-sky-700 rounded-full text-[11px] font-bold ring-1 ring-sky-200/50">
                    <i class="fas fa-info-circle text-[9px]"></i>
                    <span>حمل متوسط</span>
                </span>
                <span x-show="loadPercent < 50" x-cloak class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[11px] font-bold ring-1 ring-emerald-200/50">
                    <i class="fas fa-check-circle text-[9px]"></i>
                    <span>متاح لمهام جديدة</span>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Recommended Tasks (Section Refreshable) --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div data-recommended-section>
    @include('agent.partials.recommended-tasks', [
        'recommendedTasks' => $recommendedTasks,
        'agent'            => $agent,
    ])
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Active Tasks (Section Refreshable) --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div data-active-tasks-section>
    <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
        <h3 class="font-bold text-slate-900 flex items-center gap-2 text-sm sm:text-base">
            <i class="fas fa-motorcycle text-indigo-500"></i>
            <span>المهام النشطة</span>
            @if($activeTasks->count() > 0)
            <span class="inline-flex items-center justify-center px-2 py-0.5 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full tabular-nums">
                {{ $activeTasks->count() }}
            </span>
            @endif
        </h3>

        <a href="{{ route('agent.tasks.index') }}"
           class="group inline-flex items-center gap-1 text-[11px] text-indigo-600 hover:text-indigo-700 font-bold transition-colors">
            <span>عرض الكل</span>
            <i class="fas fa-arrow-left text-[9px] group-hover:-translate-x-1 transition-transform rtl:group-hover:translate-x-1"></i>
        </a>
    </div>

    @if($activeTasks->isEmpty())
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-12 text-center">
        <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
            <i class="fas fa-inbox text-slate-400 text-2xl"></i>
        </div>
        <p class="text-slate-700 font-bold text-sm">لا توجد مهام نشطة حالياً</p>
        <p class="text-slate-500 text-[11px] mt-1">ستظهر هنا المهام التي تُسند إليك</p>
    </div>
    @else
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        @foreach($activeTasks as $task)
        @php
            $statusColors = match($task->status->value) {
                'accepted', 'heading_to_warehouse' => 'border-sky-200/70',
                'at_warehouse', 'picked_up' => 'border-indigo-200/70',
                'heading_to_customer', 'arrived_at_customer' => 'border-violet-200/70',
                default => 'border-slate-200/70',
            };
        @endphp

        <a href="{{ route('agent.tasks.show', $task) }}"
           @class([
               'group block bg-white rounded-2xl border-2 p-4 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300',
               $statusColors,
           ])>

            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5 mb-1.5 flex-wrap">
                        <span class="font-mono text-[10px] text-slate-600 font-bold bg-slate-100 px-1.5 py-0.5 rounded">{{ $task->task_number }}</span>
                        @if($task->priority->value === 'urgent')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-rose-500 text-white rounded-full text-[9px] font-bold">
                            <i class="fas fa-fire text-[7px]"></i>
                            <span>عاجل</span>
                        </span>
                        @endif
                    </div>

                    <p class="font-bold text-slate-900 text-sm truncate">{{ $task->customer->user->full_name ?? '—' }}</p>
                    <p class="text-[10px] text-slate-500 truncate mt-0.5 flex items-center gap-1">
                        <i class="fas fa-map-marker-alt text-slate-400 text-[9px]"></i>
                        <span>{{ data_get($task->delivery_address_snapshot, 'city', '—') }}</span>
                    </p>
                </div>

                <i class="fas fa-chevron-left rtl:rotate-180 text-slate-300 group-hover:text-indigo-500 group-hover:-translate-x-1 transition-all text-sm shrink-0"></i>
            </div>

            <div>
                @include('agent.components.status-badge', ['status' => $task->status])
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-3 gap-2 text-center text-[10px]">
                <div>
                    <p class="font-bold text-slate-800 tabular-nums">{{ $task->pieces_count }}</p>
                    <p class="text-[9px] text-slate-500 font-bold">قطعة</p>
                </div>
                <div>
                    <p class="font-bold text-slate-800 tabular-nums">{{ $task->total_weight_kg ? number_format($task->total_weight_kg, 1) : '—' }}</p>
                    <p class="text-[9px] text-slate-500 font-bold">كجم</p>
                </div>
                <div>
                    <p class="font-bold text-emerald-600 tabular-nums">{{ number_format($task->total_commission, 0) }}</p>
                    <p class="text-[9px] text-slate-500 font-bold">ر.س</p>
                </div>
            </div>
        </a>
        @endforeach
    </div>
    @endif
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Today's Tasks --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if($todayTasks->isNotEmpty())
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-calendar-day text-white text-[10px]"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm sm:text-base">آخر مهام اليوم</h3>
            <span class="inline-flex items-center justify-center px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] font-bold rounded-full tabular-nums">
                {{ $todayTasks->count() }}
            </span>
        </div>
    </div>

    <div class="hidden sm:block overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المهمة</th>
                    <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                    <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                    <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الوقت</th>
                    <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">العمولة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($todayTasks as $task)
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-4 py-3">
                        <a href="{{ route('agent.tasks.show', $task) }}"
                           class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg hover:bg-indigo-100 transition-colors">
                            {{ $task->task_number }}
                        </a>
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-700 font-bold truncate max-w-[200px]">
                        {{ $task->customer->user->full_name ?? '—' }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        @include('agent.components.status-badge', ['status' => $task->status])
                    </td>
                    <td class="px-4 py-3 text-[10px] text-slate-500 font-bold">
                        {{ $task->created_at->diffForHumans() }}
                    </td>
                    <td class="px-4 py-3 text-end font-bold text-emerald-600 text-xs tabular-nums">
                        {{ number_format($task->total_commission, 0) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="sm:hidden divide-y divide-slate-100">
        @foreach($todayTasks as $task)
        <div class="p-4">
            <div class="flex items-start justify-between gap-2 mb-2">
                <a href="{{ route('agent.tasks.show', $task) }}"
                   class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded">
                    {{ $task->task_number }}
                </a>
                @include('agent.components.status-badge', ['status' => $task->status])
            </div>
            <p class="font-bold text-slate-900 text-sm truncate mb-1">{{ $task->customer->user->full_name ?? '—' }}</p>
            <div class="flex items-center justify-between text-[10px] text-slate-500 font-bold">
                <span class="inline-flex items-center gap-1">
                    <i class="far fa-clock text-[9px]"></i>
                    <span>{{ $task->created_at->diffForHumans() }}</span>
                </span>
                <span class="text-emerald-600 tabular-nums">
                    {{ number_format($task->total_commission, 0) }} ر.س
                </span>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- 📍 Address Modal --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div id="agent-address-modal" class="fixed inset-0 z-[9999] hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeAddressModal()"></div>

    <div class="relative h-full flex items-start sm:items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl my-4 sm:my-8 flex flex-col max-h-[calc(100vh-2rem)]">

            <div class="shrink-0 p-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-map-marked-alt text-white text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate"
                            x-text="addressHasId ? 'تعديل عنوانك' : 'تحديد عنوانك'">تحديد عنوانك</h2>
                        <p class="text-[10px] sm:text-xs text-slate-500">سيُستخدم للتحقق من تغطيتك للمهام</p>
                    </div>
                </div>
                <button type="button" onclick="closeAddressModal()"
                        class="w-9 h-9 rounded-lg hover:bg-slate-100 text-slate-500 flex items-center justify-center shrink-0 transition-all">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <form id="agent-address-form" action="{{ route('agent.address.save') }}" method="POST" class="flex-1 overflow-y-auto p-4 space-y-4">
                @csrf
                <input type="hidden" name="is_default_shipping" value="1">
                <input type="hidden" name="type"   value="home">
                <input type="hidden" name="label"  value="عنوان المندوب">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            الاسم <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="full_name" required
                               value="{{ auth()->user()->full_name ?? auth()->user()->name ?? '' }}"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            الهاتف <span class="text-red-500">*</span>
                        </label>
                        <input type="tel" name="phone" required
                               value="{{ auth()->user()->phone ?? '' }}" dir="ltr"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm font-mono border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                </div>

                <x-map-picker
                    :lat="$agent->address?->latitude ?? $agent->home_latitude"
                    :lng="$agent->address?->longitude ?? $agent->home_longitude"
                    name-lat="latitude"
                    name-lng="longitude"
                    name-country="country_code"
                    city-field="city"
                    district-field="district"
                    street-field="street"
                    :zoom="16"
                    height="320px"
                />

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            المدينة <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="city" required
                               value="{{ $agent->address?->city }}"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm border border-slate-200 rounded-xl bg-slate-50 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">الحي</label>
                        <input type="text" name="district" value="{{ $agent->address?->district }}"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm border border-slate-200 rounded-xl bg-slate-50 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">الشارع</label>
                        <input type="text" name="street" value="{{ $agent->address?->street }}"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm border border-slate-200 rounded-xl bg-slate-50 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                </div>

                <div class="bg-indigo-50 border border-indigo-200/60 rounded-xl p-3 text-[11px] text-indigo-800 flex items-start gap-2">
                    <i class="fas fa-info-circle text-indigo-600 mt-0.5 shrink-0"></i>
                    <span>
                        <strong>مهم:</strong> استخدم زر <strong>"موقعي الحالي"</strong> أسفل الخريطة لتحديد موقعك بدقة، ثم اكتب اسم المدينة والحي.
                    </span>
                </div>
            </form>

            <div class="shrink-0 p-4 border-t border-slate-100 flex flex-col-reverse sm:flex-row gap-2">
                <button type="button" onclick="closeAddressModal()"
                        class="flex-1 py-3 min-h-[48px] bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm rounded-xl active:scale-[0.98] transition-all">
                    إلغاء
                </button>
                <button type="button" onclick="saveAgentAddress()" id="save-address-btn"
                        class="flex-[2] py-3 min-h-[48px] bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-500/30 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-save"></i>
                    <span>حفظ العنوان</span>
                </button>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('scripts')
<script>
/* ═══════════════════════════════════════════════════════════════
   Toast سفلي
═══════════════════════════════════════════════════════════════ */
function showToast(message, type = 'info', duration = 1800) {
    const colors = {
        success: 'from-emerald-600 to-teal-600',
        error:   'from-red-600 to-rose-600',
        info:    'from-indigo-600 to-purple-600',
        warning: 'from-amber-500 to-orange-600',
    };
    const icons = {
        success: 'fa-check-circle',
        error:   'fa-times-circle',
        info:    'fa-info-circle',
        warning: 'fa-exclamation-triangle',
    };

    document.querySelectorAll('.bottom-toast').forEach(t => t.remove());

    const toast = document.createElement('div');
    toast.className = `bottom-toast fixed bottom-6 left-1/2 -translate-x-1/2 z-[10000]
                       px-5 py-3.5 rounded-2xl shadow-2xl text-white text-sm font-bold
                       bg-gradient-to-l ${colors[type] || colors.info}
                       flex items-center gap-2.5 max-w-md w-auto text-center`;
    toast.style.animation = 'toastIn 0.15s ease-out forwards';
    toast.innerHTML = `<i class="fas ${icons[type] || icons.info} text-base shrink-0"></i><span>${message}</span>`;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'toastOut 0.15s ease-in forwards';
        setTimeout(() => toast.remove(), 150);
    }, duration);
}

// CSS keyframes
const style = document.createElement('style');
style.textContent = `
    @keyframes toastIn { from { opacity:0; transform: translate(-50%, 15px); } to { opacity:1; transform: translate(-50%, 0); } }
    @keyframes toastOut { from { opacity:1; transform: translate(-50%, 0); } to { opacity:0; transform: translate(-50%, 15px); } }
`;
document.head.appendChild(style);

/* ═══════════════════════════════════════════════════════════════
   Alpine Component
═══════════════════════════════════════════════════════════════ */
function agentDashboard(config = {}) {
    return {
        // ═══ State ═══
        addressHasId:    config.initialAddressHasId  ?? false,
        currentLoad:     config.initialCurrentLoad   ?? 0,
        activeTasksCount: config.initialActiveTasks  ?? 0,
        maxConcurrent:   config.maxConcurrent        ?? 5,
        loadingAssign:   null,
        refreshing:      false,

        // ═══ Computed ═══
        get loadPercent() {
            if (this.maxConcurrent <= 0) return 0;
            return Math.min(100, Math.round((this.currentLoad / this.maxConcurrent) * 100));
        },
        get loadColor() {
            if (this.loadPercent >= 80) return '#EF4444';
            if (this.loadPercent >= 50) return '#F59E0B';
            return '#10B981';
        },

        // ═══ Init ═══
  init() {
    window.__agentDashboard = this;
    this.updateTimers();
    setInterval(() => this.updateTimers(), 60000);
    
    // ✅ NEW: ربط أزرار الإسناد بـ Event Delegation
    this.bindSelfAssignDelegation();
},

bindSelfAssignDelegation() {
    // نستخدم event delegation — يعمل حتى مع الأزرار المُضافَة لاحقاً
    if (this._delegationBound) return;
    this._delegationBound = true;

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-self-assign]');
        if (!btn || btn.disabled) return;
        e.preventDefault();

        const taskId = btn.dataset.taskId;
        const taskNumber = btn.dataset.taskNumber;

        this.selfAssign(Number(taskId), taskNumber);
    });
},

async selfAssign(taskId, taskNumber) {
    if (this.loadingAssign !== null) return;
    if (!confirm(`هل تريد إسناد المهمة ${taskNumber} لنفسك؟\n\nستحصل على مكافأة الإسناد الذاتي.`)) return;

    // ✅ Optimistic UI: عطّل كل الأزرار + أظهر spinner على الزر المضغوط
    this.loadingAssign = taskId;

    const allBtns = document.querySelectorAll('[data-self-assign]');
    const thisBtn = document.querySelector(`[data-self-assign][data-task-id="${taskId}"]`);

    allBtns.forEach(b => b.disabled = true);
    if (thisBtn) {
        thisBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i><span>جاري الإسناد...</span>';
    }

    try {
        const res = await fetch(`/agent/tasks/${taskId}/self-assign`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'تعذر إسناد المهمة');
        }

        // ✅ 1) احذف البطاقة بأنيميشن
        const card = document.querySelector(`[data-recommend-card="${taskId}"]`);
        if (card) {
            card.style.transition = 'all 0.35s ease';
            card.style.opacity = '0';
            card.style.transform = 'scale(0.85) translateY(-20px)';
            setTimeout(() => card.remove(), 350);
        }

        // ✅ 2) حدّث العدادات
        this.currentLoad += 1;
        this.activeTasksCount += 1;

        // ✅ 3) Toast
        showToast(`✅ تم إسناد المهمة ${taskNumber}`, 'success');

        // ✅ 4) تحديث قسم المهام النشطة
        await this.refreshSection('[data-active-tasks-section]');

        // ✅ 5) إذا اختفت كل المهام → أعِد تحميل قسم الموصى بها
        setTimeout(() => {
            const remaining = document.querySelectorAll('[data-recommend-card]').length;
            if (remaining === 0) {
                this.refreshSection('[data-recommended-section]');
            }
        }, 500);

    } catch (e) {
        showToast(e.message || 'حدث خطأ', 'error');
        // ✅ استعادة الأزرار
        allBtns.forEach(b => b.disabled = false);
        if (thisBtn) {
            thisBtn.innerHTML = '<i class="fas fa-hand-pointer text-[10px]"></i><span>أسند لنفسي</span>';
        }
    } finally {
        this.loadingAssign = null;
    }
},

        // ═══ Self-Assign (Inline AJAX — بدون reload ولا redirect) ═══
        async selfAssign(taskId, taskNumber) {
            if (this.loadingAssign !== null) return;
            if (!confirm(`هل تريد إسناد المهمة ${taskNumber} لنفسك؟\n\nستحصل على مكافأة الإسناد الذاتي.`)) return;

            this.loadingAssign = taskId;

            try {
                const res = await fetch(`/agent/tasks/${taskId}/self-assign`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'تعذر إسناد المهمة');
                }

                // ✅ 1) إزالة البطاقة من الموصى بها
                const card = document.querySelector(`[data-recommend-card="${taskId}"]`);
                if (card) {
                    card.style.transition = 'all 0.35s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.85)';
                    setTimeout(() => card.remove(), 350);
                }

                // ✅ 2) تحديث العدادات
                this.currentLoad += 1;
                this.activeTasksCount += 1;

                // ✅ 3) إشعار نجاح
                showToast(`✅ تم إسناد المهمة ${taskNumber}`, 'success');

                // ✅ 4) تحديث قسم المهام النشطة
                await this.refreshSection('[data-active-tasks-section]');

                // ✅ 5) تحقق من عدد المهام الموصى بها
                setTimeout(() => {
                    const remaining = document.querySelectorAll('[data-recommend-card]').length;
                    if (remaining === 0) {
                        this.refreshSection('[data-recommended-section]');
                    }
                }, 400);

            } catch (e) {
                showToast(e.message || 'حدث خطأ', 'error');
            } finally {
                this.loadingAssign = null;
            }
        },

        // ═══ Refresh Section via fetch-page-parse ═══
        async refreshSection(selector) {
            try {
                const res = await fetch(window.location.href, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                });
                const html = await res.text();
                const doc  = new DOMParser().parseFromString(html, 'text/html');
                const newSec   = doc.querySelector(selector);
                const currentSec = document.querySelector(selector);

                if (newSec && currentSec) {
                    currentSec.innerHTML = newSec.innerHTML;

                    // ✅ Re-init Alpine on new content
                    if (window.Alpine) {
                        try {
                            if (typeof window.Alpine.initTree === 'function') {
                                window.Alpine.initTree(currentSec);
                            }
                        } catch (e) {
                            console.warn('Alpine initTree failed:', e);
                        }
                    }
                }
            } catch (e) {
                console.warn('refreshSection failed:', e);
            }
        },

        // ═══ Address save (called externally) ═══
        onAddressSaved() {
            this.addressHasId = true;
            this.refreshSection('[data-recommended-section]');
        },

        // ═══ Timers ═══
        updateTimers() {
            document.querySelectorAll('[data-time]').forEach(el => {
                const timestamp = parseInt(el.dataset.time) * 1000;
                const diff = Math.abs(Date.now() - timestamp);
                const minutes = Math.floor(diff / 60000);
                const hours = Math.floor(minutes / 60);
                if (hours > 0)      el.textContent = `${hours}س`;
                else if (minutes > 0) el.textContent = `${minutes}د`;
                else                el.textContent = 'الآن';
            });
        },
    };
}

/* ═══════════════════════════════════════════════════════════════
   Address Modal
═══════════════════════════════════════════════════════════════ */
function openAddressModal() {
    const modal = document.getElementById('agent-address-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    const triggerInvalidate = () => {
        window.dispatchEvent(new Event('resize'));
        try {
            const mapEl = modal.querySelector('[x-data^="mapPickerComponent"]');
            if (mapEl && window.Alpine && window.Alpine.$data) {
                const d = window.Alpine.$data(mapEl);
                if (d && d.map && typeof d.map.invalidateSize === 'function') {
                    d.map.invalidateSize();
                }
            }
        } catch (e) {}
    };

    setTimeout(triggerInvalidate, 200);
    setTimeout(triggerInvalidate, 500);
}

function closeAddressModal() {
    document.getElementById('agent-address-modal')?.classList.add('hidden');
    document.body.style.overflow = '';
}

async function saveAgentAddress() {
    const form = document.getElementById('agent-address-form');
    const btn  = document.getElementById('save-address-btn');
    if (!form || !btn) return;

    if (!form.checkValidity()) { form.reportValidity(); return; }

    const lat  = form.querySelector('[name="latitude"]')?.value;
    const lng  = form.querySelector('[name="longitude"]')?.value;
    const city = form.querySelector('[name="city"]')?.value?.trim();

    if (!lat || !lng || !city) {
        showToast('يرجى تحديد موقعك على الخريطة وإدخال المدينة', 'warning');
        return;
    }

    const originalHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';

    try {
        const res = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form),
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'فشل حفظ العنوان');
        }

        // ✅ إغلاق المودال + تحديث الواجهة
        closeAddressModal();
        showToast(data.message || '✅ تم حفظ عنوانك بنجاح', 'success', 2200);

        // ✅ تحديث Alpine state
        if (window.__agentDashboard) {
            window.__agentDashboard.onAddressSaved();
        }

    } catch (e) {
        showToast(e.message || 'حدث خطأ', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    }
}

// Escape
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('agent-address-modal');
        if (modal && !modal.classList.contains('hidden')) closeAddressModal();
    }
});
</script>
@endpush