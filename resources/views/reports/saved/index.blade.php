{{-- resources/views/reports/saved/index.blade.php --}}
@extends('layouts.app')
@section('title', 'التقارير المحفوظة')

@php
    /* ═══════════════════════════════════════════════════════════════
       ✅ تسميات وأنواع التقارير — كلاسات كاملة (إصلاح build)
    ═══════════════════════════════════════════════════════════════ */
    $reportTypeLabels = [
        'sales' => [
            'label'         => 'المبيعات',
            'icon'          => 'fa-chart-line',
            'fileIconBg'    => 'bg-gradient-to-br from-indigo-50 to-indigo-100',
            'fileIconRing'  => 'ring-1 ring-indigo-200/50',
            'fileIconColor' => 'text-indigo-600',
            'badgeBg'       => 'bg-indigo-50',
            'badgeBorder'   => 'border border-indigo-200/60',
            'badgeText'     => 'text-indigo-700',
        ],
        'financial' => [
            'label'         => 'مالي',
            'icon'          => 'fa-coins',
            'fileIconBg'    => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
            'fileIconRing'  => 'ring-1 ring-emerald-200/50',
            'fileIconColor' => 'text-emerald-600',
            'badgeBg'       => 'bg-emerald-50',
            'badgeBorder'   => 'border border-emerald-200/60',
            'badgeText'     => 'text-emerald-700',
        ],
        'products' => [
            'label'         => 'المنتجات',
            'icon'          => 'fa-box',
            'fileIconBg'    => 'bg-gradient-to-br from-violet-50 to-violet-100',
            'fileIconRing'  => 'ring-1 ring-violet-200/50',
            'fileIconColor' => 'text-violet-600',
            'badgeBg'       => 'bg-violet-50',
            'badgeBorder'   => 'border border-violet-200/60',
            'badgeText'     => 'text-violet-700',
        ],
        'customers' => [
            'label'         => 'العملاء',
            'icon'          => 'fa-users',
            'fileIconBg'    => 'bg-gradient-to-br from-cyan-50 to-cyan-100',
            'fileIconRing'  => 'ring-1 ring-cyan-200/50',
            'fileIconColor' => 'text-cyan-600',
            'badgeBg'       => 'bg-cyan-50',
            'badgeBorder'   => 'border border-cyan-200/60',
            'badgeText'     => 'text-cyan-700',
        ],
        'inventory' => [
            'label'         => 'المخزون',
            'icon'          => 'fa-cubes',
            'fileIconBg'    => 'bg-gradient-to-br from-amber-50 to-amber-100',
            'fileIconRing'  => 'ring-1 ring-amber-200/50',
            'fileIconColor' => 'text-amber-600',
            'badgeBg'       => 'bg-amber-50',
            'badgeBorder'   => 'border border-amber-200/60',
            'badgeText'     => 'text-amber-700',
        ],
        'delivery' => [
            'label'         => 'التوصيل',
            'icon'          => 'fa-motorcycle',
            'fileIconBg'    => 'bg-gradient-to-br from-rose-50 to-rose-100',
            'fileIconRing'  => 'ring-1 ring-rose-200/50',
            'fileIconColor' => 'text-rose-600',
            'badgeBg'       => 'bg-rose-50',
            'badgeBorder'   => 'border border-rose-200/60',
            'badgeText'     => 'text-rose-700',
        ],
    ];

    /* ✅ الحالات — كلاسات كاملة */
    $statusConfig = [
        'completed' => [
            'label'  => 'جاهز',
            'bg'     => 'bg-emerald-100',
            'text'   => 'text-emerald-700',
            'dotBg'  => 'bg-emerald-500',
            'pulse'  => false,
        ],
        'ready' => [
            'label'  => 'جاهز',
            'bg'     => 'bg-emerald-100',
            'text'   => 'text-emerald-700',
            'dotBg'  => 'bg-emerald-500',
            'pulse'  => false,
        ],
        'processing' => [
            'label'  => 'قيد المعالجة',
            'bg'     => 'bg-amber-100',
            'text'   => 'text-amber-700',
            'dotBg'  => 'bg-amber-500',
            'pulse'  => true,
        ],
        'pending' => [
            'label'  => 'في الانتظار',
            'bg'     => 'bg-amber-100',
            'text'   => 'text-amber-700',
            'dotBg'  => 'bg-amber-500',
            'pulse'  => true,
        ],
        'failed' => [
            'label'  => 'فشل',
            'bg'     => 'bg-rose-100',
            'text'   => 'text-rose-700',
            'dotBg'  => 'bg-rose-500',
            'pulse'  => false,
        ],
        'expired' => [
            'label'  => 'منتهي',
            'bg'     => 'bg-slate-100',
            'text'   => 'text-slate-700',
            'dotBg'  => 'bg-slate-500',
            'pulse'  => false,
        ],
    ];

    /* الإحصائيات */
    $reportsCollection = collect($reports);
    $totalCount     = method_exists($reportsCollection, 'total') ? $reports->total() : $reportsCollection->count();
    $readyCount     = $reportsCollection->filter(fn($r) => in_array($r->status, ['completed', 'ready']))->count();
    $processingCount= $reportsCollection->filter(fn($r) => in_array($r->status, ['processing', 'pending']))->count();
    $failedCount    = $reportsCollection->filter(fn($r) => in_array($r->status, ['failed', 'expired']))->count();

    /* ✅ بطاقات الإحصاء — كلاسات كاملة */
    $stats = [
        [
            'label'          => 'الإجمالي',
            'value'          => $totalCount,
            'icon'           => 'fa-file-alt',
            'iconBg'         => 'bg-gradient-to-br from-indigo-50 to-indigo-100',
            'iconRing'       => 'ring-1 ring-indigo-200/50',
            'iconColor'      => 'text-indigo-600',
            'hoverIconRing'  => 'group-hover:ring-indigo-300',
            'textColor'      => 'text-indigo-600',
            'hoverBorder'    => 'hover:border-indigo-300',
            'hoverShadow'    => 'hover:shadow-lg hover:shadow-indigo-500/5',
        ],
        [
            'label'          => 'جاهزة',
            'value'          => $readyCount,
            'icon'           => 'fa-check-circle',
            'iconBg'         => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
            'iconRing'       => 'ring-1 ring-emerald-200/50',
            'iconColor'      => 'text-emerald-600',
            'hoverIconRing'  => 'group-hover:ring-emerald-300',
            'textColor'      => 'text-emerald-600',
            'hoverBorder'    => 'hover:border-emerald-300',
            'hoverShadow'    => 'hover:shadow-lg hover:shadow-emerald-500/5',
        ],
        [
            'label'          => 'قيد المعالجة',
            'value'          => $processingCount,
            'icon'           => 'fa-spinner',
            'iconBg'         => 'bg-gradient-to-br from-amber-50 to-amber-100',
            'iconRing'       => 'ring-1 ring-amber-200/50',
            'iconColor'      => 'text-amber-600',
            'hoverIconRing'  => 'group-hover:ring-amber-300',
            'textColor'      => 'text-amber-600',
            'hoverBorder'    => 'hover:border-amber-300',
            'hoverShadow'    => 'hover:shadow-lg hover:shadow-amber-500/5',
        ],
        [
            'label'          => 'فاشلة/منتهية',
            'value'          => $failedCount,
            'icon'           => 'fa-times-circle',
            'iconBg'         => 'bg-gradient-to-br from-rose-50 to-rose-100',
            'iconRing'       => 'ring-1 ring-rose-200/50',
            'iconColor'      => 'text-rose-600',
            'hoverIconRing'  => 'group-hover:ring-rose-300',
            'textColor'      => 'text-rose-600',
            'hoverBorder'    => 'hover:border-rose-300',
            'hoverShadow'    => 'hover:shadow-lg hover:shadow-rose-500/5',
        ],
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
                        <i class="fas fa-folder-open text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        التقارير المحفوظة
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-history text-slate-400 text-[10px]"></i>
                        <span>سجل التقارير المُنشأة</span>
                        @if($totalCount > 0)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-medium text-slate-600">{{ $totalCount }} تقرير</span>
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('reports.index') }}"
               class="group shrink-0 inline-flex items-center justify-center gap-2
                      px-4 sm:px-5 min-h-[44px]
                      bg-gradient-to-l from-indigo-600 to-purple-600
                      hover:from-indigo-700 hover:to-purple-700
                      text-white font-bold text-xs sm:text-sm
                      rounded-xl shadow-md shadow-indigo-500/30
                      hover:shadow-lg hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                <span>تقرير جديد</span>
            </a>
        </div>

        {{-- 2. STATS --}}
        @if($totalCount > 0)
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 md:gap-4">

            {{-- Featured: Total --}}
            <div class="group relative overflow-hidden rounded-xl md:rounded-2xl
                        bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                        shadow-lg shadow-indigo-500/30 p-3 sm:p-4 md:p-5">
                <div class="absolute -top-12 -end-12 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
                <div class="absolute -bottom-12 -start-12 w-32 h-32 bg-purple-400/20 rounded-full blur-2xl"></div>
                <div class="absolute inset-0 opacity-[0.08]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 16px 16px;"></div>

                <div class="relative">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20 flex items-center justify-center shrink-0">
                            <i class="fas {{ $stats[0]['icon'] }} text-white text-xs"></i>
                        </div>
                    </div>
                    <p class="text-xl sm:text-2xl md:text-3xl font-bold text-white tabular-nums tracking-tight leading-none">
                        {{ number_format($stats[0]['value']) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] text-indigo-200 mt-1 truncate">
                        {{ $stats[0]['label'] }}
                    </p>
                </div>
            </div>

            {{-- Other stats --}}
            @foreach(array_slice($stats, 1) as $stat)
            <div class="group bg-white rounded-xl md:rounded-2xl
                        border border-slate-200/70 shadow-sm
                        {{ $stat['hoverBorder'] }} {{ $stat['hoverShadow'] }}
                        hover:-translate-y-0.5
                        p-3 sm:p-4 md:p-5 transition-all duration-300">
                <div class="flex items-start justify-between mb-2 sm:mb-3">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg
                                {{ $stat['iconBg'] }} {{ $stat['iconRing'] }}
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 {{ $stat['hoverIconRing'] }}
                                transition-all duration-300">
                        <i class="fas {{ $stat['icon'] }} {{ $stat['iconColor'] }} text-xs"></i>
                    </div>
                </div>
                <p class="text-xl sm:text-2xl md:text-3xl font-bold {{ $stat['textColor'] }}
                          tabular-nums tracking-tight leading-none truncate">
                    {{ number_format($stat['value']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1 truncate">
                    {{ $stat['label'] }}
                </p>
            </div>
            @endforeach
        </div>
        @endif

        {{-- 3. REPORTS LIST --}}
        @if($reports->count() > 0)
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
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">قائمة التقارير</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $reports->count() }} من {{ $totalCount }}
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
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">تنزيل</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($reports as $report)
                        @php
                            $typeCfg = $reportTypeLabels[$report->report_type] ?? [
                                'label'         => $report->report_type,
                                'icon'          => 'fa-file',
                                'fileIconBg'    => 'bg-gradient-to-br from-slate-50 to-slate-100',
                                'fileIconRing'  => 'ring-1 ring-slate-200/50',
                                'fileIconColor' => 'text-slate-600',
                                'badgeBg'       => 'bg-slate-50',
                                'badgeBorder'   => 'border border-slate-200/60',
                                'badgeText'     => 'text-slate-700',
                            ];
                            $statusCfg = $statusConfig[$report->status] ?? [
                                'label'  => $report->status,
                                'bg'     => 'bg-slate-100',
                                'text'   => 'text-slate-700',
                                'dotBg'  => 'bg-slate-500',
                                'pulse'  => false,
                            ];
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-lg
                                                {{ $typeCfg['fileIconBg'] }} {{ $typeCfg['fileIconRing'] }}
                                                flex items-center justify-center shrink-0
                                                group-hover:scale-105 transition-transform duration-300">
                                        <i class="fas fa-file-alt {{ $typeCfg['fileIconColor'] }} text-xs"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 text-sm truncate tracking-tight">{{ $report->name }}</p>
                                        @if($report->file_size ?? null)
                                        <p class="text-[10px] text-slate-500 mt-0.5 tabular-nums">
                                            {{ number_format($report->file_size / 1024, 1) }} KB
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
                                             px-2.5 py-1 {{ $statusCfg['bg'] }} {{ $statusCfg['text'] }}
                                             rounded-full text-[11px] font-bold whitespace-nowrap">
                                    <span class="relative flex w-1.5 h-1.5">
                                        @if($statusCfg['pulse'])
                                        <span class="absolute inline-flex w-full h-full rounded-full {{ $statusCfg['dotBg'] }} opacity-75 animate-ping"></span>
                                        @endif
                                        <span class="relative inline-flex rounded-full w-1.5 h-1.5 {{ $statusCfg['dotBg'] }}"></span>
                                    </span>
                                    <span>{{ $statusCfg['label'] }}</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($report->generated_at)
                                <div class="flex items-center gap-2 text-[11px] text-slate-600 tabular-nums">
                                    <i class="far fa-calendar text-slate-400 text-[10px]"></i>
                                    <span>{{ $report->generated_at->format('Y-m-d') }}</span>
                                </div>
                                <div class="text-[10px] text-slate-400 tabular-nums mt-0.5">
                                    {{ $report->generated_at->format('h:i A') }}
                                </div>
                                @else
                                <span class="text-slate-400 text-sm">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                @if($report->file_url)
                                <a href="{{ route('reports.saved.download', $report) }}"
                                   class="group/btn inline-flex items-center justify-center gap-1.5
                                          min-h-[40px] px-3
                                          bg-indigo-50 hover:bg-indigo-100
                                          text-indigo-700
                                          border border-indigo-100 hover:border-indigo-200
                                          font-bold text-[11px] rounded-lg
                                          active:scale-95 transition-all duration-200 whitespace-nowrap">
                                    <i class="fas fa-download text-[10px]
                                              group-hover/btn:translate-y-0.5 transition-transform duration-300"></i>
                                    <span>تنزيل</span>
                                </a>
                                @else
                                <span class="text-slate-400 text-sm">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @foreach($reports as $report)
                @php
                    $typeCfg = $reportTypeLabels[$report->report_type] ?? [
                        'label'         => $report->report_type,
                        'icon'          => 'fa-file',
                        'fileIconBg'    => 'bg-gradient-to-br from-slate-50 to-slate-100',
                        'fileIconRing'  => 'ring-1 ring-slate-200/50',
                        'fileIconColor' => 'text-slate-600',
                        'badgeBg'       => 'bg-slate-50',
                        'badgeBorder'   => 'border border-slate-200/60',
                        'badgeText'     => 'text-slate-700',
                    ];
                    $statusCfg = $statusConfig[$report->status] ?? [
                        'label'  => $report->status,
                        'bg'     => 'bg-slate-100',
                        'text'   => 'text-slate-700',
                        'dotBg'  => 'bg-slate-500',
                        'pulse'  => false,
                    ];
                @endphp

                <div class="p-3.5 sm:p-4 space-y-3">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 sm:w-12 sm:h-12
                                    rounded-xl {{ $typeCfg['fileIconBg'] }} {{ $typeCfg['fileIconRing'] }}
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-file-alt {{ $typeCfg['fileIconColor'] }} text-sm"></i>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm line-clamp-2 leading-tight tracking-tight">
                                {{ $report->name }}
                            </p>
                            @if($report->file_size ?? null)
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1 tabular-nums">
                                <i class="fas fa-hdd text-[9px]"></i>
                                {{ number_format($report->file_size / 1024, 1) }} KB
                            </p>
                            @endif
                        </div>

                        <span class="shrink-0 inline-flex items-center gap-1
                                     px-2 py-0.5 {{ $statusCfg['bg'] }} {{ $statusCfg['text'] }}
                                     rounded-full text-[9px] sm:text-[10px] font-bold">
                            <span class="relative flex w-1.5 h-1.5">
                                @if($statusCfg['pulse'])
                                <span class="absolute inline-flex w-full h-full rounded-full {{ $statusCfg['dotBg'] }} opacity-75 animate-ping"></span>
                                @endif
                                <span class="relative inline-flex rounded-full w-1.5 h-1.5 {{ $statusCfg['dotBg'] }}"></span>
                            </span>
                            <span>{{ $statusCfg['label'] }}</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5 {{ $typeCfg['badgeBg'] }} {{ $typeCfg['badgeBorder'] }} {{ $typeCfg['badgeText'] }}
                                     rounded-md text-[9px] sm:text-[10px] font-bold">
                            <i class="fas {{ $typeCfg['icon'] }} text-[8px]"></i>
                            <span>{{ $typeCfg['label'] }}</span>
                        </span>

                        @if($report->generated_at)
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5 bg-slate-100 border border-slate-200/70 text-slate-700
                                     rounded-md text-[9px] sm:text-[10px] font-medium tabular-nums">
                            <i class="far fa-calendar text-[8px]"></i>
                            <span>{{ $report->generated_at->format('Y-m-d') }}</span>
                        </span>
                        @endif
                    </div>

                    @if($report->file_url)
                    <a href="{{ route('reports.saved.download', $report) }}"
                       class="group/btn flex items-center justify-center gap-2
                              w-full min-h-[44px]
                              bg-indigo-50 hover:bg-indigo-100 text-indigo-700
                              border border-indigo-100 hover:border-indigo-200
                              font-bold text-xs sm:text-sm rounded-xl
                              active:scale-95 transition-all duration-200">
                        <i class="fas fa-download text-xs
                                  group-hover/btn:translate-y-0.5 transition-transform duration-300"></i>
                        <span>تنزيل التقرير</span>
                    </a>
                    @endif
                </div>
                @endforeach
            </div>

            {{-- Pagination --}}
            @if(method_exists($reports, 'hasPages') && $reports->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $reports->withQueryString()->links() }}
            </div>
            @endif
        </div>

        @else
        {{-- 4. EMPTY STATE --}}
        <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl
                    border border-slate-200/70 shadow-sm p-8 sm:p-12 md:p-16 text-center">
            <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>

            <div class="relative">
                <div class="relative inline-block mb-5 sm:mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28
                                rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-2xl shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-folder-open text-white text-3xl sm:text-4xl md:text-5xl"></i>
                    </div>
                </div>

                <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                    لا توجد تقارير محفوظة
                </h3>
                <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                    لم تقم بإنشاء أو حفظ أي تقارير بعد. ابدأ بإنشاء تقريرك الأول.
                </p>

                <a href="{{ route('reports.index') }}"
                   class="group inline-flex items-center gap-2
                          px-5 sm:px-6 py-3 min-h-[48px]
                          bg-gradient-to-l from-indigo-600 to-purple-600
                          hover:from-indigo-700 hover:to-purple-700
                          text-white font-bold text-xs sm:text-sm rounded-xl
                          shadow-lg shadow-indigo-500/30
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-plus text-sm group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إنشاء تقرير جديد</span>
                </a>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection