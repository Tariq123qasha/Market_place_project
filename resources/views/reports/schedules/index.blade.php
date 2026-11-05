{{-- resources/views/reports/schedules/index.blade.php --}}
@extends('layouts.app')
@section('title', 'جدولة التقارير')

@php
    /* ═══════════════════════════════════════════════════════════════
       ✅ أنواع التقارير — كلاسات كاملة (إصلاح production build)
    ═══════════════════════════════════════════════════════════════ */
    $reportTypeLabels = [
        'sales' => [
            'label'         => 'المبيعات',
            'icon'          => 'fa-chart-line',
            'iconBg'        => 'bg-gradient-to-br from-indigo-50 to-indigo-100',
            'iconRing'      => 'ring-1 ring-indigo-200/50',
            'iconColor'     => 'text-indigo-600',
            'badgeBg'       => 'bg-indigo-50',
            'badgeBorder'   => 'border border-indigo-200/60',
            'badgeText'     => 'text-indigo-700',
        ],
        'financial' => [
            'label'         => 'مالي',
            'icon'          => 'fa-coins',
            'iconBg'        => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
            'iconRing'      => 'ring-1 ring-emerald-200/50',
            'iconColor'     => 'text-emerald-600',
            'badgeBg'       => 'bg-emerald-50',
            'badgeBorder'   => 'border border-emerald-200/60',
            'badgeText'     => 'text-emerald-700',
        ],
        'products' => [
            'label'         => 'المنتجات',
            'icon'          => 'fa-box',
            'iconBg'        => 'bg-gradient-to-br from-violet-50 to-violet-100',
            'iconRing'      => 'ring-1 ring-violet-200/50',
            'iconColor'     => 'text-violet-600',
            'badgeBg'       => 'bg-violet-50',
            'badgeBorder'   => 'border border-violet-200/60',
            'badgeText'     => 'text-violet-700',
        ],
        'customers' => [
            'label'         => 'العملاء',
            'icon'          => 'fa-users',
            'iconBg'        => 'bg-gradient-to-br from-cyan-50 to-cyan-100',
            'iconRing'      => 'ring-1 ring-cyan-200/50',
            'iconColor'     => 'text-cyan-600',
            'badgeBg'       => 'bg-cyan-50',
            'badgeBorder'   => 'border border-cyan-200/60',
            'badgeText'     => 'text-cyan-700',
        ],
        'inventory' => [
            'label'         => 'المخزون',
            'icon'          => 'fa-cubes',
            'iconBg'        => 'bg-gradient-to-br from-amber-50 to-amber-100',
            'iconRing'      => 'ring-1 ring-amber-200/50',
            'iconColor'     => 'text-amber-600',
            'badgeBg'       => 'bg-amber-50',
            'badgeBorder'   => 'border border-amber-200/60',
            'badgeText'     => 'text-amber-700',
        ],
        'delivery' => [
            'label'         => 'التوصيل',
            'icon'          => 'fa-motorcycle',
            'iconBg'        => 'bg-gradient-to-br from-rose-50 to-rose-100',
            'iconRing'      => 'ring-1 ring-rose-200/50',
            'iconColor'     => 'text-rose-600',
            'badgeBg'       => 'bg-rose-50',
            'badgeBorder'   => 'border border-rose-200/60',
            'badgeText'     => 'text-rose-700',
        ],
    ];

    /* ✅ التكرارات */
    $frequencyLabels = [
        'daily'     => ['label' => 'يومي',     'icon' => 'fa-sun'],
        'weekly'    => ['label' => 'أسبوعي',   'icon' => 'fa-calendar-week'],
        'monthly'   => ['label' => 'شهري',     'icon' => 'fa-calendar-alt'],
        'quarterly' => ['label' => 'ربع سنوي', 'icon' => 'fa-calendar'],
    ];

    /* ✅ صيغ الإخراج (محفوظة للاستخدام المستقبلي) */
    $formatLabels = [
        'pdf'   => ['label' => 'PDF',   'icon' => 'fa-file-pdf'],
        'excel' => ['label' => 'Excel', 'icon' => 'fa-file-excel'],
        'csv'   => ['label' => 'CSV',   'icon' => 'fa-file-csv'],
    ];

    /* الإحصائيات */
    $schedulesCollection = collect($schedules);
    $totalCount    = method_exists($schedulesCollection, 'total') ? $schedules->total() : $schedulesCollection->count();
    $activeCount   = $schedulesCollection->where('is_active', true)->count();
    $inactiveCount = $schedulesCollection->where('is_active', false)->count();

    $stats = [
        ['label' => 'إجمالي الجداول', 'value' => $totalCount,    'icon' => 'fa-calendar-alt'],
        ['label' => 'نشطة',            'value' => $activeCount,   'icon' => 'fa-check-circle'],
        ['label' => 'معطّلة',          'value' => $inactiveCount, 'icon' => 'fa-pause-circle'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- 1. HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        جدولة التقارير
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-clock text-slate-400 text-[10px]"></i>
                        <span>تقارير تلقائية حسب الجدول الزمني</span>
                        @if($totalCount > 0)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-medium text-slate-600">{{ $totalCount }} جدول</span>
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('reports.schedules.create') }}"
               class="group shrink-0 inline-flex items-center justify-center gap-2
                      px-4 sm:px-5 min-h-[44px]
                      bg-gradient-to-l from-indigo-600 to-purple-600
                      hover:from-indigo-700 hover:to-purple-700
                      text-white font-bold text-xs sm:text-sm rounded-xl
                      shadow-md shadow-indigo-500/30
                      hover:shadow-lg hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                <span>جدولة جديدة</span>
            </a>
        </div>

        {{-- 2. MESSAGES --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-red-50 to-rose-50
                    border border-red-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-red-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-red-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- 3. STATS --}}
        @if($totalCount > 0)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 md:gap-5">

            {{-- Featured: Total --}}
            <div class="group relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                        shadow-xl shadow-indigo-500/30 p-4 sm:p-5 md:p-6">
                <div class="absolute -top-16 -end-16 w-48 h-48 bg-white/10 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-16 -start-16 w-48 h-48 bg-purple-400/20 rounded-full blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.08]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px;"></div>

                <div class="relative">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-indigo-200 uppercase tracking-[0.15em]">
                            {{ $stats[0]['label'] }}
                        </p>
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20 flex items-center justify-center shrink-0">
                            <i class="fas {{ $stats[0]['icon'] }} text-white text-xs sm:text-sm"></i>
                        </div>
                    </div>
                    <p class="text-3xl sm:text-4xl md:text-5xl font-bold text-white tabular-nums tracking-tight leading-none">
                        {{ number_format($stats[0]['value']) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] text-indigo-200 mt-2 flex items-center gap-1.5">
                        <i class="fas fa-calendar-check text-[9px]"></i>
                        <span>في النظام</span>
                    </p>
                </div>
            </div>

            {{-- Active --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5 md:p-6 transition-all duration-300">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                        {{ $stats[1]['label'] }}
                    </p>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl
                                bg-gradient-to-br from-emerald-50 to-emerald-100
                                ring-1 ring-emerald-200/50 flex items-center justify-center shrink-0
                                group-hover:scale-105 group-hover:ring-emerald-300 transition-all duration-300">
                        <i class="fas {{ $stats[1]['icon'] }} text-emerald-600 text-xs sm:text-sm"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl md:text-4xl font-bold text-emerald-600 tabular-nums tracking-tight leading-none">
                    {{ number_format($stats[1]['value']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-emerald-600 mt-2 flex items-center gap-1.5">
                    <span class="relative flex w-1.5 h-1.5">
                        <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-500 opacity-75 animate-ping"></span>
                        <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-emerald-500"></span>
                    </span>
                    <span>قيد العمل</span>
                </p>
            </div>

            {{-- Inactive --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-amber-300 hover:shadow-lg hover:shadow-amber-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5 md:p-6 transition-all duration-300">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                        {{ $stats[2]['label'] }}
                    </p>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl
                                bg-gradient-to-br from-amber-50 to-amber-100
                                ring-1 ring-amber-200/50 flex items-center justify-center shrink-0
                                group-hover:scale-105 group-hover:ring-amber-300 transition-all duration-300">
                        <i class="fas {{ $stats[2]['icon'] }} text-amber-600 text-xs sm:text-sm"></i>
                    </div>
                </div>
                <p class="text-2xl sm:text-3xl md:text-4xl font-bold text-amber-600 tabular-nums tracking-tight leading-none">
                    {{ number_format($stats[2]['value']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-2 flex items-center gap-1.5">
                    <i class="fas fa-pause text-[9px]"></i>
                    <span>موقوفة مؤقتاً</span>
                </p>
            </div>
        </div>
        @endif

        {{-- 4. SCHEDULES LIST --}}
        @if($schedules->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-list text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الجداول النشطة</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $schedules->count() }} من {{ $totalCount }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الاسم</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">التكرار</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($schedules as $schedule)
                        @php
                            $typeCfg = $reportTypeLabels[$schedule->report_type] ?? [
                                'label'         => $schedule->report_type,
                                'icon'          => 'fa-file',
                                'iconBg'        => 'bg-gradient-to-br from-slate-50 to-slate-100',
                                'iconRing'      => 'ring-1 ring-slate-200/50',
                                'iconColor'     => 'text-slate-600',
                                'badgeBg'       => 'bg-slate-50',
                                'badgeBorder'   => 'border border-slate-200/60',
                                'badgeText'     => 'text-slate-700',
                            ];
                            $freqCfg = $frequencyLabels[$schedule->frequency] ?? [
                                'label' => $schedule->frequency,
                                'icon'  => 'fa-redo',
                            ];
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-lg
                                                {{ $typeCfg['iconBg'] }} {{ $typeCfg['iconRing'] }}
                                                flex items-center justify-center shrink-0
                                                group-hover:scale-105 transition-transform duration-300">
                                        <i class="fas fa-calendar-check {{ $typeCfg['iconColor'] }} text-xs"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 text-sm truncate tracking-tight">
                                            {{ $schedule->report_name }}
                                        </p>
                                        @if($schedule->scheduled_time ?? null)
                                        <p class="text-[10px] text-slate-500 mt-0.5 tabular-nums">
                                            <i class="far fa-clock text-[9px]"></i>
                                            {{ $schedule->scheduled_time }}
                                        </p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1 {{ $typeCfg['badgeBg'] }} {{ $typeCfg['badgeBorder'] }} {{ $typeCfg['badgeText'] }}
                                             rounded-full text-[11px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $typeCfg['icon'] }} text-[9px]"></i>
                                    <span>{{ $typeCfg['label'] }}</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-slate-100 text-slate-700
                                             border border-slate-200/70
                                             rounded-full text-[11px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $freqCfg['icon'] }} text-[9px]"></i>
                                    <span>{{ $freqCfg['label'] }}</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($schedule->is_active)
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-emerald-100 text-emerald-700
                                             rounded-full text-[11px] font-bold">
                                    <span class="relative flex w-1.5 h-1.5">
                                        <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-500 opacity-75 animate-ping"></span>
                                        <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-emerald-500"></span>
                                    </span>
                                    <span>نشط</span>
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-slate-100 text-slate-600
                                             rounded-full text-[11px] font-bold">
                                    <i class="fas fa-pause text-[9px]"></i>
                                    <span>معطّل</span>
                                </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <form action="{{ route('reports.schedules.destroy', $schedule) }}"
                                      method="POST"
                                      onsubmit="return confirm('هل أنت متأكد من حذف هذا الجدول؟')"
                                      class="inline-flex">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="حذف" aria-label="حذف الجدول"
                                            class="group/btn inline-flex items-center justify-center gap-1.5
                                                   min-h-[40px] px-3
                                                   bg-red-50 hover:bg-red-100 text-red-700
                                                   border border-red-100 hover:border-red-200
                                                   font-bold text-[11px] rounded-lg
                                                   active:scale-95 transition-all duration-200 whitespace-nowrap">
                                        <i class="fas fa-trash text-[10px]
                                                  group-hover/btn:scale-110 transition-transform duration-200"></i>
                                        <span>حذف</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($schedules as $schedule)
                @php
                    $typeCfg = $reportTypeLabels[$schedule->report_type] ?? [
                        'label'         => $schedule->report_type,
                        'icon'          => 'fa-file',
                        'iconBg'        => 'bg-gradient-to-br from-slate-50 to-slate-100',
                        'iconRing'      => 'ring-1 ring-slate-200/50',
                        'iconColor'     => 'text-slate-600',
                        'badgeBg'       => 'bg-slate-50',
                        'badgeBorder'   => 'border border-slate-200/60',
                        'badgeText'     => 'text-slate-700',
                    ];
                    $freqCfg = $frequencyLabels[$schedule->frequency] ?? [
                        'label' => $schedule->frequency,
                        'icon'  => 'fa-redo',
                    ];
                @endphp

                <div class="p-3.5 sm:p-4 space-y-3">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl
                                    {{ $typeCfg['iconBg'] }} {{ $typeCfg['iconRing'] }}
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-calendar-check {{ $typeCfg['iconColor'] }} text-sm"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm line-clamp-2 leading-tight tracking-tight">
                                {{ $schedule->report_name }}
                            </p>
                            @if($schedule->scheduled_time ?? null)
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1 tabular-nums">
                                <i class="far fa-clock text-[9px]"></i>
                                {{ $schedule->scheduled_time }}
                            </p>
                            @endif
                        </div>

                        @if($schedule->is_active)
                        <span class="shrink-0 inline-flex items-center gap-1
                                     px-2 py-0.5 bg-emerald-100 text-emerald-700
                                     rounded-full text-[9px] sm:text-[10px] font-bold">
                            <span class="relative flex w-1.5 h-1.5">
                                <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-500 opacity-75 animate-ping"></span>
                                <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-emerald-500"></span>
                            </span>
                            <span>نشط</span>
                        </span>
                        @else
                        <span class="shrink-0 inline-flex items-center gap-1
                                     px-2 py-0.5 bg-slate-100 text-slate-600
                                     rounded-full text-[9px] sm:text-[10px] font-bold">
                            <i class="fas fa-pause text-[8px]"></i>
                            <span>معطّل</span>
                        </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5 {{ $typeCfg['badgeBg'] }} {{ $typeCfg['badgeBorder'] }} {{ $typeCfg['badgeText'] }}
                                     rounded-md text-[9px] sm:text-[10px] font-bold">
                            <i class="fas {{ $typeCfg['icon'] }} text-[8px]"></i>
                            <span>{{ $typeCfg['label'] }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5 bg-slate-100 border border-slate-200/70
                                     text-slate-700 rounded-md text-[9px] sm:text-[10px] font-bold">
                            <i class="fas {{ $freqCfg['icon'] }} text-[8px]"></i>
                            <span>{{ $freqCfg['label'] }}</span>
                        </span>
                    </div>

                    <form action="{{ route('reports.schedules.destroy', $schedule) }}"
                          method="POST"
                          onsubmit="return confirm('هل أنت متأكد من حذف هذا الجدول؟')"
                          class="w-full">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="group/btn flex items-center justify-center gap-2
                                       w-full min-h-[44px]
                                       bg-red-50 hover:bg-red-100 text-red-700
                                       border border-red-100 hover:border-red-200
                                       font-bold text-xs sm:text-sm rounded-xl
                                       active:scale-95 transition-all duration-200">
                            <i class="fas fa-trash text-xs group-hover/btn:scale-110 transition-transform duration-200"></i>
                            <span>حذف الجدول</span>
                        </button>
                    </form>
                </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            @if(method_exists($schedules, 'hasPages') && $schedules->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $schedules->withQueryString()->links() }}
            </div>
            @endif
        </div>

        @else
        {{-- 5. EMPTY STATE --}}
        <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl
                    border border-slate-200/70 shadow-sm p-8 sm:p-12 md:p-16 text-center">
            <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>

            <div class="relative">
                <div class="relative inline-block mb-5 sm:mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28
                                rounded-3xl bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-2xl shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-calendar-plus text-white text-3xl sm:text-4xl md:text-5xl"></i>
                    </div>
                </div>

                <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                    لا توجد جداول
                </h3>
                <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                    لم تقم بجدولة أي تقارير بعد. ابدأ بإنشاء جدولك الأول لتلقي التقارير تلقائياً.
                </p>

                <a href="{{ route('reports.schedules.create') }}"
                   class="group inline-flex items-center gap-2
                          px-5 sm:px-6 py-3 min-h-[48px]
                          bg-gradient-to-l from-indigo-600 to-purple-600
                          hover:from-indigo-700 hover:to-purple-700
                          text-white font-bold text-xs sm:text-sm rounded-xl
                          shadow-lg shadow-indigo-500/30
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-plus text-sm group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>جدولة تقرير جديد</span>
                </a>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection