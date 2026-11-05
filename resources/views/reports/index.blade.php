{{-- resources/views/reports/index.blade.php --}}
@extends('layouts.app')
@section('title', 'التقارير')

@php
    /* ═══════════════════════════════════════════════════════════════
       ✅ أنواع التقارير — كلاسات كاملة
    ═══════════════════════════════════════════════════════════════ */
    $reportTypes = [
        'sales' => [
            'label'          => 'المبيعات',
            'icon'           => 'fa-chart-line',
            'iconBg'         => 'bg-gradient-to-br from-indigo-500 to-indigo-600',
            'iconShadow'     => 'shadow-md shadow-indigo-500/30',
            'hoverBorder'    => 'hover:border-indigo-300',
            'hoverBg'        => 'hover:bg-indigo-50/30',
            'peerBorder'     => 'peer-checked:border-indigo-500',
            'peerBg'         => 'peer-checked:bg-indigo-50/70',
            'peerShadow'     => 'peer-checked:shadow-md peer-checked:shadow-indigo-500/10',
        ],
        'financial' => [
            'label'          => 'مالي',
            'icon'           => 'fa-coins',
            'iconBg'         => 'bg-gradient-to-br from-emerald-500 to-emerald-600',
            'iconShadow'     => 'shadow-md shadow-emerald-500/30',
            'hoverBorder'    => 'hover:border-emerald-300',
            'hoverBg'        => 'hover:bg-emerald-50/30',
            'peerBorder'     => 'peer-checked:border-emerald-500',
            'peerBg'         => 'peer-checked:bg-emerald-50/70',
            'peerShadow'     => 'peer-checked:shadow-md peer-checked:shadow-emerald-500/10',
        ],
        'products' => [
            'label'          => 'المنتجات',
            'icon'           => 'fa-box',
            'iconBg'         => 'bg-gradient-to-br from-violet-500 to-violet-600',
            'iconShadow'     => 'shadow-md shadow-violet-500/30',
            'hoverBorder'    => 'hover:border-violet-300',
            'hoverBg'        => 'hover:bg-violet-50/30',
            'peerBorder'     => 'peer-checked:border-violet-500',
            'peerBg'         => 'peer-checked:bg-violet-50/70',
            'peerShadow'     => 'peer-checked:shadow-md peer-checked:shadow-violet-500/10',
        ],
        'customers' => [
            'label'          => 'العملاء',
            'icon'           => 'fa-users',
            'iconBg'         => 'bg-gradient-to-br from-cyan-500 to-cyan-600',
            'iconShadow'     => 'shadow-md shadow-cyan-500/30',
            'hoverBorder'    => 'hover:border-cyan-300',
            'hoverBg'        => 'hover:bg-cyan-50/30',
            'peerBorder'     => 'peer-checked:border-cyan-500',
            'peerBg'         => 'peer-checked:bg-cyan-50/70',
            'peerShadow'     => 'peer-checked:shadow-md peer-checked:shadow-cyan-500/10',
        ],
    ];

    $currentType = $reportTypes[$reportType] ?? $reportTypes['sales'];
    $hasFilters = request()->hasAny(['type', 'date_from', 'date_to']);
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
                        <i class="fas fa-chart-pie text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        التقارير
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas {{ $currentType['icon'] }} text-slate-400 text-[10px]"></i>
                        <span>تقرير {{ $currentType['label'] }}</span>
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums">{{ $dateFrom }} → {{ $dateTo }}</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- 2. FILTERS --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                    <i class="fas fa-sliders-h text-indigo-600 text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">إعدادات التقرير</h2>
                @if($hasFilters)
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse"></span>
                @endif
            </div>

            <form method="GET" class="space-y-4">

                {{-- Report Type Tabs --}}
                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-2">
                        <i class="fas fa-tag text-slate-400 text-[10px] me-1"></i>
                        نوع التقرير
                    </label>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
                        @foreach($reportTypes as $key => $type)
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="{{ $key }}"
                                   {{ $reportType === $key ? 'checked' : '' }}
                                   class="peer sr-only">

                            <div class="group p-3 sm:p-3.5 min-h-[64px]
                                        border-2 border-slate-200 rounded-xl bg-white
                                        transition-all duration-200
                                        flex items-center gap-2.5
                                        {{ $type['hoverBorder'] }} {{ $type['hoverBg'] }}
                                        {{ $type['peerBorder'] }} {{ $type['peerBg'] }} {{ $type['peerShadow'] }}">

                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg
                                            {{ $type['iconBg'] }} {{ $type['iconShadow'] }}
                                            flex items-center justify-center shrink-0
                                            group-hover:scale-105 transition-transform duration-300">
                                    <i class="fas {{ $type['icon'] }} text-white text-xs sm:text-sm"></i>
                                </div>

                                <span class="font-bold text-slate-900 text-[11px] sm:text-xs md:text-sm truncate">
                                    {{ $type['label'] }}
                                </span>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Date Range --}}
                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-2">
                        <i class="far fa-calendar text-slate-400 text-[10px] me-1"></i>
                        الفترة الزمنية
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <span class="block text-[10px] text-slate-500 mb-1.5">من تاريخ</span>
                            <input type="date" name="date_from" value="{{ $dateFrom }}"
                                   class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                          text-xs sm:text-sm
                                          border border-slate-200 rounded-xl bg-slate-50
                                          focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                          transition-all duration-200 tabular-nums">
                        </div>
                        <div>
                            <span class="block text-[10px] text-slate-500 mb-1.5">إلى تاريخ</span>
                            <input type="date" name="date_to" value="{{ $dateTo }}"
                                   class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                          text-xs sm:text-sm
                                          border border-slate-200 rounded-xl bg-slate-50
                                          focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                          transition-all duration-200 tabular-nums">
                        </div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex flex-wrap gap-2 pt-4 border-t border-slate-100">
                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[44px] px-4 sm:px-5
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white font-bold text-xs sm:text-sm rounded-xl
                                   shadow-md shadow-indigo-500/30 hover:shadow-lg
                                   active:scale-95 transition-all duration-200">
                        <i class="fas fa-eye text-xs group-hover:scale-110 transition-transform duration-300"></i>
                        <span>عرض التقرير</span>
                    </button>

                    <a href="{{ route('reports.export', request()->query()) }}"
                       class="group inline-flex items-center justify-center gap-2
                              min-h-[44px] px-4 sm:px-5
                              bg-slate-900 hover:bg-slate-800 text-white
                              font-bold text-xs sm:text-sm rounded-xl
                              shadow-md shadow-slate-900/20
                              hover:shadow-lg hover:-translate-y-0.5
                              active:scale-95 transition-all duration-200">
                        <i class="fas fa-file-csv text-xs group-hover:scale-110 transition-transform duration-300"></i>
                        <span>تصدير CSV</span>
                    </a>

                    <a href="{{ route('reports.export.pdf', request()->query()) }}"
                       class="group inline-flex items-center justify-center gap-2
                              min-h-[44px] px-4 sm:px-5
                              bg-gradient-to-l from-red-600 to-rose-600
                              hover:from-red-700 hover:to-rose-700
                              text-white font-bold text-xs sm:text-sm rounded-xl
                              shadow-md shadow-red-500/30
                              hover:shadow-lg hover:-translate-y-0.5
                              active:scale-95 transition-all duration-200">
                        <i class="fas fa-file-pdf text-xs group-hover:scale-110 transition-transform duration-300"></i>
                        <span>تصدير PDF</span>
                    </a>
                </div>
            </form>
        </div>

        {{-- 3. REPORT CONTENT --}}
        <div>
            @if($reportType === 'sales')
                @include('reports.partials.sales', ['sales' => $sales, 'summary' => $summary])
            @elseif($reportType === 'financial')
                @include('reports.partials.financial', ['commissions' => $commissions, 'refunds' => $refunds, 'payments' => $payments])
            @elseif($reportType === 'products')
                @include('reports.partials.products', ['topProducts' => $topProducts])
            @elseif($reportType === 'customers')
                @include('reports.partials.customers', ['newCustomers' => $newCustomers, 'topCustomers' => $topCustomers])
            @endif
        </div>

    </div>
</div>
@endsection