{{-- resources/views/admin/reports/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', 'لوحة تحكم المشرف - التقارير')

@php
    $currentRange = request('range', 'today');

    $rangeOptions = [
        'today' => ['label' => 'اليوم',  'icon' => 'fa-calendar-day'],
        'week'  => ['label' => 'أسبوع',  'icon' => 'fa-calendar-week'],
        'month' => ['label' => 'شهر',    'icon' => 'fa-calendar-alt'],
    ];

    $statCards = [
        [
            'key'      => 'users',
            'label'    => 'إجمالي المستخدمين',
            'value'    => number_format($stats['total_users'] ?? 0),
            'sub'      => ($stats['total_customers'] ?? 0) . ' عميل',
            'icon'     => 'fa-users',
            'color'    => 'indigo',
            'growth'   => $stats['users_growth'] ?? null,
        ],
        [
            'key'      => 'branches',
            'label'    => 'الفروع النشطة',
            'value'    => number_format($stats['total_branches'] ?? 0),
            'sub'      => ($stats['pending_branches'] ?? 0) > 0
                ? ($stats['pending_branches']) . ' بانتظار المراجعة'
                : 'لا توجد معلقات',
            'icon'     => 'fa-store',
            'color'    => 'emerald',
            'alert'    => ($stats['pending_branches'] ?? 0) > 0,
        ],
        [
            'key'      => 'products',
            'label'    => 'المنتجات النشطة',
            'value'    => number_format($stats['total_products'] ?? 0),
            'sub'      => 'منتج في النظام',
            'icon'     => 'fa-box',
            'color'    => 'violet',
        ],
        [
            'key'      => 'orders',
            'label'    => 'طلبات اليوم',
            'value'    => number_format($stats['total_orders_today'] ?? 0),
            'sub'      => 'طلب جديد',
            'icon'     => 'fa-shopping-cart',
            'color'    => 'orange',
        ],
        [
            'key'      => 'revenue',
            'label'    => 'إيرادات اليوم',
            'value'    => number_format($stats['revenue_today'] ?? 0, 2),
            'sub'      => 'ر.س',
            'icon'     => 'fa-money-bill-wave',
            'color'    => 'rose',
        ],
    ];

    $alertStyles = [
        'danger'  => ['bg' => 'rose',    'icon' => 'fa-exclamation-circle'],
        'warning' => ['bg' => 'amber',   'icon' => 'fa-exclamation-triangle'],
        'info'    => ['bg' => 'blue',    'icon' => 'fa-info-circle'],
        'success' => ['bg' => 'emerald', 'icon' => 'fa-check-circle'],
    ];
@endphp

@section('content')
<div id="dashboard-ajax-container" class="bg-slate-50/70 min-h-screen relative">

    {{-- شريط تحميل خفيف أعلى الصفحة --}}
    <div id="ajax-loading-bar"
         class="hidden fixed top-0 left-0 right-0 h-1 z-[100] overflow-hidden bg-indigo-100">
        <div class="h-full w-full bg-gradient-to-r from-indigo-500 via-purple-500 to-indigo-500 animate-pulse"></div>
    </div>

    {{-- بيانات الرسوم كـ JSON --}}
    <script type="application/json" id="dashboard-chart-data">
        {
            "salesLabels": @json($salesChart['labels'] ?? []),
            "salesData": @json($salesChart['datasets'][0]['data'] ?? []),
            "statusLabels": @json($ordersByStatus['labels'] ?? []),
            "statusData": @json($ordersByStatus['data'] ?? []),
            "statusColors": @json($ordersByStatus['colors'] ?? [])
        }
    </script>

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- 1. HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-xl md:rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-lg shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-chart-pie text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">لوحة التحكم</h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="far fa-clock text-slate-400 text-[10px]"></i>
                        <span class="tabular-nums">{{ now()->format('Y-m-d H:i') }}</span>
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="inline-flex items-center gap-1">
                            <span class="relative flex w-1.5 h-1.5">
                                <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                                <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-emerald-400"></span>
                            </span>
                            <span>تحديث مباشر</span>
                        </span>
                    </p>
                </div>
            </div>
            <a href="{{ route('reports.index') }}" class="group shrink-0 inline-flex items-center justify-center gap-2 px-4 sm:px-5 min-h-[44px] bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/30 hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                <i class="fas fa-file-alt text-xs group-hover:scale-110 transition-transform duration-300"></i>
                <span>التقارير المتقدمة</span>
            </a>
        </div>

        {{-- 2. STATS GRID --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3 md:gap-4 lg:gap-5">
            @foreach($statCards as $index => $card)
            @php $isFirst = $index === 0; @endphp
            @if($isFirst)
            <div class="group relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700 shadow-xl shadow-indigo-500/30 p-3 sm:p-4 md:p-5 lg:p-6">
                <div class="absolute -top-16 -end-16 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-16 -start-16 w-40 h-40 bg-purple-400/20 rounded-full blur-3xl"></div>
                <div class="relative">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 rounded-lg md:rounded-xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center shrink-0">
                            <i class="fas {{ $card['icon'] }} text-white text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($card['growth'] !== null)
                        <span class="shrink-0 inline-flex items-center gap-1 px-1.5 sm:px-2 py-0.5 {{ $card['growth'] >= 0 ? 'bg-emerald-400/30 text-emerald-100' : 'bg-rose-400/30 text-rose-100' }} rounded-full text-[9px] sm:text-[10px] font-bold tabular-nums">
                            <i class="fas {{ $card['growth'] >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }} text-[7px]"></i>
                            {{ abs($card['growth']) }}%
                        </span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-white tabular-nums tracking-tight leading-none truncate">{{ $card['value'] }}</p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-indigo-200 mt-1 truncate">{{ $card['label'] }}</p>
                    <p class="text-[9px] sm:text-[10px] text-indigo-300/80 mt-0.5 truncate">{{ $card['sub'] }}</p>
                </div>
            </div>
            @else
            <div class="group bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:border-{{ $card['color'] }}-300 hover:shadow-lg p-3 sm:p-4 md:p-5 lg:p-6 transition-all duration-300">
                <div class="flex items-start justify-between mb-2 sm:mb-3">
                    <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 rounded-lg md:rounded-xl bg-gradient-to-br from-{{ $card['color'] }}-50 to-{{ $card['color'] }}-100 ring-1 ring-{{ $card['color'] }}-200/50 flex items-center justify-center shrink-0 group-hover:scale-105 transition-all duration-300">
                        <i class="fas {{ $card['icon'] }} text-{{ $card['color'] }}-600 text-xs sm:text-sm md:text-base"></i>
                    </div>
                    @if($card['alert'] ?? false)
                    <span class="relative flex w-2 h-2">
                        <span class="absolute inline-flex w-full h-full rounded-full bg-amber-400 opacity-75 animate-ping"></span>
                        <span class="relative inline-flex rounded-full w-2 h-2 bg-amber-400"></span>
                    </span>
                    @endif
                </div>
                <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">{{ $card['value'] }}</p>
                <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">{{ $card['label'] }}</p>
                <p class="text-[9px] sm:text-[10px] text-slate-400 mt-0.5 truncate">{{ $card['sub'] }}</p>
            </div>
            @endif
            @endforeach
        </div>

        {{-- 3. DATE RANGE FILTER --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100 ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                    <i class="fas fa-calendar-range text-indigo-600 text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">النطاق الزمني</h2>
            </div>

            <form method="GET" action="{{ url()->current() }}" id="date-filter-form" class="space-y-4">
                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-2">نطاق سريع</label>
                    <div class="grid grid-cols-3 gap-2" id="quick-range-buttons">
                        @foreach($rangeOptions as $key => $opt)
                        @php $isActive = $currentRange === $key; @endphp
                        <button type="submit"
                                name="range"
                                value="{{ $key }}"
                                data-quick-range="true"
                                data-range-key="{{ $key }}"
                                class="range-btn group inline-flex items-center justify-center gap-2 min-h-[44px] px-3 rounded-xl text-[11px] sm:text-xs md:text-sm font-bold transition-colors duration-100 {{ $isActive ? 'bg-gradient-to-br from-indigo-500 to-purple-600 text-white shadow-md shadow-indigo-500/30 is-active' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200/70' }}">
                            <i class="fas {{ $opt['icon'] }} text-[10px]"></i>
                            <span>{{ $opt['label'] }}</span>
                        </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-2">نطاق مخصص</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-3">
                        <div>
                            <span class="block text-[10px] text-slate-500 mb-1.5">من تاريخ</span>
                            <input type="date" name="date_from" value="{{ request('date_from') }}"
                                   class="w-full px-3 sm:px-4 py-3 min-h-[44px] text-xs sm:text-sm tabular-nums border border-slate-200 rounded-xl bg-slate-50 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all duration-200">
                        </div>
                        <div>
                            <span class="block text-[10px] text-slate-500 mb-1.5">إلى تاريخ</span>
                            <input type="date" name="date_to" value="{{ request('date_to') }}"
                                   class="w-full px-3 sm:px-4 py-3 min-h-[44px] text-xs sm:text-sm tabular-nums border border-slate-200 rounded-xl bg-slate-50 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all duration-200">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" name="range" value="custom"
                                    class="group w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md active:scale-95 transition-all duration-100">
                                <i class="fas fa-check text-xs"></i>
                                <span>تطبيق</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- 4. CHARTS --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                <div class="flex items-center justify-between gap-3 mb-4 sm:mb-5 flex-wrap">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-chart-line text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">المبيعات</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">الأداء خلال الفترة المحددة</p>
                        </div>
                    </div>
                </div>
                <div class="chart-container" style="height: 280px; position: relative;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-pie text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">الطلبات حسب الحالة</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">توزيع الحالات</p>
                    </div>
                </div>
                <div class="chart-container" style="height: 220px; position: relative;">
                    <canvas id="ordersByStatusChart"></canvas>
                </div>
                <div class="mt-4 pt-4 border-t border-slate-100 space-y-2">
                    @foreach($ordersByStatus['labels'] as $index => $label)
                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="w-3 h-3 rounded-full shrink-0" style="background: {{ $ordersByStatus['colors'][$index] ?? '#ddd' }}"></span>
                            <span class="text-slate-700 truncate">{{ $label }}</span>
                        </span>
                        <span class="font-bold text-slate-900 tabular-nums shrink-0">{{ $ordersByStatus['data'][$index] ?? 0 }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 5. TOP BRANCHES & PRODUCTS --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 md:gap-6">
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-trophy text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">أعلى الفروع أداءً</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">حسب إجمالي المبيعات</p>
                    </div>
                </div>
                <div class="space-y-2.5">
                    @forelse($topBranches as $branch)
                        @if(is_object($branch))
                        @php
                            $rank = $loop->iteration;
                            $rankConfig = match($rank) {
                                1 => ['from-amber-400 to-amber-500',   'fa-crown'],
                                2 => ['from-slate-300 to-slate-400',   'fa-medal'],
                                3 => ['from-orange-400 to-orange-500', 'fa-award'],
                                default => ['from-slate-400 to-slate-500', null],
                            };
                        @endphp
                        <div class="group flex items-center justify-between gap-3 p-3 bg-slate-50/80 hover:bg-slate-50 border border-slate-200/50 rounded-xl transition-colors duration-150">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gradient-to-br {{ $rankConfig[0] }} shadow-sm flex items-center justify-center shrink-0">
                                    @if($rankConfig[1])
                                    <i class="fas {{ $rankConfig[1] }} text-white text-xs"></i>
                                    @else
                                    <span class="text-white text-xs font-bold">{{ $rank }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $branch->store->name ?? 'متجر' }}</p>
                                    <p class="text-[10px] text-slate-500 tabular-nums mt-0.5">{{ number_format($branch->total_sales ?? 0, 2) }} ر.س</p>
                                </div>
                            </div>
                            <span class="shrink-0 font-bold text-indigo-700 tabular-nums text-xs sm:text-sm bg-indigo-50 border border-indigo-100 rounded-lg px-2.5 py-1">{{ number_format($branch->total_sales ?? 0, 2) }}</span>
                        </div>
                        @endif
                    @empty
                    <div class="text-center py-8">
                        <div class="w-12 h-12 mx-auto mb-2 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-store-slash text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 text-xs sm:text-sm">لا توجد بيانات</p>
                    </div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6">
                <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-fire text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">أعلى المنتجات مبيعاً</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">الأكثر مبيعاً في الفترة</p>
                    </div>
                </div>
                <div class="space-y-2.5">
                    @forelse($topProducts as $product)
                        @if(is_object($product) && isset($product->name))
                        @php
                            $rank = $loop->iteration;
                            $rankConfig = match($rank) {
                                1 => ['from-amber-400 to-amber-500',   'fa-crown'],
                                2 => ['from-slate-300 to-slate-400',   'fa-medal'],
                                3 => ['from-orange-400 to-orange-500', 'fa-award'],
                                default => ['from-slate-400 to-slate-500', null],
                            };
                        @endphp
                        <div class="group flex items-center justify-between gap-3 p-3 bg-slate-50/80 hover:bg-slate-50 border border-slate-200/50 rounded-xl transition-colors duration-150">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-gradient-to-br {{ $rankConfig[0] }} shadow-sm flex items-center justify-center shrink-0">
                                    @if($rankConfig[1])
                                    <i class="fas {{ $rankConfig[1] }} text-white text-xs"></i>
                                    @else
                                    <span class="text-white text-xs font-bold">{{ $rank }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $product->name }}</p>
                                    <p class="text-[10px] text-slate-500 tabular-nums mt-0.5">{{ number_format($product->total_sold ?? 0) }} عملية بيع</p>
                                </div>
                            </div>
                            <span class="shrink-0 font-bold text-violet-700 tabular-nums text-xs sm:text-sm bg-violet-50 border border-violet-100 rounded-lg px-2.5 py-1">{{ number_format($product->total_revenue ?? 0, 2) }}</span>
                        </div>
                        @endif
                    @empty
                    <div class="text-center py-8">
                        <div class="w-12 h-12 mx-auto mb-2 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-box-open text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 text-xs sm:text-sm">لا توجد بيانات</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 6. RECENT ORDERS + ALERTS --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 shadow-md flex items-center justify-center shrink-0">
                        <i class="fas fa-clipboard-list text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">أحدث الطلبات</h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">آخر الطلبات المُسجَّلة</p>
                    </div>
                </div>
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200">
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الرقم</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                                <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">المبلغ</th>
                                <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                                <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentOrders as $order)
                            @if(is_object($order) && isset($order->order_number))
                            <tr class="group hover:bg-slate-50/70 transition-colors duration-100">
                                <td class="px-4 py-3">
                                    <span class="font-mono text-[11px] font-semibold text-slate-700 bg-slate-100 border border-slate-200/70 rounded-md px-2 py-1">{{ $order->order_number }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-semibold text-slate-800 text-sm truncate max-w-[180px] block">{{ $order->customer->user->full_name ?? '—' }}</span>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <span class="font-bold text-slate-900 tabular-nums text-sm">{{ number_format($order->grand_total, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @include('partials.order-status-badge', ['status' => $order->status])
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-[11px] text-slate-500 tabular-nums">{{ $order->created_at->format('Y-m-d') }}</span>
                                </td>
                            </tr>
                            @endif
                            @empty
                            <tr>
                                <td colspan="5" class="p-10 text-center">
                                    <div class="w-12 h-12 mx-auto mb-2 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center">
                                        <i class="fas fa-shopping-bag text-slate-400"></i>
                                    </div>
                                    <p class="text-slate-500 text-sm">لا توجد طلبات</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="lg:hidden divide-y divide-slate-100">
                    @forelse($recentOrders as $order)
                    @if(is_object($order) && isset($order->order_number))
                    <div class="p-3.5 sm:p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-mono text-[10px] font-semibold text-slate-700 bg-slate-100 border border-slate-200/70 rounded-md px-2 py-0.5">{{ $order->order_number }}</span>
                            @include('partials.order-status-badge', ['status' => $order->status])
                        </div>
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="font-semibold text-slate-800 text-xs sm:text-sm truncate">
                                <i class="fas fa-user text-[10px] text-slate-400 me-1"></i>
                                {{ $order->customer->user->full_name ?? '—' }}
                            </span>
                            <span class="text-[10px] text-slate-500 tabular-nums">{{ $order->created_at->format('Y-m-d') }}</span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-dashed border-slate-200">
                            <span class="text-[10px] text-slate-500">المبلغ</span>
                            <span class="font-bold text-slate-900 tabular-nums text-sm">{{ number_format($order->grand_total, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                        </div>
                    </div>
                    @endif
                    @empty
                    <div class="p-8 text-center">
                        <div class="w-12 h-12 mx-auto mb-2 bg-gradient-to-br from-slate-100 to-slate-200 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-shopping-bag text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 text-sm">لا توجد طلبات</p>
                    </div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 md:p-6 space-y-5">
                <div>
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-bell text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">التنبيهات</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">{{ count($alerts) }} تنبيه</p>
                        </div>
                    </div>
                    <div class="space-y-2.5">
                        @forelse($alerts as $alert)
                        @php $style = $alertStyles[$alert['type']] ?? $alertStyles['info']; @endphp
                        <div class="group relative overflow-hidden bg-gradient-to-l from-{{ $style['bg'] }}-50 to-white border border-{{ $style['bg'] }}-200/60 rounded-xl p-3 transition-colors duration-150">
                            <div class="flex items-start gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-{{ $style['bg'] }}-500 to-{{ $style['bg'] }}-600 shadow-sm flex items-center justify-center shrink-0">
                                    <i class="fas {{ $style['icon'] }} text-white text-[10px]"></i>
                                </div>
                                <p class="flex-1 text-[11px] sm:text-xs font-medium text-{{ $style['bg'] }}-900 leading-relaxed">{{ $alert['message'] }}</p>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-6">
                            <div class="w-12 h-12 mx-auto mb-2 bg-gradient-to-br from-emerald-50 to-emerald-100 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-check-circle text-emerald-500"></i>
                            </div>
                            <p class="text-slate-500 text-xs sm:text-sm">لا توجد تنبيهات</p>
                            <p class="text-slate-400 text-[10px] mt-0.5">كل شيء على ما يرام</p>
                        </div>
                        @endforelse
                    </div>
                </div>

                @if($lowStockProducts->count() > 0)
                <div class="pt-5 border-t border-slate-100">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500 shadow-md flex items-center justify-center shrink-0">
                            <i class="fas fa-exclamation-triangle text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">منخفضة المخزون</h2>
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">{{ $lowStockProducts->count() }} منتج</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        @foreach($lowStockProducts as $product)
                            @if(is_object($product))
                            <div class="group flex items-center justify-between gap-2 p-2.5 bg-slate-50/80 hover:bg-rose-50/50 border border-slate-200/50 rounded-lg transition-colors duration-150">
                                <span class="text-[11px] sm:text-xs text-slate-700 truncate flex-1 min-w-0">{{ $product->name }}</span>
                                <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-700 border border-rose-200/60 rounded-full text-[10px] font-bold tabular-nums">
                                    <i class="fas fa-cubes text-[9px]"></i> {{ $product->variants->sum('quantity') }}
                                </span>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"
        onerror="this.onerror=null; this.src='https://unpkg.com/chart.js@4.4.0/dist/chart.umd.min.js';"></script>

<script>
"use strict";

(function () {

    // ═══════════════════════════════════════════════════════
    // 1) تهيئة الرسوم — animation سريعة (150ms)
    // ═══════════════════════════════════════════════════════
    function initCharts() {
        const dataScript = document.getElementById('dashboard-chart-data');
        if (!dataScript || typeof Chart === 'undefined') return;

        try {
            const chartData = JSON.parse(dataScript.textContent);

            if (window.mySalesChart)  { window.mySalesChart.destroy();  window.mySalesChart  = null; }
            if (window.myStatusChart) { window.myStatusChart.destroy(); window.myStatusChart = null; }

            const salesEl = document.getElementById('salesChart');
            if (salesEl && chartData.salesLabels.length > 0) {
                const ctx = salesEl.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, 300);
                gradient.addColorStop(0, 'rgba(79, 70, 229, 0.30)');
                gradient.addColorStop(1, 'rgba(79, 70, 229, 0.00)');

                window.mySalesChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: chartData.salesLabels,
                        datasets: [{
                            label: 'المبيعات',
                            data: chartData.salesData,
                            borderColor: '#4F46E5',
                            backgroundColor: gradient,
                            borderWidth: 2.5,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#4F46E5',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 150 },
                        interaction: { intersect: false, mode: 'index' },
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,0.15)', drawBorder: false }, ticks: { color: '#94a3b8', font: { size: 10 } } },
                            x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { size: 10 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }
                        }
                    }
                });
            }

            const statusEl = document.getElementById('ordersByStatusChart');
            if (statusEl && chartData.statusLabels.length > 0) {
                window.myStatusChart = new Chart(statusEl.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: chartData.statusLabels,
                        datasets: [{
                            data: chartData.statusData,
                            backgroundColor: chartData.statusColors,
                            borderColor: '#ffffff',
                            borderWidth: 3,
                            hoverOffset: 8,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        animation: { duration: 150 },
                        plugins: { legend: { display: false } }
                    }
                });
            }
        } catch (err) {
            console.error('❌ Charts:', err);
        }
    }

    // ═══════════════════════════════════════════════════════
    // 2) تحديث بصري فوري للأزرار
    // ═══════════════════════════════════════════════════════
    function updateActiveButton(targetRange) {
        document.querySelectorAll('.range-btn').forEach(btn => {
            const isActive = btn.dataset.rangeKey === targetRange;
            if (isActive) {
                btn.classList.add('bg-gradient-to-br', 'from-indigo-500', 'to-purple-600',
                                  'text-white', 'shadow-md', 'shadow-indigo-500/30', 'is-active');
                btn.classList.remove('bg-slate-50', 'hover:bg-slate-100', 'text-slate-700',
                                     'border', 'border-slate-200/70');
            } else {
                btn.classList.remove('bg-gradient-to-br', 'from-indigo-500', 'to-purple-600',
                                     'text-white', 'shadow-md', 'shadow-indigo-500/30', 'is-active');
                btn.classList.add('bg-slate-50', 'hover:bg-slate-100', 'text-slate-700',
                                  'border', 'border-slate-200/70');
            }
        });
    }

    // ═══════════════════════════════════════════════════════
    // 3) ربط AJAX
    // ═══════════════════════════════════════════════════════
    function bindAjaxFilter() {
        const form = document.getElementById('date-filter-form');
        if (!form || form.dataset.ajaxBound === 'true') return;
        form.dataset.ajaxBound = 'true';

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            e.stopPropagation();

            const container  = document.getElementById('dashboard-ajax-container');
            const loadingBar = document.getElementById('ajax-loading-bar');
            const scrollY    = window.scrollY;
            const submitter  = e.submitter;

            if (!container) { form.submit(); return; }

            if (submitter && submitter.matches('[data-quick-range]')) {
                updateActiveButton(submitter.value);
            }

            if (loadingBar) loadingBar.classList.remove('hidden');

            // ✅ الإصلاح الجوهري: بناء FormData وإضافة الزر المضغوط يدوياً
            const formData = new FormData(form);
            if (submitter && submitter.name) {
                formData.set(submitter.name, submitter.value);
            }
            if (submitter && submitter.matches('[data-quick-range]')) {
                formData.delete('date_from');
                formData.delete('date_to');
            }

            const params  = new URLSearchParams(formData).toString();
            const baseUrl = form.getAttribute('action') || window.location.pathname;
            const url     = baseUrl + (params ? '?' + params : '');

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) throw new Error('HTTP ' + response.status + ' - ' + response.statusText);

                const html = await response.text();
                const doc  = new DOMParser().parseFromString(html, 'text/html');
                const newContent = doc.getElementById('dashboard-ajax-container');

                if (!newContent) {
                    window.location.href = url;
                    return;
                }

                container.innerHTML = newContent.innerHTML;

                bindAjaxFilter();
                initCharts();
                window.scrollTo(0, scrollY);

            } catch (err) {
                console.error('❌ AJAX:', err);
                // ✅ إظهار الخطأ الحقيقي بدل رسالة عامة
                alert('خطأ: ' + err.message + '\n\nافحص Console (F12) لتفاصيل أكثر.');
            } finally {
                if (loadingBar) loadingBar.classList.add('hidden');
            }
        });
    }

    // ═══════════════════════════════════════════════════════
    // 4) تشغيل عند التحميل
    // ═══════════════════════════════════════════════════════
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            bindAjaxFilter();
            initCharts();
        });
    } else {
        bindAjaxFilter();
        initCharts();
    }

})();
</script>
@endpush