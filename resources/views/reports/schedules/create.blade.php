{{-- resources/views/reports/schedules/create.blade.php --}}
@extends('layouts.app')
@section('title', 'جدولة تقرير جديد')

@php
    /* ═══════════════════════════════════════════════════════════════
       ✅ أنواع التقارير — كلاسات كاملة للـ peer-checked
    ═══════════════════════════════════════════════════════════════ */
    $reportTypes = [
        'sales' => [
            'label'             => 'المبيعات',
            'icon'              => 'fa-chart-line',
            'desc'              => 'تقارير المبيعات والإيرادات',
            'iconBg'            => 'bg-gradient-to-br from-indigo-500 to-indigo-600',
            'iconShadow'        => 'shadow-md shadow-indigo-500/30',
            'hoverBorder'       => 'hover:border-indigo-300',
            'hoverBg'           => 'hover:bg-indigo-50/30',
            'peerBorder'        => 'peer-checked:border-indigo-500',
            'peerBg'            => 'peer-checked:bg-indigo-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-indigo-500/10',
        ],
        'financial' => [
            'label'             => 'مالي',
            'icon'              => 'fa-coins',
            'desc'              => 'العمولات والمستردات والمدفوعات',
            'iconBg'            => 'bg-gradient-to-br from-emerald-500 to-emerald-600',
            'iconShadow'        => 'shadow-md shadow-emerald-500/30',
            'hoverBorder'       => 'hover:border-emerald-300',
            'hoverBg'           => 'hover:bg-emerald-50/30',
            'peerBorder'        => 'peer-checked:border-emerald-500',
            'peerBg'            => 'peer-checked:bg-emerald-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-emerald-500/10',
        ],
        'products' => [
            'label'             => 'المنتجات',
            'icon'              => 'fa-box',
            'desc'              => 'أداء المنتجات الأكثر مبيعاً',
            'iconBg'            => 'bg-gradient-to-br from-violet-500 to-violet-600',
            'iconShadow'        => 'shadow-md shadow-violet-500/30',
            'hoverBorder'       => 'hover:border-violet-300',
            'hoverBg'           => 'hover:bg-violet-50/30',
            'peerBorder'        => 'peer-checked:border-violet-500',
            'peerBg'            => 'peer-checked:bg-violet-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-violet-500/10',
        ],
        'customers' => [
            'label'             => 'العملاء',
            'icon'              => 'fa-users',
            'desc'              => 'تحليل العملاء والنشاط',
            'iconBg'            => 'bg-gradient-to-br from-cyan-500 to-cyan-600',
            'iconShadow'        => 'shadow-md shadow-cyan-500/30',
            'hoverBorder'       => 'hover:border-cyan-300',
            'hoverBg'           => 'hover:bg-cyan-50/30',
            'peerBorder'        => 'peer-checked:border-cyan-500',
            'peerBg'            => 'peer-checked:bg-cyan-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-cyan-500/10',
        ],
    ];

    /* ✅ التكرارات — كلاسات كاملة */
    $frequencies = [
        'daily' => [
            'label'             => 'يومي',
            'icon'              => 'fa-sun',
            'desc'              => 'كل يوم',
            'iconBg'            => 'bg-gradient-to-br from-amber-500 to-amber-600',
            'iconShadow'        => 'shadow-md shadow-amber-500/30',
            'hoverBorder'       => 'hover:border-amber-300',
            'hoverBg'           => 'hover:bg-amber-50/30',
            'peerBorder'        => 'peer-checked:border-amber-500',
            'peerBg'            => 'peer-checked:bg-amber-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-amber-500/10',
        ],
        'weekly' => [
            'label'             => 'أسبوعي',
            'icon'              => 'fa-calendar-week',
            'desc'              => 'كل أسبوع',
            'iconBg'            => 'bg-gradient-to-br from-indigo-500 to-indigo-600',
            'iconShadow'        => 'shadow-md shadow-indigo-500/30',
            'hoverBorder'       => 'hover:border-indigo-300',
            'hoverBg'           => 'hover:bg-indigo-50/30',
            'peerBorder'        => 'peer-checked:border-indigo-500',
            'peerBg'            => 'peer-checked:bg-indigo-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-indigo-500/10',
        ],
        'monthly' => [
            'label'             => 'شهري',
            'icon'              => 'fa-calendar-alt',
            'desc'              => 'كل شهر',
            'iconBg'            => 'bg-gradient-to-br from-violet-500 to-violet-600',
            'iconShadow'        => 'shadow-md shadow-violet-500/30',
            'hoverBorder'       => 'hover:border-violet-300',
            'hoverBg'           => 'hover:bg-violet-50/30',
            'peerBorder'        => 'peer-checked:border-violet-500',
            'peerBg'            => 'peer-checked:bg-violet-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-violet-500/10',
        ],
        'quarterly' => [
            'label'             => 'ربع سنوي',
            'icon'              => 'fa-calendar',
            'desc'              => 'كل 3 أشهر',
            'iconBg'            => 'bg-gradient-to-br from-emerald-500 to-emerald-600',
            'iconShadow'        => 'shadow-md shadow-emerald-500/30',
            'hoverBorder'       => 'hover:border-emerald-300',
            'hoverBg'           => 'hover:bg-emerald-50/30',
            'peerBorder'        => 'peer-checked:border-emerald-500',
            'peerBg'            => 'peer-checked:bg-emerald-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-emerald-500/10',
        ],
    ];

    /* ✅ صيغ الإخراج — كلاسات كاملة */
    $formats = [
        'pdf' => [
            'label'             => 'PDF',
            'icon'              => 'fa-file-pdf',
            'iconBg'            => 'bg-gradient-to-br from-rose-500 to-rose-600',
            'iconShadow'        => 'shadow-md shadow-rose-500/30',
            'hoverBorder'       => 'hover:border-rose-300',
            'hoverBg'           => 'hover:bg-rose-50/30',
            'peerBorder'        => 'peer-checked:border-rose-500',
            'peerBg'            => 'peer-checked:bg-rose-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-rose-500/10',
        ],
        'excel' => [
            'label'             => 'Excel',
            'icon'              => 'fa-file-excel',
            'iconBg'            => 'bg-gradient-to-br from-emerald-500 to-emerald-600',
            'iconShadow'        => 'shadow-md shadow-emerald-500/30',
            'hoverBorder'       => 'hover:border-emerald-300',
            'hoverBg'           => 'hover:bg-emerald-50/30',
            'peerBorder'        => 'peer-checked:border-emerald-500',
            'peerBg'            => 'peer-checked:bg-emerald-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-emerald-500/10',
        ],
        'csv' => [
            'label'             => 'CSV',
            'icon'              => 'fa-file-csv',
            'iconBg'            => 'bg-gradient-to-br from-slate-500 to-slate-600',
            'iconShadow'        => 'shadow-md shadow-slate-500/30',
            'hoverBorder'       => 'hover:border-slate-300',
            'hoverBg'           => 'hover:bg-slate-50/30',
            'peerBorder'        => 'peer-checked:border-slate-500',
            'peerBg'            => 'peer-checked:bg-slate-50/70',
            'peerShadow'        => 'peer-checked:shadow-md peer-checked:shadow-slate-500/10',
        ],
    ];

    /* القيم الافتراضية */
    $defaults = [
        'report_name'    => old('report_name', ''),
        'report_type'    => old('report_type', 'sales'),
        'frequency'      => old('frequency', 'weekly'),
        'scheduled_time' => old('scheduled_time', '09:00'),
        'output_format'  => old('output_format', 'pdf'),
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- 1. HEADER --}}
        <div class="space-y-3 sm:space-y-4">
            <a href="{{ url()->previous() }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>رجوع</span>
            </a>

            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-calendar-plus text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        جدولة تقرير جديد
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-clock text-slate-400 text-[10px]"></i>
                        <span>تقرير تلقائي حسب الجدول الزمني المُحدد</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- 2. VALIDATION ERRORS --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-red-50 to-rose-50
                    border border-red-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-red-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-red-900 text-xs sm:text-sm mb-1">يرجى تصحيح الأخطاء التالية</p>
                    <ul class="space-y-1 text-[11px] sm:text-xs text-red-800">
                        @foreach($errors->all() as $error)
                        <li class="flex items-start gap-2">
                            <span class="w-1 h-1 rounded-full bg-red-500 mt-1.5 shrink-0"></span>
                            <span>{{ $error }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- 3. FORM --}}
        <form action="{{ route('reports.schedules.store') }}" method="POST" class="space-y-4 sm:space-y-6">
            @csrf

            {{-- Section 1: Report Info --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                <div class="flex items-center gap-2.5 mb-5 sm:mb-6">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-info-circle text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">معلومات التقرير</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">الاسم والنوع</p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- Report Name --}}
                    <div>
                        <label for="report_name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-tag text-indigo-500 text-[10px] me-1"></i>
                            اسم التقرير <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="text" id="report_name" name="report_name"
                                   value="{{ $defaults['report_name'] }}"
                                   placeholder="مثال: تقرير المبيعات الأسبوعي"
                                   maxlength="100" required
                                   class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                          text-xs sm:text-sm
                                          border-2 border-slate-200 rounded-xl bg-slate-50
                                          focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white
                                          transition-all duration-200">
                            <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                <i class="fas fa-pen text-slate-400 text-xs"></i>
                            </div>
                        </div>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 flex items-center gap-1">
                            <i class="fas fa-lightbulb text-amber-400 text-[9px]"></i>
                            اختر اسماً واضحاً يساعدك في التعرف على التقرير لاحقاً
                        </p>
                    </div>

                    {{-- Report Type --}}
                    <div>
                        <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-layer-group text-indigo-500 text-[10px] me-1"></i>
                            نوع التقرير <span class="text-red-500">*</span>
                        </label>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
                            @foreach($reportTypes as $key => $type)
                            <label class="cursor-pointer">
                                <input type="radio" name="report_type" value="{{ $key }}"
                                       {{ $defaults['report_type'] === $key ? 'checked' : '' }}
                                       required class="peer sr-only">

                                <div class="group p-3 sm:p-3.5 min-h-[88px]
                                            border-2 border-slate-200 rounded-xl
                                            bg-white
                                            transition-all duration-200
                                            flex flex-col items-center text-center gap-1.5
                                            {{ $type['hoverBorder'] }} {{ $type['hoverBg'] }}
                                            {{ $type['peerBorder'] }} {{ $type['peerBg'] }} {{ $type['peerShadow'] }}">

                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg
                                                {{ $type['iconBg'] }} {{ $type['iconShadow'] }}
                                                flex items-center justify-center shrink-0
                                                group-hover:scale-105 transition-transform duration-300">
                                        <i class="fas {{ $type['icon'] }} text-white text-xs sm:text-sm"></i>
                                    </div>

                                    <div class="min-w-0 w-full">
                                        <p class="font-bold text-slate-900 text-[11px] sm:text-xs truncate">
                                            {{ $type['label'] }}
                                        </p>
                                        <p class="text-[9px] sm:text-[10px] text-slate-500 mt-0.5 line-clamp-2 leading-tight">
                                            {{ $type['desc'] }}
                                        </p>
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Schedule --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                <div class="flex items-center gap-2.5 mb-5 sm:mb-6">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-clock text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الجدول الزمني</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">التكرار والوقت</p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- Frequency --}}
                    <div>
                        <label class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-redo text-violet-500 text-[10px] me-1"></i>
                            التكرار <span class="text-red-500">*</span>
                        </label>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
                            @foreach($frequencies as $key => $freq)
                            <label class="cursor-pointer">
                                <input type="radio" name="frequency" value="{{ $key }}"
                                       {{ $defaults['frequency'] === $key ? 'checked' : '' }}
                                       required class="peer sr-only">

                                <div class="group p-3 sm:p-3.5 min-h-[80px]
                                            border-2 border-slate-200 rounded-xl bg-white
                                            transition-all duration-200
                                            flex flex-col items-center text-center gap-1.5
                                            {{ $freq['hoverBorder'] }} {{ $freq['hoverBg'] }}
                                            {{ $freq['peerBorder'] }} {{ $freq['peerBg'] }} {{ $freq['peerShadow'] }}">

                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg
                                                {{ $freq['iconBg'] }} {{ $freq['iconShadow'] }}
                                                flex items-center justify-center shrink-0
                                                group-hover:scale-105 transition-transform duration-300">
                                        <i class="fas {{ $freq['icon'] }} text-white text-xs sm:text-sm"></i>
                                    </div>

                                    <div class="min-w-0 w-full">
                                        <p class="font-bold text-slate-900 text-[11px] sm:text-xs truncate">
                                            {{ $freq['label'] }}
                                        </p>
                                        <p class="text-[9px] sm:text-[10px] text-slate-500 mt-0.5 truncate">
                                            {{ $freq['desc'] }}
                                        </p>
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Scheduled Time --}}
                    <div>
                        <label for="scheduled_time" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-hourglass-half text-violet-500 text-[10px] me-1"></i>
                            وقت التنفيذ <span class="text-red-500">*</span>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="relative">
                                <input type="time" id="scheduled_time" name="scheduled_time"
                                       value="{{ $defaults['scheduled_time'] }}"
                                       required dir="ltr"
                                       class="w-full px-3 sm:px-4 py-3 min-h-[48px]
                                              text-sm sm:text-base font-mono text-center
                                              border-2 border-slate-200 rounded-xl bg-slate-50
                                              focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 focus:bg-white
                                              transition-all duration-200 tabular-nums">
                            </div>

                            <div class="flex items-center gap-2">
                                @foreach(['08:00' => 'صباحاً', '12:00' => 'ظهراً', '18:00' => 'مساءً'] as $time => $label)
                                <button type="button"
                                        onclick="document.getElementById('scheduled_time').value = '{{ $time }}'"
                                        class="group flex-1 inline-flex flex-col items-center justify-center gap-1
                                               min-h-[48px] px-3
                                               bg-slate-50 hover:bg-violet-50
                                               border-2 border-slate-200 hover:border-violet-300
                                               text-slate-700 hover:text-violet-700
                                               font-bold text-[10px] sm:text-[11px] rounded-xl
                                               active:scale-95 transition-all duration-200">
                                    <span class="font-mono tabular-nums" dir="ltr">{{ $time }}</span>
                                    <span class="text-[9px] opacity-75">{{ $label }}</span>
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-slate-400 text-[9px]"></i>
                            الوقت بتوقيت {{ config('app.timezone', 'Asia/Riyadh') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Section 3: Output --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                <div class="flex items-center gap-2.5 mb-5 sm:mb-6">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-file-export text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">صيغة الإخراج</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">نوع الملف الناتج</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-3">
                    @foreach($formats as $key => $format)
                    <label class="cursor-pointer">
                        <input type="radio" name="output_format" value="{{ $key }}"
                               {{ $defaults['output_format'] === $key ? 'checked' : '' }}
                               required class="peer sr-only">

                        <div class="group p-3.5 sm:p-4 min-h-[72px]
                                    border-2 border-slate-200 rounded-xl bg-white
                                    transition-all duration-200 flex items-center gap-3
                                    {{ $format['hoverBorder'] }} {{ $format['hoverBg'] }}
                                    {{ $format['peerBorder'] }} {{ $format['peerBg'] }} {{ $format['peerShadow'] }}">

                            <div class="w-10 h-10 rounded-xl
                                        {{ $format['iconBg'] }} {{ $format['iconShadow'] }}
                                        flex items-center justify-center shrink-0
                                        group-hover:scale-105 transition-transform duration-300">
                                <i class="fas {{ $format['icon'] }} text-white text-base"></i>
                            </div>

                            <p class="font-bold text-slate-900 text-sm sm:text-base">{{ $format['label'] }}</p>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

            {{-- Actions --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6
                        flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2.5 text-[11px] sm:text-xs text-slate-500">
                    <i class="fas fa-shield-halved text-emerald-500 text-sm"></i>
                    <span>سيتم إنشاء التقرير تلقائياً وإرساله إليك</span>
                </div>

                <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                    <a href="{{ url()->previous() }}"
                       class="group inline-flex items-center justify-center gap-2
                              min-h-[48px] px-4 sm:px-5
                              bg-white hover:bg-slate-50
                              border-2 border-slate-200 hover:border-slate-300
                              text-slate-700 font-bold text-xs sm:text-sm rounded-xl
                              active:scale-95 transition-all duration-200">
                        <i class="fas fa-times text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                        <span>إلغاء</span>
                    </a>

                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[48px] px-6
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white font-bold text-xs sm:text-sm rounded-xl
                                   shadow-lg shadow-indigo-500/30
                                   hover:shadow-xl hover:shadow-indigo-500/40 hover:-translate-y-0.5
                                   active:scale-95 transition-all duration-300">
                        <i class="fas fa-save text-xs group-hover:scale-110 transition-transform duration-300"></i>
                        <span>حفظ التقرير</span>
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>
@endsection