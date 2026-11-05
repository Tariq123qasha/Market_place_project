@extends('layouts.app')

@section('title', 'إحصائيات البنر - ' . $banner->title)

@php
    // ✅ استخدام $totals المُرسَل من الـ Controller (بدل $stats->sum)
    $totalImpressions = $totals->impressions ?? 0;
    $totalClicks      = $totals->clicks      ?? 0;
    $totalOrders      = $totals->orders      ?? 0;
    $totalRevenue     = $totals->revenue     ?? 0;

    $ctr = $banner->impressions_count > 0
        ? ($banner->clicks_count / $banner->impressions_count) * 100
        : 0;

    // ✅ $todayStat يأتي جاهزاً من الـ Controller
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- BREADCRUMB --}}
        <nav aria-label="مسار التنقل"
             class="flex items-center gap-1.5 sm:gap-2 text-[10px] sm:text-xs md:text-sm text-slate-500 flex-wrap">
            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center gap-1 hover:text-indigo-600 transition-colors duration-200 shrink-0">
                <i class="fas fa-home text-[9px] sm:text-[10px]"></i>
                <span>الرئيسية</span>
            </a>
            <i class="fas fa-chevron-left text-[7px] text-slate-300 shrink-0"></i>
            <a href="{{ route('admin.banners.index') }}"
               class="hover:text-indigo-600 transition-colors duration-200 shrink-0">
                البنرات
            </a>
            <i class="fas fa-chevron-left text-[7px] text-slate-300 shrink-0"></i>
            <span class="text-slate-900 font-semibold truncate max-w-[200px]"
                  aria-current="page">{{ $banner->title }}</span>
        </nav>

        {{-- HEADER --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                @if($banner->image_url_desktop)
                <div class="relative shrink-0 mx-auto sm:mx-0">
                    <div class="relative w-24 h-16 sm:w-32 sm:h-20 rounded-2xl overflow-hidden ring-2 ring-white/20 shadow-2xl">
                        <img src="{{ asset('uploads/' . $banner->image_url_desktop) }}"
                             alt="{{ $banner->title }}" class="w-full h-full object-cover">
                    </div>
                </div>
                @endif

                <div class="flex-1 min-w-0 text-center sm:text-start">
                    <div class="flex items-center gap-2 mb-1.5 flex-wrap justify-center sm:justify-start">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5
                                     bg-white/10 backdrop-blur-sm border border-white/20
                                     text-white rounded-full text-[10px] font-bold">
                            <i class="fas fa-map-marker-alt text-[9px]"></i>
                            {{ $banner->placement }}
                        </span>
                        @if($banner->is_active)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5
                                     bg-emerald-400/20 border border-emerald-400/30
                                     text-emerald-200 rounded-full text-[10px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                            <span>نشط</span>
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5
                                     bg-slate-400/20 border border-slate-400/30
                                     text-slate-300 rounded-full text-[10px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            <span>معطل</span>
                        </span>
                        @endif
                    </div>
                    <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-white tracking-tight truncate">
                        {{ $banner->title }}
                    </h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-1 flex items-center gap-1.5 justify-center sm:justify-start">
                        <i class="fas fa-chart-line text-[9px]"></i>
                        إحصائيات الأداء والتفاعل
                    </p>
                </div>

                <a href="{{ route('admin.banners.edit', $banner) }}"
                   class="group shrink-0 inline-flex items-center justify-center gap-2
                          min-h-[44px] px-4 sm:px-5 mx-auto sm:mx-0
                          bg-white hover:bg-indigo-50 text-indigo-700
                          font-bold text-xs sm:text-sm rounded-xl
                          shadow-md hover:shadow-lg hover:-translate-y-0.5
                          active:scale-95 transition-all duration-300">
                    <i class="fas fa-edit text-xs group-hover:rotate-12 transition-transform duration-300"></i>
                    <span>تعديل</span>
                </a>
            </div>
        </div>

        {{-- SUMMARY CARDS --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">

            {{-- Impressions --}}
            <div class="group relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                        shadow-xl shadow-indigo-500/30 p-4 sm:p-5">
                <div class="absolute -top-16 -end-16 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
                <div class="relative">
                    <div class="flex items-center gap-2.5 mb-3">
                        <div class="w-10 h-10 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                            <i class="fas fa-eye text-white text-sm"></i>
                        </div>
                        <p class="text-[10px] sm:text-[11px] font-bold text-indigo-200 uppercase tracking-wider">
                            مرات الظهور
                        </p>
                    </div>
                    <p class="text-2xl sm:text-3xl font-bold text-white tabular-nums leading-none">
                        {{ number_format($banner->impressions_count) }}
                    </p>
                    <p class="text-[10px] text-indigo-200 mt-2">
                        <i class="fas fa-calendar-day text-[9px] me-1"></i>
                        اليوم: {{ number_format($todayStat->impressions ?? 0) }}
                    </p>
                </div>
            </div>

            {{-- Clicks --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        hover:border-emerald-300 hover:shadow-lg hover:-translate-y-0.5
                        p-4 sm:p-5 transition-all duration-300">
                <div class="w-10 h-10 rounded-lg bg-emerald-50 ring-1 ring-emerald-200/50
                            flex items-center justify-center shrink-0 mb-3">
                    <i class="fas fa-mouse-pointer text-emerald-600 text-sm"></i>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-emerald-600 tabular-nums leading-none">
                    {{ number_format($banner->clicks_count) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">النقرات</p>
                <p class="text-[10px] text-slate-400 mt-1">
                    اليوم: {{ number_format($todayStat->clicks ?? 0) }}
                </p>
            </div>

            {{-- CTR --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        hover:border-amber-300 hover:shadow-lg hover:-translate-y-0.5
                        p-4 sm:p-5 transition-all duration-300">
                <div class="w-10 h-10 rounded-lg bg-amber-50 ring-1 ring-amber-200/50
                            flex items-center justify-center shrink-0 mb-3">
                    <i class="fas fa-percentage text-amber-600 text-sm"></i>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-amber-600 tabular-nums leading-none">
                    {{ number_format($ctr, 2) }}%
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">نسبة النقر (CTR)</p>
                <p class="text-[10px] text-slate-400 mt-1">متوسط النقرات لكل ظهور</p>
            </div>

            {{-- Orders --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        hover:border-violet-300 hover:shadow-lg hover:-translate-y-0.5
                        p-4 sm:p-5 transition-all duration-300">
                <div class="w-10 h-10 rounded-lg bg-violet-50 ring-1 ring-violet-200/50
                            flex items-center justify-center shrink-0 mb-3">
                    <i class="fas fa-shopping-bag text-violet-600 text-sm"></i>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-violet-600 tabular-nums leading-none">
                    {{ number_format($totalOrders) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">الطلبات الناتجة</p>
                <p class="text-[10px] text-slate-400 mt-1">إجمالي الطلبات المرتبطة</p>
            </div>

            {{-- Revenue --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        hover:border-orange-300 hover:shadow-lg hover:-translate-y-0.5
                        p-4 sm:p-5 transition-all duration-300">
                <div class="w-10 h-10 rounded-lg bg-orange-50 ring-1 ring-orange-200/50
                            flex items-center justify-center shrink-0 mb-3">
                    <i class="fas fa-money-bill-wave text-orange-600 text-sm"></i>
                </div>
                <p class="text-lg sm:text-2xl font-bold text-orange-600 tabular-nums leading-none truncate">
                    {{ number_format($totalRevenue, 2) }}
                    <span class="text-xs text-slate-500 font-bold">ر.س</span>
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1">الإيرادات</p>
                <p class="text-[10px] text-slate-400 mt-1">قيمة الطلبات الناتجة</p>
            </div>
        </div>

        {{-- CHART --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
            <div class="flex items-center justify-between gap-3 mb-5 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-line text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الأداء اليومي</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">تطور الظهور والنقرات</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 text-[10px] sm:text-xs font-bold text-indigo-700">
                        <span class="w-2.5 h-2.5 bg-indigo-500 rounded-full"></span> ظهور
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-[10px] sm:text-xs font-bold text-emerald-700">
                        <span class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></span> نقرات
                    </span>
                </div>
            </div>
            <div style="position: relative; height: 300px; width: 100%;">
                <canvas id="bannerChart"></canvas>
            </div>
        </div>

        {{-- DAILY STATS TABLE --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700
                                shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الإحصائيات اليومية</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ method_exists($stats, 'total') ? number_format($stats->total()) : $stats->count() }} سجل
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">مرات الظهور</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">النقرات</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الطلبات</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">الإيرادات</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">CTR</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stats as $stat)
                        @php
                            $rowCtr = $stat->impressions > 0
                                      ? ($stat->clicks / $stat->impressions) * 100 : 0;
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2 text-[11px] text-slate-600">
                                    <i class="far fa-calendar text-slate-400 text-[10px]"></i>
                                    <span class="tabular-nums font-bold">{{ $stat->date->format('Y-m-d') }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center gap-1 min-w-[60px] px-2.5 py-1
                                             bg-indigo-50 border border-indigo-100 rounded-lg
                                             font-bold text-indigo-700 tabular-nums text-xs">
                                    <i class="fas fa-eye text-[9px]"></i>
                                    {{ number_format($stat->impressions) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center gap-1 min-w-[60px] px-2.5 py-1
                                             bg-emerald-50 border border-emerald-100 rounded-lg
                                             font-bold text-emerald-700 tabular-nums text-xs">
                                    <i class="fas fa-mouse-pointer text-[9px]"></i>
                                    {{ number_format($stat->clicks) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center gap-1 min-w-[50px] px-2.5 py-1
                                             bg-violet-50 border border-violet-100 rounded-lg
                                             font-bold text-violet-700 tabular-nums text-xs">
                                    <i class="fas fa-shopping-bag text-[9px]"></i>
                                    {{ number_format($stat->orders_generated) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-end">
                                <span class="font-bold text-orange-700 tabular-nums text-xs">
                                    {{ number_format($stat->revenue_generated, 2) }}
                                    <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center gap-1 px-2.5 py-1
                                             bg-{{ $rowCtr >= 3 ? 'emerald' : ($rowCtr >= 1 ? 'amber' : 'slate') }}-100
                                             text-{{ $rowCtr >= 3 ? 'emerald' : ($rowCtr >= 1 ? 'amber' : 'slate') }}-700
                                             rounded-full font-bold tabular-nums text-[11px]">
                                    {{ number_format($rowCtr, 2) }}%
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl
                                            flex items-center justify-center">
                                    <i class="fas fa-chart-line text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد إحصائيات بعد</p>
                                <p class="text-slate-500 text-xs mt-1">ستظهر البيانات بعد أول ظهور للبنر</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($stats as $stat)
                @php
                    $rowCtr = $stat->impressions > 0
                              ? ($stat->clicks / $stat->impressions) * 100 : 0;
                @endphp
                <div class="p-3.5 sm:p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <div class="w-9 h-9 rounded-lg bg-slate-100 flex items-center justify-center shrink-0">
                                <i class="fas fa-calendar text-slate-500 text-xs"></i>
                            </div>
                            <p class="font-bold text-slate-900 text-xs tabular-nums">
                                {{ $stat->date->format('Y-m-d') }}
                            </p>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5
                                     bg-{{ $rowCtr >= 3 ? 'emerald' : ($rowCtr >= 1 ? 'amber' : 'slate') }}-100
                                     text-{{ $rowCtr >= 3 ? 'emerald' : ($rowCtr >= 1 ? 'amber' : 'slate') }}-700
                                     rounded-full font-bold tabular-nums text-[10px]">
                            CTR: {{ number_format($rowCtr, 2) }}%
                        </span>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5">
                        <div class="bg-indigo-50 rounded-lg border border-indigo-100 p-2 text-center">
                            <p class="text-[9px] text-indigo-700 mb-0.5">ظهور</p>
                            <p class="font-bold text-indigo-700 tabular-nums text-xs">
                                {{ number_format($stat->impressions) }}
                            </p>
                        </div>
                        <div class="bg-emerald-50 rounded-lg border border-emerald-100 p-2 text-center">
                            <p class="text-[9px] text-emerald-700 mb-0.5">نقرات</p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs">
                                {{ number_format($stat->clicks) }}
                            </p>
                        </div>
                        <div class="bg-violet-50 rounded-lg border border-violet-100 p-2 text-center">
                            <p class="text-[9px] text-violet-700 mb-0.5">طلبات</p>
                            <p class="font-bold text-violet-700 tabular-nums text-xs">
                                {{ number_format($stat->orders_generated) }}
                            </p>
                        </div>
                    </div>
                    <div class="bg-gradient-to-l from-orange-50 to-amber-50
                                rounded-lg border border-orange-200/60 p-2 text-center">
                        <p class="text-[9px] text-orange-700 mb-0.5">الإيرادات</p>
                        <p class="font-bold text-orange-700 tabular-nums text-xs">
                            {{ number_format($stat->revenue_generated, 2) }}
                            <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                        </p>
                    </div>
                </div>
                @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl
                                flex items-center justify-center">
                        <i class="fas fa-chart-line text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد إحصائيات بعد</p>
                    <p class="text-slate-500 text-xs mt-1">ستظهر البيانات بعد أول ظهور للبنر</p>
                </div>
                @endforelse
            </div>

            @if(method_exists($stats, 'hasPages') && $stats->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $stats->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('bannerChart').getContext('2d');

    // ✅ استخدام المتغيرات المُرسَلة من الـ Controller (بدل $stats->pluck)
    const impressionsMap = @json($chartImpressions);
    const clicksMap      = @json($chartClicks);

    const allDates = Array.from(new Set([
        ...Object.keys(impressionsMap),
        ...Object.keys(clicksMap),
    ])).sort();

    const impressionsData = allDates.map(d => impressionsMap[d] ?? 0);
    const clicksData      = allDates.map(d => clicksMap[d] ?? 0);

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: allDates,
            datasets: [
                {
                    label: 'مرات الظهور',
                    data: impressionsData,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    fill: true, tension: 0.4,
                },
                {
                    label: 'النقرات',
                    data: clicksData,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true, tension: 0.4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { rtl: true }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (value) { return value.toLocaleString('ar-SA'); }
                    }
                }
            }
        }
    });
});
</script>
@endpush