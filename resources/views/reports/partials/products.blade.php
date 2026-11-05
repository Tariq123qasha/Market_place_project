{{-- resources/views/reports/partials/products.blade.php --}}

@php
    /* ═══════════════════════════════════════════════════════════════
       الإحصائيات
    ═══════════════════════════════════════════════════════════════ */
    $totalProducts = collect($topProducts)->count();
    $totalSales    = collect($topProducts)->sum('total_sold') ?? 0;
    $totalRevenue  = collect($topProducts)->sum('total_revenue') ?? 0;
    $avgRevenue    = $totalProducts > 0 ? $totalRevenue / $totalProducts : 0;

    /* ═══════════════════════════════════════════════════════════════
       ✅ بطاقات KPI — كلاسات كاملة (إصلاح production build)
    ═══════════════════════════════════════════════════════════════ */
    $kpiCards = [
        [
            'label'          => 'عدد المنتجات',
            'value'          => number_format($totalProducts),
            'unit'           => null,
            'icon'           => 'fa-box',
            'iconBg'         => 'bg-gradient-to-br from-indigo-50 to-indigo-100',
            'iconRing'       => 'ring-1 ring-indigo-200/50',
            'iconColor'      => 'text-indigo-600',
            'hoverIconRing'  => 'group-hover:ring-indigo-300',
            'textColor'      => 'text-indigo-600',
            'hoverBorder'    => 'hover:border-indigo-300',
            'hoverShadow'    => 'hover:shadow-lg hover:shadow-indigo-500/5',
            'sub'            => 'منتجات في القائمة',
            'subIcon'        => 'fa-list',
        ],
        [
            'label'          => 'إجمالي المبيعات',
            'value'          => number_format($totalSales),
            'unit'           => null,
            'icon'           => 'fa-shopping-cart',
            'iconBg'         => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
            'iconRing'       => 'ring-1 ring-emerald-200/50',
            'iconColor'      => 'text-emerald-600',
            'hoverIconRing'  => 'group-hover:ring-emerald-300',
            'textColor'      => 'text-emerald-600',
            'hoverBorder'    => 'hover:border-emerald-300',
            'hoverShadow'    => 'hover:shadow-lg hover:shadow-emerald-500/5',
            'sub'            => 'قطعة مباعة',
            'subIcon'        => 'fa-check-circle',
        ],
        [
            'label'          => 'متوسط الإيراد',
            'value'          => number_format($avgRevenue, 0),
            'unit'           => 'ر.س',
            'icon'           => 'fa-chart-line',
            'iconBg'         => 'bg-gradient-to-br from-violet-50 to-violet-100',
            'iconRing'       => 'ring-1 ring-violet-200/50',
            'iconColor'      => 'text-violet-600',
            'hoverIconRing'  => 'group-hover:ring-violet-300',
            'textColor'      => 'text-violet-600',
            'hoverBorder'    => 'hover:border-violet-300',
            'hoverShadow'    => 'hover:shadow-lg hover:shadow-violet-500/5',
            'sub'            => 'لكل منتج',
            'subIcon'        => 'fa-calculator',
        ],
    ];
@endphp

{{-- ═══════════════════════════════════════════════════════════════
     1. KPI Cards
═══════════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-5 mb-4 sm:mb-6 md:mb-8">

    {{-- Featured Card --}}
    <div class="group relative overflow-hidden rounded-2xl md:rounded-3xl
                bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                shadow-xl shadow-indigo-500/30
                p-4 sm:p-5 md:p-6">
        <div class="absolute -top-16 -end-16 w-48 h-48 bg-white/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-16 -start-16 w-48 h-48 bg-purple-400/20 rounded-full blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.08]"
             style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px;"></div>

        <div class="relative">
            <div class="flex items-center justify-between mb-3">
                <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-indigo-200 uppercase tracking-[0.15em]">
                    {{ $kpiCards[0]['label'] }}
                </p>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/15 backdrop-blur-sm
                            ring-1 ring-white/20 flex items-center justify-center shrink-0">
                    <i class="fas {{ $kpiCards[0]['icon'] }} text-white text-xs sm:text-sm"></i>
                </div>
            </div>
            <p class="text-3xl sm:text-4xl md:text-5xl font-bold text-white tabular-nums tracking-tight leading-none">
                {{ $kpiCards[0]['value'] }}
            </p>
            <p class="text-[10px] sm:text-[11px] text-indigo-200 mt-2 flex items-center gap-1.5">
                <i class="fas {{ $kpiCards[0]['subIcon'] }} text-[9px]"></i>
                <span>{{ $kpiCards[0]['sub'] }}</span>
            </p>
        </div>
    </div>

    {{-- Other KPIs --}}
    @foreach(array_slice($kpiCards, 1) as $card)
    <div class="group bg-white rounded-2xl md:rounded-3xl
                border border-slate-200/70 shadow-sm
                {{ $card['hoverBorder'] }} {{ $card['hoverShadow'] }}
                hover:-translate-y-0.5
                p-4 sm:p-5 md:p-6 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                {{ $card['label'] }}
            </p>
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl
                        {{ $card['iconBg'] }} {{ $card['iconRing'] }}
                        flex items-center justify-center shrink-0
                        group-hover:scale-105 {{ $card['hoverIconRing'] }} transition-all duration-300">
                <i class="fas {{ $card['icon'] }} {{ $card['iconColor'] }} text-xs sm:text-sm"></i>
            </div>
        </div>
        <p class="text-2xl sm:text-3xl md:text-4xl font-bold {{ $card['textColor'] }} tabular-nums tracking-tight leading-none truncate">
            {{ $card['value'] }}
            @if($card['unit'])
            <span class="text-[10px] sm:text-xs text-slate-500 font-normal">{{ $card['unit'] }}</span>
            @endif
        </p>
        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-2 flex items-center gap-1.5">
            <i class="fas {{ $card['subIcon'] }} text-[9px]"></i>
            <span>{{ $card['sub'] }}</span>
        </p>
    </div>
    @endforeach
</div>

{{-- ═══════════════════════════════════════════════════════════════
     2. Top Products Table / Cards
═══════════════════════════════════════════════════════════════ --}}
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

    {{-- Header --}}
    <div class="p-4 sm:p-5 border-b border-slate-100
                bg-gradient-to-l from-slate-50 via-white to-slate-50
                flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 rounded-lg
                        bg-gradient-to-br from-indigo-500 to-purple-600
                        shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                <i class="fas fa-trophy text-white text-xs"></i>
            </div>
            <div class="min-w-0">
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">المنتجات الأكثر مبيعاً</h2>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                    {{ $totalProducts }} منتج · {{ number_format($totalSales) }} قطعة
                </p>
            </div>
        </div>

        @if($totalRevenue > 0)
        <div class="shrink-0 inline-flex items-center gap-2
                    px-3 py-1.5 bg-gradient-to-br from-emerald-50 to-white
                    border border-emerald-200/60 rounded-xl">
            <i class="fas fa-coins text-emerald-500 text-[10px]"></i>
            <span class="text-[10px] sm:text-xs font-bold text-emerald-700 tabular-nums">
                {{ number_format($totalRevenue, 2) }}
                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
            </span>
        </div>
        @endif
    </div>

    {{-- Desktop Table --}}
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider w-16">#</th>
                    <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المنتج</th>
                    <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">عدد المبيعات</th>
                    <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">الإيراد</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($topProducts as $index => $product)
                @php
                    $rank = $index + 1;
                    $rankConfig = match($rank) {
                        1 => ['bg-gradient-to-br from-amber-400 to-amber-500',   'fa-crown', 'text-white'],
                        2 => ['bg-gradient-to-br from-slate-300 to-slate-400',   'fa-medal', 'text-white'],
                        3 => ['bg-gradient-to-br from-orange-400 to-orange-500', 'fa-award', 'text-white'],
                        default => ['bg-slate-100', 'fa-hashtag', 'text-slate-500'],
                    };
                    $revenue = $product->total_revenue ?? 0;
                    $revenuePercent = $totalRevenue > 0 ? ($revenue / $totalRevenue) * 100 : 0;
                @endphp
                <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
                    <td class="px-5 py-3.5">
                        <div class="w-9 h-9 rounded-xl {{ $rankConfig[0] }} shadow-sm
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-110 transition-transform duration-300">
                            <i class="fas {{ $rankConfig[1] }} {{ $rankConfig[2] }} text-xs"></i>
                        </div>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-lg
                                        bg-gradient-to-br from-indigo-50 to-indigo-100
                                        ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0
                                        group-hover:scale-105 transition-transform duration-300">
                                <i class="fas fa-box text-indigo-600 text-xs"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate tracking-tight">{{ $product->name }}</p>
                                @if($revenuePercent > 0)
                                <p class="text-[10px] text-slate-500 mt-0.5 tabular-nums">
                                    <i class="fas fa-percent text-[8px]"></i>
                                    {{ number_format($revenuePercent, 1) }}% من الإيراد
                                </p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 text-center">
                        <span class="inline-flex items-center justify-center gap-1
                                     min-w-[52px] px-3 py-1 bg-slate-50 border border-slate-200/70
                                     rounded-lg font-bold text-slate-800 tabular-nums text-sm">
                            {{ number_format($product->total_sold) }}
                        </span>
                    </td>
                    <td class="px-5 py-3.5 text-end">
                        <div class="inline-flex flex-col items-end gap-1 min-w-[120px]">
                            <span class="inline-flex items-center justify-center gap-1
                                         px-3 py-1.5 bg-gradient-to-br from-emerald-50 to-white
                                         border border-emerald-200/60 rounded-lg
                                         font-bold text-emerald-700 tabular-nums tracking-tight text-sm">
                                {{ number_format($revenue, 2) }}
                                <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                            </span>
                            @if($revenuePercent > 0)
                            <div class="w-24 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full
                                            bg-gradient-to-r from-emerald-500 to-teal-400
                                            transition-all duration-700 ease-out"
                                     style="width: {{ $revenuePercent }}%"></div>
                            </div>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="p-12 text-center">
                        <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200
                                    rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                            <i class="fas fa-box-open text-slate-400 text-xl"></i>
                        </div>
                        <p class="text-slate-700 font-semibold text-sm">لا توجد بيانات</p>
                        <p class="text-slate-500 text-xs mt-1">لم يتم تسجيل أي مبيعات في هذه الفترة</p>
                    </td>
                </tr>
                @endforelse
            </tbody>

            @if($totalProducts > 1)
            <tfoot>
                <tr class="bg-gradient-to-l from-slate-50 via-white to-slate-50
                           border-t-2 border-dashed border-slate-200">
                    <td colspan="2" class="px-5 py-4"><span class="font-bold text-slate-900 text-sm">الإجمالي</span></td>
                    <td class="px-5 py-4 text-center">
                        <span class="inline-flex items-center justify-center gap-1
                                     min-w-[52px] px-3 py-1 bg-slate-100 border border-slate-200
                                     rounded-lg font-bold text-slate-900 tabular-nums text-sm">
                            {{ number_format($totalSales) }}
                        </span>
                    </td>
                    <td class="px-5 py-4 text-end">
                        <span class="inline-flex items-center justify-center gap-1
                                     px-3 py-1.5 bg-gradient-to-br from-indigo-500 to-purple-600
                                     rounded-lg font-bold text-white tabular-nums tracking-tight text-sm
                                     shadow-md shadow-indigo-500/30">
                            {{ number_format($totalRevenue, 2) }}
                            <span class="text-[10px] text-indigo-100 font-normal">ر.س</span>
                        </span>
                    </td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="lg:hidden divide-y divide-slate-100">
        @forelse($topProducts as $index => $product)
        @php
            $rank = $index + 1;
            $rankConfig = match($rank) {
                1 => ['bg-gradient-to-br from-amber-400 to-amber-500',   'fa-crown', 'text-white'],
                2 => ['bg-gradient-to-br from-slate-300 to-slate-400',   'fa-medal', 'text-white'],
                3 => ['bg-gradient-to-br from-orange-400 to-orange-500', 'fa-award', 'text-white'],
                default => ['bg-slate-100', 'fa-hashtag', 'text-slate-500'],
            };
            $revenue = $product->total_revenue ?? 0;
            $revenuePercent = $totalRevenue > 0 ? ($revenue / $totalRevenue) * 100 : 0;
        @endphp
        <div class="p-3.5 sm:p-4 space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl {{ $rankConfig[0] }} shadow-sm
                            flex items-center justify-center shrink-0">
                    <i class="fas {{ $rankConfig[1] }} {{ $rankConfig[2] }} text-xs"></i>
                </div>
                <div class="w-10 h-10 rounded-lg
                            bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                    <i class="fas fa-box text-indigo-600 text-xs"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-slate-900 text-xs sm:text-sm line-clamp-2 leading-tight tracking-tight">
                        {{ $product->name }}
                    </p>
                    @if($revenuePercent > 0)
                    <p class="text-[10px] text-slate-500 mt-0.5 tabular-nums">
                        <i class="fas fa-percent text-[8px]"></i>
                        {{ number_format($revenuePercent, 1) }}% من الإيراد
                    </p>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5 text-center">
                    <p class="text-[9px] sm:text-[10px] text-slate-500 mb-0.5">المبيعات</p>
                    <p class="font-bold text-slate-900 tabular-nums text-sm sm:text-base">{{ number_format($product->total_sold) }}</p>
                </div>
                <div class="bg-gradient-to-br from-emerald-50/70 to-white
                            rounded-lg border border-emerald-200/60 p-2.5 text-center">
                    <p class="text-[9px] sm:text-[10px] text-emerald-700 mb-0.5">الإيراد</p>
                    <p class="font-bold text-emerald-700 tabular-nums text-sm sm:text-base">
                        {{ number_format($revenue, 2) }}
                        <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                    </p>
                </div>
            </div>
            @if($revenuePercent > 0)
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full rounded-full
                            bg-gradient-to-r from-emerald-500 to-teal-400
                            transition-all duration-700 ease-out"
                     style="width: {{ $revenuePercent }}%"></div>
            </div>
            @endif
        </div>
        @empty
        <div class="p-8 sm:p-12 text-center">
            <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200
                        rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                <i class="fas fa-box-open text-slate-400 text-xl"></i>
            </div>
            <p class="text-slate-700 font-semibold text-sm">لا توجد بيانات</p>
            <p class="text-slate-500 text-xs mt-1">لم يتم تسجيل أي مبيعات في هذه الفترة</p>
        </div>
        @endforelse

        @if($totalProducts > 1)
        <div class="p-3.5 sm:p-4 bg-gradient-to-l from-slate-50 via-white to-slate-50
                    border-t-2 border-dashed border-slate-200">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <span class="font-bold text-slate-900 text-sm">الإجمالي</span>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1
                                 px-3 py-1 bg-slate-100 border border-slate-200
                                 rounded-lg text-[11px] font-bold text-slate-700 tabular-nums">
                        <i class="fas fa-shopping-cart text-[9px]"></i>
                        {{ number_format($totalSales) }} قطعة
                    </span>
                    <span class="inline-flex items-center gap-1
                                 px-3 py-1.5 bg-gradient-to-br from-indigo-500 to-purple-600
                                 rounded-lg font-bold text-white tabular-nums tracking-tight text-sm
                                 shadow-md shadow-indigo-500/30">
                        {{ number_format($totalRevenue, 2) }}
                        <span class="text-[10px] text-indigo-100 font-normal">ر.س</span>
                    </span>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>