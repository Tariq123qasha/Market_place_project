@extends('layouts.agent')
@section('title', 'مهامي')
@section('page-title', 'مهامي')

@section('content')
<div x-data="tasksPage()" class="space-y-4 sm:space-y-6">

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Hero Header --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

    <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                    <i class="fas fa-tasks text-white text-base sm:text-xl"></i>
                </div>
            </div>
            <div class="min-w-0">
                <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">مهامي</h1>
                <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                    <i class="fas fa-info-circle text-[9px]"></i>
                    <span>إدارة وتتبع جميع مهامك المُسندة</span>
                    @if($tasks->total() > 0)
                    <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                    <span class="tabular-nums font-bold text-white">{{ number_format($tasks->total()) }} مهمة</span>
                    @endif
                </p>
            </div>
        </div>

        <button @click="refreshPage()"
                class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
            <i class="fas fa-sync-alt text-xs group-hover:rotate-180 transition-transform duration-500"></i>
            <span>تحديث</span>
        </button>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Stats Cards --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">

    {{-- Total --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:shadow-md transition-all">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center">
                <i class="fas fa-tasks text-slate-600 text-[10px]"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-slate-900 tabular-nums">{{ $stats['total'] }}</p>
        <p class="text-[10px] text-slate-500 font-bold mt-0.5">إجمالي</p>
    </div>

    {{-- Active --}}
    <div class="bg-white rounded-2xl border-2 border-indigo-200 shadow-sm p-4 hover:shadow-md transition-all ring-1 ring-indigo-100">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center">
                <i class="fas fa-motorcycle text-indigo-600 text-[10px]"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-indigo-600 tabular-nums">{{ $stats['active'] }}</p>
        <p class="text-[10px] text-slate-500 font-bold mt-0.5">نشطة</p>
    </div>

    {{-- Today --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:shadow-md transition-all">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-sky-100 flex items-center justify-center">
                <i class="fas fa-calendar-day text-sky-600 text-[10px]"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-sky-600 tabular-nums">{{ $stats['today'] }}</p>
        <p class="text-[10px] text-slate-500 font-bold mt-0.5">اليوم</p>
    </div>

    {{-- Delivered --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:shadow-md transition-all">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center">
                <i class="fas fa-check-double text-emerald-600 text-[10px]"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ $stats['delivered'] }}</p>
        <p class="text-[10px] text-slate-500 font-bold mt-0.5">مسلَّمة</p>
    </div>

    {{-- Failed --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:shadow-md transition-all">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center">
                <i class="fas fa-times-circle text-rose-600 text-[10px]"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-rose-600 tabular-nums">{{ $stats['failed'] }}</p>
        <p class="text-[10px] text-slate-500 font-bold mt-0.5">فاشلة</p>
    </div>

    {{-- SLA --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 hover:shadow-md transition-all">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center">
                <i class="fas fa-clock text-amber-600 text-[10px]"></i>
            </div>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ $stats['sla_breached'] }}</p>
        <p class="text-[10px] text-slate-500 font-bold mt-0.5">تأخر SLA</p>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Filters --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
    <form method="GET" class="space-y-3 sm:space-y-4">

        {{-- Search --}}
        <div class="relative">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="ابحث برقم المهمة، اسم العميل، الجوال..."
                   class="w-full min-h-[44px] ps-11 pe-11 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
            <i class="fas fa-search absolute start-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
            @if(request('search'))
            <a href="{{ route('agent.tasks.index', request()->except('search')) }}"
               class="absolute end-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 transition-colors">
                <i class="fas fa-times text-xs"></i>
            </a>
            @endif
        </div>

        {{-- Filters Row --}}
        <div class="grid grid-cols-2 md:grid-cols-5 gap-2 sm:gap-3">
            <select name="status"
                    class="w-full min-h-[44px] px-3 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                <option value="">الحالة</option>
                @foreach(\App\Enums\Delivery\TaskStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(request('status') === $s->value)>
                    {{ $s->label() }}
                </option>
                @endforeach
            </select>

            <select name="priority"
                    class="w-full min-h-[44px] px-3 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                <option value="">الأولوية</option>
                @foreach(\App\Enums\Delivery\TaskPriority::cases() as $p)
                <option value="{{ $p->value }}" @selected(request('priority') === $p->value)>
                    {{ $p->label() }}
                </option>
                @endforeach
            </select>

            <input type="date"
                   name="date_from"
                   value="{{ request('date_from') }}"
                   placeholder="من تاريخ"
                   dir="ltr"
                   class="w-full min-h-[44px] px-3 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">

            <input type="date"
                   name="date_to"
                   value="{{ request('date_to') }}"
                   placeholder="إلى تاريخ"
                   dir="ltr"
                   class="w-full min-h-[44px] px-3 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">

            <div class="flex gap-2 col-span-2 md:col-span-1">
                <button type="submit"
                        class="flex-1 min-h-[44px] px-3 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all inline-flex items-center justify-center gap-1.5">
                    <i class="fas fa-filter text-xs"></i>
                    <span>تصفية</span>
                </button>
                @if(request()->hasAny(['search', 'status', 'priority', 'date_from', 'date_to']))
                <a href="{{ route('agent.tasks.index') }}"
                   class="min-h-[44px] px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold rounded-xl active:scale-95 transition-all inline-flex items-center justify-center"
                   title="إعادة تعيين">
                    <i class="fas fa-redo text-xs"></i>
                </a>
                @endif
            </div>
        </div>

        {{-- Active Filters --}}
        @if(request()->hasAny(['search', 'status', 'priority', 'date_from', 'date_to']))
        <div class="flex items-center gap-2 flex-wrap pt-3 border-t border-slate-100">
            <span class="text-[11px] text-slate-500 font-bold">فلاتر نشطة:</span>

            @if(request('search'))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200/60 text-[11px] font-bold rounded-full">
                <i class="fas fa-search text-[9px]"></i>
                <span>بحث: {{ request('search') }}</span>
            </span>
            @endif

            @if(request('status'))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-sky-50 text-sky-700 border border-sky-200/60 text-[11px] font-bold rounded-full">
                <i class="fas fa-circle text-[8px]"></i>
                <span>الحالة: {{ \App\Enums\Delivery\TaskStatus::tryFrom(request('status'))?->label() }}</span>
            </span>
            @endif

            @if(request('priority'))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200/60 text-[11px] font-bold rounded-full">
                <i class="fas fa-flag text-[9px]"></i>
                <span>الأولوية: {{ \App\Enums\Delivery\TaskPriority::tryFrom(request('priority'))?->label() }}</span>
            </span>
            @endif

            @if(request('date_from'))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200/60 text-[11px] font-bold rounded-full">
                <i class="fas fa-calendar text-[9px]"></i>
                <span>من: {{ request('date_from') }}</span>
            </span>
            @endif

            @if(request('date_to'))
            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200/60 text-[11px] font-bold rounded-full">
                <i class="fas fa-calendar text-[9px]"></i>
                <span>إلى: {{ request('date_to') }}</span>
            </span>
            @endif
        </div>
        @endif
    </form>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Results Info --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if(!$tasks->isEmpty())
<div class="flex items-center justify-between gap-2">
    <p class="text-[11px] sm:text-sm text-slate-600 font-bold flex items-center gap-1.5">
        <i class="fas fa-info-circle text-indigo-500"></i>
        <span><strong class="text-slate-900">{{ $tasks->total() }}</strong> مهمة
        @if($tasks->hasPages())
        · صفحة <strong class="text-slate-900">{{ $tasks->currentPage() }}</strong> من <strong class="text-slate-900">{{ $tasks->lastPage() }}</strong>
        @endif</span>
    </p>
    <button @click="refreshPage()"
            class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-white hover:bg-slate-50 border border-slate-200 hover:border-indigo-300 text-indigo-600 text-[11px] font-bold rounded-lg active:scale-95 transition-all">
        <i class="fas fa-sync-alt text-[10px]"></i>
        <span class="hidden sm:inline">تحديث</span>
    </button>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Tasks List --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@if($tasks->isEmpty())
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-4">
        <i class="fas fa-inbox text-slate-400 text-3xl sm:text-4xl"></i>
    </div>
    <p class="text-slate-700 text-base sm:text-lg font-bold mb-1">لا توجد مهام</p>
    <p class="text-sm text-slate-500">
        @if(request()->hasAny(['search', 'status', 'priority', 'date_from', 'date_to']))
        لم يتم العثور على مهام مطابقة للفلاتر
        @else
        لم تُسند لك أي مهمة بعد
        @endif
    </p>
    @if(request()->hasAny(['search', 'status', 'priority', 'date_from', 'date_to']))
    <a href="{{ route('agent.tasks.index') }}"
       class="inline-flex items-center gap-2 mt-4 min-h-[44px] px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
        <i class="fas fa-redo text-xs"></i>
        <span>إعادة تعيين الفلاتر</span>
    </a>
    @endif
</div>
@else

<div class="space-y-3">
    @foreach($tasks as $task)
        @php
            $statusConfig = match($task->status->value) {
                'accepted', 'heading_to_warehouse' => ['bg-sky-100 text-sky-700', 'fa-check-circle', 'border-sky-200'],
                'at_warehouse', 'picked_up' => ['bg-indigo-100 text-indigo-700', 'fa-box', 'border-indigo-200'],
                'heading_to_customer', 'arrived_at_customer' => ['bg-violet-100 text-violet-700', 'fa-motorcycle', 'border-violet-200'],
                'delivered' => ['bg-emerald-100 text-emerald-700', 'fa-check-double', 'border-emerald-200'],
                'failed' => ['bg-rose-100 text-rose-700', 'fa-times-circle', 'border-rose-200'],
                'postponed' => ['bg-amber-100 text-amber-700', 'fa-pause-circle', 'border-amber-200'],
                'returned_to_origin' => ['bg-orange-100 text-orange-700', 'fa-undo', 'border-orange-200'],
                default => ['bg-slate-100 text-slate-700', 'fa-circle', 'border-slate-200'],
            };

            $priorityConfig = match($task->priority->value) {
                'urgent' => ['bg-rose-100 text-rose-700 border-rose-200', 'عاجل'],
                'high' => ['bg-amber-100 text-amber-700 border-amber-200', 'عالي'],
                'normal' => null,
                'low' => ['bg-slate-100 text-slate-600 border-slate-200', 'منخفض'],
            };

            $slaBreached = $task->due_at && $task->due_at->isPast() && !$task->status->isTerminal();
            $slaWarning = $task->due_at && !$task->due_at->isPast() && $task->due_at->diffInHours(now()) < 2 && !$task->status->isTerminal();

            $progress = match($task->status->value) {
                'accepted', 'offered_to_agent', 'assigned' => 15,
                'heading_to_warehouse' => 30,
                'at_warehouse' => 45,
                'picked_up' => 60,
                'heading_to_customer' => 75,
                'arrived_at_customer' => 90,
                'delivered' => 100,
                'failed', 'returned_to_origin', 'cancelled' => 100,
                'postponed' => 50,
                default => 0,
            };
        @endphp

        <a href="{{ route('agent.tasks.show', $task) }}"
           @class([
               'block bg-white rounded-2xl border-2 p-4 hover:shadow-lg hover:-translate-y-0.5 transition-all group relative overflow-hidden',
               $statusConfig[2],
           ])>

            {{-- SLA Top Bar --}}
            @if($slaBreached)
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-rose-500 to-red-600"></div>
            @elseif($slaWarning)
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
            @endif

            <div class="flex items-start gap-3 sm:gap-4">

                {{-- Status Icon --}}
                <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl flex items-center justify-center flex-shrink-0 {{ $statusConfig[0] }} shadow-sm">
                    <i class="fas {{ $statusConfig[1] }} text-lg sm:text-xl"></i>
                </div>

                {{-- Main Info --}}
                <div class="flex-1 min-w-0">

                    {{-- Badges --}}
                    <div class="flex items-center gap-1.5 mb-1.5 flex-wrap">
                        <span class="font-mono text-[11px] font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded">{{ $task->task_number }}</span>

                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-full ring-1 ring-current/20 {{ $statusConfig[0] }}">
                            <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span>
                            <span>{{ $task->status->label() }}</span>
                        </span>

                        @if($priorityConfig)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-full border {{ $priorityConfig[0] }}">
                            @if($task->priority->value === 'urgent')
                            <i class="fas fa-fire text-[8px]"></i>
                            @endif
                            <span>{{ $priorityConfig[1] }}</span>
                        </span>
                        @endif

                        @if($slaBreached)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500 text-white animate-pulse">
                            <i class="fas fa-exclamation-triangle text-[8px]"></i>
                            <span>متأخر</span>
                        </span>
                        @elseif($slaWarning)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white">
                            <i class="fas fa-clock text-[8px]"></i>
                            <span>قريب الانتهاء</span>
                        </span>
                        @endif
                    </div>

                    {{-- Customer --}}
                    <p class="font-bold text-slate-900 text-sm truncate flex items-center gap-1.5">
                        <i class="fas fa-user text-slate-400 text-[10px]"></i>
                        <span>{{ $task->customer->user->full_name ?? '—' }}</span>
                    </p>

                    {{-- Address --}}
                    <p class="text-[11px] text-slate-500 truncate mt-0.5 flex items-center gap-1.5">
                        <i class="fas fa-map-marker-alt text-rose-400 text-[9px]"></i>
                        <span>{{ data_get($task->delivery_address_snapshot, 'city', '—') }}
                        @if(data_get($task->delivery_address_snapshot, 'district'))
                            ، {{ data_get($task->delivery_address_snapshot, 'district') }}
                        @endif
                        @if(data_get($task->delivery_address_snapshot, 'street'))
                            ، {{ \Illuminate\Support\Str::limit(data_get($task->delivery_address_snapshot, 'street'), 25) }}
                        @endif</span>
                    </p>

                    {{-- Progress --}}
                    <div class="mt-3">
                        <div class="flex items-center justify-between text-[10px] text-slate-500 mb-1 font-bold">
                            <span>التقدم</span>
                            <span class="text-slate-900 tabular-nums">{{ $progress }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                            <div @class([
                                'h-1.5 rounded-full transition-all duration-500',
                                'bg-gradient-to-r from-emerald-500 to-teal-500' => $progress === 100,
                                'bg-gradient-to-r from-indigo-500 to-purple-500' => $progress < 100,
                            ]) style="width: {{ $progress }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- Meta (Desktop) --}}
                <div class="text-end flex-shrink-0 hidden sm:block min-w-[100px]">

                    <div class="mb-2">
                        <p class="text-[9px] text-slate-500 font-bold mb-0.5">العمولة</p>
                        <p class="text-base sm:text-lg font-bold text-emerald-600 tabular-nums">
                            {{ number_format($task->total_commission, 0) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                        </p>
                    </div>

                    <div class="mb-2">
                        <p class="text-[9px] text-slate-500 font-bold mb-0.5">القطع</p>
                        <p class="font-bold text-slate-700 text-sm tabular-nums inline-flex items-center gap-1">
                            <i class="fas fa-box text-slate-400 text-[10px]"></i>
                            <span>{{ $task->pieces_count }}</span>
                        </p>
                    </div>

                    <div>
                        <p class="text-[9px] text-slate-500 font-bold mb-0.5">الإنشاء</p>
                        <p class="text-[11px] text-slate-600 font-bold">{{ $task->created_at->diffForHumans() }}</p>
                    </div>
                </div>

                {{-- Arrow --}}
                <div class="flex-shrink-0 self-center">
                    <i class="fas fa-chevron-left rtl:rotate-180 text-slate-300 group-hover:text-indigo-500 group-hover:-translate-x-1 transition-all text-lg"></i>
                </div>
            </div>

            {{-- Due Time Footer --}}
            @if($task->due_at && !$task->status->isTerminal())
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px] flex-wrap">
                <span class="text-slate-500 font-bold inline-flex items-center gap-1">
                    <i class="fas fa-hourglass-half text-[9px]"></i>
                    <span>موعد التسليم</span>
                </span>
                <span @class([
                    'font-bold tabular-nums inline-flex items-center gap-1',
                    'text-rose-600' => $slaBreached,
                    'text-amber-600' => $slaWarning,
                    'text-slate-700' => !$slaBreached && !$slaWarning,
                ])>
                    <span>{{ $task->due_at->format('Y-m-d H:i') }}</span>
                    <span class="opacity-75">({{ $task->due_at->diffForHumans() }})</span>
                </span>
            </div>
            @endif

            {{-- Mobile Meta Row --}}
            <div class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-3 gap-2 sm:hidden">
                <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2 text-center">
                    <p class="text-[9px] text-slate-500 font-bold">العمولة</p>
                    <p class="font-bold text-emerald-600 text-xs tabular-nums">{{ number_format($task->total_commission, 0) }}</p>
                </div>
                <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2 text-center">
                    <p class="text-[9px] text-slate-500 font-bold">القطع</p>
                    <p class="font-bold text-slate-700 text-xs tabular-nums">{{ $task->pieces_count }}</p>
                </div>
                <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2 text-center">
                    <p class="text-[9px] text-slate-500 font-bold">الإنشاء</p>
                    <p class="font-bold text-slate-700 text-[10px]">{{ $task->created_at->diffForHumans() }}</p>
                </div>
            </div>
        </a>
    @endforeach
</div>

{{-- Pagination --}}
@if($tasks->hasPages())
<div class="mt-4 sm:mt-6">
    {{ $tasks->links() }}
</div>
@endif

@endif

</div>
@endsection

@push('scripts')
<script>
function tasksPage() {
    return {
        init() {
            // Auto-refresh كل 90 ثانية إذا كانت الصفحة مرئية
            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    // تحديث الـ stats فقط (بدون reload كامل) - اختياري
                    // يمكن تفعيله لاحقاً عبر fetch
                }
            }, 90000);
        },

        refreshPage() {
            window.location.reload();
        },
    };
}
</script>
@endpush