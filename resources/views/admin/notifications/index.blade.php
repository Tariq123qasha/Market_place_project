@extends('layouts.app')

@section('title', 'الإشعارات الجماعية')
@section('page-title', 'إدارة الإشعارات')

@section('content')
<div x-data="notificationsIndex()" x-init="init()"
     class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas fa-bullhorn text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                            إدارة الإشعارات
                        </h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 tabular-nums">
                            <i class="fas fa-bell text-[9px] me-1"></i>
                            {{ number_format($stats['total']) }} إشعار فردي
                            <span class="mx-1 text-indigo-400">·</span>
                            <i class="fas fa-bullhorn text-[9px] me-1"></i>
                            {{ number_format($stats['bulk_total']) }} إشعار جماعي
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <form method="POST" action="{{ route('admin.notifications.mark-all-read') }}" class="inline">
                        @csrf
                        <button type="submit"
                                onclick="return confirm('تعليم كل الإشعارات كمقروءة؟')"
                                class="group inline-flex items-center gap-2
                                       min-h-[44px] px-3 sm:px-4
                                       bg-white/10 hover:bg-white/20 backdrop-blur-sm
                                       border border-white/20 hover:border-white/30
                                       text-white font-bold text-[11px] sm:text-xs
                                       rounded-xl
                                       hover:-translate-y-0.5 active:scale-95
                                       transition-all duration-200">
                            <i class="fas fa-check-double text-[10px]
                                      group-hover:scale-110 transition-transform duration-300"></i>
                            <span class="hidden sm:inline">تعليم الكل مقروء</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.notifications.cleanup') }}" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit"
                                onclick="return confirm('حذف الإشعارات المقروءة الأقدم من 30 يوم؟')"
                                class="group inline-flex items-center gap-2
                                       min-h-[44px] px-3 sm:px-4
                                       bg-white/10 hover:bg-white/20 backdrop-blur-sm
                                       border border-white/20 hover:border-white/30
                                       text-white font-bold text-[11px] sm:text-xs
                                       rounded-xl
                                       hover:-translate-y-0.5 active:scale-95
                                       transition-all duration-200">
                            <i class="fas fa-broom text-[10px]
                                      group-hover:rotate-12 transition-transform duration-300"></i>
                            <span class="hidden sm:inline">تنظيف</span>
                        </button>
                    </form>

                    <a href="{{ route('admin.notifications.create') }}"
                       class="group inline-flex items-center gap-2
                              min-h-[44px] px-4 sm:px-5
                              bg-white hover:bg-indigo-50
                              text-indigo-700
                              font-bold text-[11px] sm:text-xs
                              rounded-xl
                              shadow-md shadow-white/10
                              hover:shadow-lg hover:-translate-y-0.5
                              active:scale-95
                              transition-all duration-300">
                        <i class="fas fa-plus text-xs
                                  group-hover:rotate-90 transition-transform duration-300"></i>
                        <span>إشعار جديد</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             SESSION MESSAGES
        ═══════════════════════════════════════════════════════════════ --}}
        @if(session('success'))
        <div data-auto-hide class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">
                    {{ session('success') }}
                </p>
                <button onclick="this.closest('div.relative').parentElement.remove()"
                        class="w-8 h-8 rounded-lg hover:bg-emerald-100 flex items-center justify-center
                               text-emerald-600 transition-colors shrink-0"
                        aria-label="إغلاق">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div data-auto-hide class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">
                    {{ session('error') }}
                </p>
                <button onclick="this.closest('div.relative').parentElement.remove()"
                        class="w-8 h-8 rounded-lg hover:bg-rose-100 flex items-center justify-center
                               text-rose-600 transition-colors shrink-0"
                        aria-label="إغلاق">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        @endif

        @if(session('warning'))
        <div data-auto-hide class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-amber-50 to-orange-50
                    border border-amber-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-amber-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500
                            shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-amber-900">
                    {{ session('warning') }}
                </p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             STATS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">

            {{-- Total (Featured) --}}
            <div class="group relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                        shadow-xl shadow-indigo-500/30
                        p-4 sm:p-5">
                <div class="absolute -top-16 -end-16 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-16 -start-16 w-40 h-40 bg-purple-400/20 rounded-full blur-3xl"></div>

                <div class="relative">
                    <div class="flex items-center gap-2.5 mb-3">
                        <div class="w-10 h-10 rounded-lg bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-bell text-white text-sm"></i>
                        </div>
                        <p class="text-[10px] sm:text-[11px] font-bold text-indigo-200 uppercase tracking-wider">
                            إجمالي الإشعارات
                        </p>
                    </div>
                    <p class="text-2xl sm:text-3xl md:text-4xl font-bold text-white tabular-nums tracking-tight">
                        {{ number_format($stats['total']) }}
                    </p>
                </div>
            </div>

            {{-- Unread --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-rose-300 hover:shadow-lg hover:shadow-rose-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5
                        transition-all duration-300">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-rose-50 to-rose-100
                                ring-1 ring-rose-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 transition-transform duration-300">
                        <i class="fas fa-envelope text-rose-600 text-sm"></i>
                    </div>
                    @if($stats['unread'] > 0)
                    <span class="relative flex w-2 h-2">
                        <span class="absolute inline-flex w-full h-full rounded-full bg-rose-400 opacity-75 animate-ping"></span>
                        <span class="relative inline-flex rounded-full w-2 h-2 bg-rose-400"></span>
                    </span>
                    @endif
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-rose-600 tabular-nums tracking-tight">
                    {{ number_format($stats['unread']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">غير مقروءة</p>
            </div>

            {{-- Today --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5
                        transition-all duration-300">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-emerald-50 to-emerald-100
                                ring-1 ring-emerald-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 transition-transform duration-300">
                        <i class="fas fa-calendar-day text-emerald-600 text-sm"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-emerald-600 tabular-nums tracking-tight">
                    {{ number_format($stats['today']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">اليوم</p>
            </div>

            {{-- Bulk Sent --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-violet-300 hover:shadow-lg hover:shadow-violet-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5
                        transition-all duration-300">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-violet-50 to-violet-100
                                ring-1 ring-violet-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 transition-transform duration-300">
                        <i class="fas fa-paper-plane text-violet-600 text-sm"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-violet-600 tabular-nums tracking-tight">
                    {{ number_format($stats['bulk_sent']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">جماعية مُرسَلة</p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             STATUS TABS
        ═══════════════════════════════════════════════════════════════ --}}
        @php
            $tabs = [
                ''          => ['label' => 'الكل', 'icon' => 'fa-list', 'count' => $stats['bulk_total']],
                'draft'     => ['label' => 'مسودة', 'icon' => 'fa-file-alt', 'count' => $stats['bulk_draft']],
                'scheduled' => ['label' => 'مجدولة', 'icon' => 'fa-clock', 'count' => $stats['bulk_scheduled']],
                'sending'   => ['label' => 'قيد الإرسال', 'icon' => 'fa-spinner', 'count' => 0],
                'sent'      => ['label' => 'مُرسَلة', 'icon' => 'fa-check-circle', 'count' => $stats['bulk_sent']],
            ];
        @endphp

        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                    p-1.5 sm:p-2
                    flex items-center gap-1.5 overflow-x-auto">

            @foreach($tabs as $value => $tab)
            @php $isActive = request('status', '') === $value; @endphp
            <a href="{{ route('admin.notifications.index', array_filter(['status' => $value ?: null, 'search' => request('search')])) }}"
               class="group shrink-0 inline-flex items-center gap-2
                      min-h-[44px] px-3 sm:px-4
                      rounded-xl
                      text-[11px] sm:text-xs md:text-sm font-bold
                      whitespace-nowrap
                      transition-all duration-200
                      {{ $isActive
                          ? 'bg-gradient-to-br from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/30'
                          : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <i class="fas {{ $tab['icon'] }} text-[10px]
                          {{ $isActive ? '' : 'group-hover:scale-110' }}
                          transition-transform duration-300
                          {{ $tab['icon'] === 'fa-spinner' ? 'fa-spin' : '' }}"></i>
                <span>{{ $tab['label'] }}</span>
                @if($tab['count'] > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums
                             {{ $isActive ? 'bg-white/20' : 'bg-slate-100 group-hover:bg-slate-200' }}">
                    {{ $tab['count'] }}
                </span>
                @endif
            </a>
            @endforeach
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             SEARCH
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4">
            <form action="{{ route('admin.notifications.index') }}" method="GET"
                  class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3">
                @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                <div class="relative flex-1">
                    <i class="fas fa-search absolute end-4 top-1/2 -translate-y-1/2
                              text-slate-400 text-sm pointer-events-none"></i>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="ابحث بالعنوان أو النص..."
                           class="w-full ps-3 sm:ps-4 pe-10 py-3
                                  min-h-[44px]
                                  text-xs sm:text-sm
                                  bg-slate-50 hover:bg-slate-100
                                  border border-slate-200
                                  rounded-xl
                                  text-slate-900 placeholder:text-slate-400
                                  focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                  outline-none transition-all duration-200">
                </div>

                <button type="submit"
                        class="group inline-flex items-center justify-center gap-2
                               min-h-[44px] px-5 sm:px-6
                               bg-gradient-to-l from-indigo-600 to-purple-600
                               hover:from-indigo-700 hover:to-purple-700
                               text-white font-bold text-xs sm:text-sm
                               rounded-xl
                               shadow-md shadow-indigo-500/30 hover:shadow-lg
                               active:scale-95
                               transition-all duration-200">
                    <i class="fas fa-search text-xs
                              group-hover:scale-110 transition-transform duration-300"></i>
                    <span>بحث</span>
                </button>

                @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('admin.notifications.index') }}"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[44px] px-4
                          bg-slate-100 hover:bg-rose-50
                          border border-slate-200 hover:border-rose-200
                          text-slate-600 hover:text-rose-600
                          font-bold text-xs
                          rounded-xl
                          active:scale-95
                          transition-all duration-200">
                    <i class="fas fa-times text-xs
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إلغاء</span>
                </a>
                @endif
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             BULK NOTIFICATIONS LIST
        ═══════════════════════════════════════════════════════════════ --}}
        <div>
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                            shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-bullhorn text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                        الإشعارات الجماعية
                    </h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                        {{ $bulkNotifications->total() }} إشعار
                    </p>
                </div>
            </div>

            <div class="space-y-3">
                @forelse($bulkNotifications as $bulk)
                @php
                    $statusMap = [
                        'draft'     => ['bg-slate-100 text-slate-700',   'fa-file-alt',      'مسودة',         'slate'],
                        'scheduled' => ['bg-blue-100 text-blue-700',     'fa-clock',         'مجدول',          'blue'],
                        'sending'   => ['bg-amber-100 text-amber-700',   'fa-spinner',       'قيد الإرسال',    'amber'],
                        'sent'      => ['bg-emerald-100 text-emerald-700','fa-check-circle',  'مُرسَل',         'emerald'],
                        'failed'    => ['bg-rose-100 text-rose-700',     'fa-times-circle',  'فشل',            'rose'],
                    ];
                    [$statusClass, $statusIcon, $statusLabel, $statusColor] = $statusMap[$bulk->status] ?? $statusMap['draft'];

                    $readRate = ($bulk->sent_count > 0 && $bulk->read_count)
                        ? round(($bulk->read_count / $bulk->sent_count) * 100, 1)
                        : 0;

                    $channelLabels = [
                        'in_app' => 'داخل المنصة',
                        'email'  => 'البريد',
                        'sms'    => 'SMS',
                        'push'   => 'Push',
                    ];
                    $bulkChannels = is_array($bulk->channels) ? $bulk->channels : [];
                @endphp

                <div class="group bg-white rounded-2xl md:rounded-3xl
                            border border-slate-200/70 shadow-sm
                            hover:border-slate-300 hover:shadow-lg hover:shadow-slate-500/5
                            transition-all duration-300
                            overflow-hidden">

                    <div class="p-4 sm:p-5 space-y-3.5">

                        {{-- Top: Status + Title + Actions --}}
                        <div class="flex items-start justify-between gap-3 flex-wrap">

                            {{-- Status Icon + Content --}}
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <div class="shrink-0 w-11 h-11 sm:w-12 sm:h-12
                                            rounded-xl
                                            bg-gradient-to-br from-{{ $statusColor }}-50 to-{{ $statusColor }}-100
                                            ring-1 ring-{{ $statusColor }}-200/50
                                            flex items-center justify-center
                                            group-hover:scale-105
                                            transition-transform duration-300">
                                    <i class="fas {{ $statusIcon }} text-{{ $statusColor }}-600 text-sm
                                              {{ $bulk->status === 'sending' ? 'fa-spin' : '' }}"></i>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap mb-1">
                                        <a href="{{ route('admin.notifications.show', $bulk) }}"
                                           class="font-bold text-slate-900 hover:text-indigo-600
                                                  text-xs sm:text-sm truncate tracking-tight
                                                  transition-colors">
                                            {{ $bulk->title }}
                                        </a>

                                        <span class="shrink-0 inline-flex items-center gap-1
                                                     px-2 py-0.5
                                                     {{ $statusClass }}
                                                     rounded-full
                                                     text-[9px] sm:text-[10px] font-bold">
                                            <i class="fas {{ $statusIcon }} text-[8px]
                                                      {{ $bulk->status === 'sending' ? 'fa-spin' : '' }}"></i>
                                            <span>{{ $statusLabel }}</span>
                                        </span>

                                        @if($bulk->scheduled_at && $bulk->status === 'scheduled')
                                        <span class="shrink-0 inline-flex items-center gap-1
                                                     text-[10px] text-slate-500 tabular-nums">
                                            <i class="far fa-clock text-[9px]"></i>
                                            {{ $bulk->scheduled_at->diffForHumans() }}
                                        </span>
                                        @endif
                                    </div>

                                    <p class="text-[11px] sm:text-xs text-slate-600 line-clamp-1 leading-relaxed">
                                        {{ $bulk->body }}
                                    </p>
                                </div>
                            </div>

                            {{-- Actions --}}
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if(in_array($bulk->status, ['draft', 'scheduled']))
                                <form method="POST" action="{{ route('admin.notifications.send', $bulk) }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                            onclick="return confirm('إرسال الإشعار الآن؟')"
                                            title="إرسال"
                                            aria-label="إرسال"
                                            class="group/btn w-9 h-9 rounded-lg
                                                   bg-emerald-50 hover:bg-emerald-100
                                                   text-emerald-700
                                                   border border-emerald-100 hover:border-emerald-200
                                                   flex items-center justify-center
                                                   active:scale-95
                                                   transition-all duration-200">
                                        <i class="fas fa-paper-plane text-[10px]
                                                  group-hover/btn:scale-110 transition-transform duration-300"></i>
                                    </button>
                                </form>
                                @endif

                                @if($bulk->status === 'scheduled')
                                <form method="POST" action="{{ route('admin.notifications.cancel', $bulk) }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                            title="إلغاء الجدولة"
                                            aria-label="إلغاء الجدولة"
                                            class="group/btn w-9 h-9 rounded-lg
                                                   bg-amber-50 hover:bg-amber-100
                                                   text-amber-700
                                                   border border-amber-100 hover:border-amber-200
                                                   flex items-center justify-center
                                                   active:scale-95
                                                   transition-all duration-200">
                                        <i class="fas fa-times text-[10px]
                                                  group-hover/btn:rotate-90 transition-transform duration-300"></i>
                                    </button>
                                </form>
                                @endif

                                <a href="{{ route('admin.notifications.show', $bulk) }}"
                                   title="عرض"
                                   aria-label="عرض"
                                   class="group/btn w-9 h-9 rounded-lg
                                          bg-indigo-50 hover:bg-indigo-100
                                          text-indigo-700
                                          border border-indigo-100 hover:border-indigo-200
                                          flex items-center justify-center
                                          active:scale-95
                                          transition-all duration-200">
                                    <i class="fas fa-eye text-[10px]
                                              group-hover/btn:scale-110 transition-transform duration-300"></i>
                                </a>

                                @if($bulk->status !== 'sending')
                                <form method="POST" action="{{ route('admin.notifications.destroy', $bulk) }}"
                                      class="inline"
                                      onsubmit="return confirm('حذف هذا الإشعار؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            title="حذف"
                                            aria-label="حذف"
                                            class="group/btn w-9 h-9 rounded-lg
                                                   bg-rose-50 hover:bg-rose-100
                                                   text-rose-700
                                                   border border-rose-100 hover:border-rose-200
                                                   flex items-center justify-center
                                                   active:scale-95
                                                   transition-all duration-200">
                                        <i class="fas fa-trash text-[10px]
                                                  group-hover/btn:scale-110 transition-transform duration-200"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>

                        {{-- Meta Grid --}}
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-2 sm:gap-3
                                    pt-3 border-t border-dashed border-slate-200">

                            <div class="min-w-0">
                                <p class="text-[9px] sm:text-[10px] text-slate-500 uppercase tracking-wider mb-0.5">
                                    <i class="fas fa-users text-[8px] me-1"></i>
                                    الجمهور
                                </p>
                                <p class="font-bold text-slate-800 text-[10px] sm:text-[11px] truncate">
                                    @switch($bulk->target_audience)
                                        @case('all_customers') كل العملاء @break
                                        @case('all_branches') كل الفروع @break
                                        @case('all_users') الجميع @break
                                        @case('active_customers') العملاء النشطون @break
                                        @case('specific_segment') فئة مخصصة @break
                                        @case('specific_users') مستخدمون محددون @break
                                        @default {{ $bulk->target_audience }}
                                    @endswitch
                                </p>
                            </div>

                            <div class="min-w-0">
                                <p class="text-[9px] sm:text-[10px] text-slate-500 uppercase tracking-wider mb-0.5">
                                    <i class="fas fa-paper-plane text-[8px] me-1"></i>
                                    القنوات
                                </p>
                                <p class="font-bold text-slate-800 text-[10px] sm:text-[11px] truncate">
                                    {{ implode('، ', array_map(fn($c) => $channelLabels[$c] ?? $c, $bulkChannels)) ?: '—' }}
                                </p>
                            </div>

                            <div class="min-w-0">
                                <p class="text-[9px] sm:text-[10px] text-slate-500 uppercase tracking-wider mb-0.5">
                                    <i class="fas fa-user-check text-[8px] me-1"></i>
                                    المستلمون
                                </p>
                                <p class="font-bold text-slate-800 text-[10px] sm:text-[11px] tabular-nums">
                                    {{ number_format($bulk->total_recipients ?? 0) }}
                                </p>
                            </div>

                            <div class="min-w-0">
                                <p class="text-[9px] sm:text-[10px] text-slate-500 uppercase tracking-wider mb-0.5">
                                    <i class="fas fa-chart-line text-[8px] me-1"></i>
                                    أُرسل / قُرِئ
                                </p>
                                <p class="font-bold text-slate-800 text-[10px] sm:text-[11px] tabular-nums">
                                    {{ number_format($bulk->sent_count ?? 0) }}
                                    @if($bulk->read_count)
                                    <span class="text-emerald-600">({{ $readRate }}%)</span>
                                    @endif
                                </p>
                            </div>

                            <div class="min-w-0">
                                <p class="text-[9px] sm:text-[10px] text-slate-500 uppercase tracking-wider mb-0.5">
                                    <i class="fas fa-user text-[8px] me-1"></i>
                                    بواسطة
                                </p>
                                <p class="font-bold text-slate-800 text-[10px] sm:text-[11px] truncate">
                                    {{ $bulk->creator?->full_name ?? '—' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                {{-- Empty State --}}
                <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl
                            border border-slate-200/70 shadow-sm
                            p-8 sm:p-12 text-center">
                    <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
                    <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>

                    <div class="relative">
                        <div class="relative inline-block mb-5">
                            <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                            <div class="relative w-20 h-20 sm:w-24 sm:h-24
                                        rounded-3xl
                                        bg-gradient-to-br from-indigo-500 to-purple-600
                                        shadow-2xl shadow-indigo-500/30
                                        flex items-center justify-center">
                                <i class="fas fa-bullhorn text-white text-3xl sm:text-4xl"></i>
                            </div>
                        </div>

                        <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 tracking-tight mb-2">
                            لا توجد إشعارات جماعية
                        </h3>
                        <p class="text-slate-500 text-xs sm:text-sm mb-6 max-w-md mx-auto">
                            @if(request()->hasAny(['search', 'status']))
                                لا توجد نتائج مطابقة للفلاتر المحددة
                            @else
                                ابدأ بإنشاء أول إشعار جماعي للوصول إلى مستخدميك
                            @endif
                        </p>
                        <a href="{{ route('admin.notifications.create') }}"
                           class="group inline-flex items-center gap-2
                                  px-5 sm:px-6 py-3
                                  min-h-[48px]
                                  bg-gradient-to-l from-indigo-600 to-purple-600
                                  hover:from-indigo-700 hover:to-purple-700
                                  text-white font-bold text-xs sm:text-sm
                                  rounded-xl
                                  shadow-lg shadow-indigo-500/30
                                  hover:shadow-xl hover:-translate-y-0.5
                                  active:scale-95
                                  transition-all duration-300">
                            <i class="fas fa-plus text-sm
                                      group-hover:rotate-90 transition-transform duration-300"></i>
                            <span>إنشاء إشعار جديد</span>
                        </a>
                    </div>
                </div>
                @endforelse
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             PAGINATION
        ═══════════════════════════════════════════════════════════════ --}}
        @if($bulkNotifications->hasPages())
        <div class="flex justify-center">
            {{ $bulkNotifications->withQueryString()->links() }}
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             RECENT INDIVIDUAL NOTIFICATIONS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($recentNotifications->isNotEmpty())
        <div>
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700
                            shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-history text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                        آخر الإشعارات الفردية
                    </h2>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                        آخر {{ $recentNotifications->count() }} إشعار
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="divide-y divide-slate-100">
                    @foreach($recentNotifications as $n)
                    @php
                        $data = is_string($n->data) ? json_decode($n->data, true) : $n->data;
                        $isUnread = is_null($n->read_at);
                    @endphp

                    <div class="p-3.5 sm:p-4 hover:bg-slate-50/70 transition-colors duration-200
                                flex items-center gap-3">

                        {{-- Icon --}}
                        <div class="w-10 h-10 rounded-xl
                                    flex items-center justify-center shrink-0
                                    {{ $isUnread
                                        ? 'bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30'
                                        : 'bg-slate-100 ring-1 ring-slate-200/50' }}">
                            <i class="fas fa-bell text-xs {{ $isUnread ? 'text-white' : 'text-slate-400' }}"></i>
                        </div>

                        {{-- Content --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                    {{ data_get($data, 'title', 'إشعار') }}
                                </p>
                                @if($isUnread)
                                <span class="relative flex w-2 h-2">
                                    <span class="absolute inline-flex w-full h-full rounded-full bg-indigo-400 opacity-75 animate-ping"></span>
                                    <span class="relative inline-flex rounded-full w-2 h-2 bg-indigo-500"></span>
                                </span>
                                @endif
                                <span class="text-[9px] sm:text-[10px] px-2 py-0.5
                                             bg-slate-100 text-slate-600
                                             rounded-full font-bold">
                                    {{ data_get($data, 'type', '—') }}
                                </span>
                            </div>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 truncate mt-0.5">
                                {{ data_get($data, 'body', '—') }}
                            </p>
                        </div>

                        {{-- Meta --}}
                        <div class="hidden sm:block text-end shrink-0">
                            <p class="text-[10px] text-slate-500 tabular-nums">
                                <i class="far fa-clock text-[9px] me-0.5"></i>
                                {{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}
                            </p>
                            <p class="text-[10px] text-slate-400 mt-0.5 tabular-nums">
                                للمستخدم #{{ $n->notifiable_id }}
                            </p>
                        </div>

                        {{-- Action --}}
                        <a href="{{ route('admin.notifications.single', $n->id) }}"
                           title="عرض"
                           aria-label="عرض"
                           class="group/btn shrink-0
                                  w-9 h-9 rounded-lg
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  flex items-center justify-center
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-arrow-left text-[10px]
                                      group-hover/btn:-translate-x-1 transition-transform duration-300"></i>
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection

@push('scripts')
<script>
function notificationsIndex() {
    return {
        init() {
            // Auto-hide alerts
            setTimeout(() => {
                document.querySelectorAll('[data-auto-hide]').forEach(el => {
                    el.style.transition = 'opacity 0.5s, transform 0.5s';
                    el.style.opacity = '0';
                    el.style.transform = 'translateY(-8px)';
                    setTimeout(() => el.remove(), 500);
                });
            }, 5000);
        },
    };
}
</script>
@endpush