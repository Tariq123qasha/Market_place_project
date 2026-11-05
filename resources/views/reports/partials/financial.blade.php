{{-- resources/views/reports/partials/financial.blade.php --}}

@php
    /* ═══════════════════════════════════════════════════════════════
       ✅ طرق الدفع — كلاسات Tailwind كاملة (إصلاح production build)
    ═══════════════════════════════════════════════════════════════ */
    $paymentMethods = [
        'cash_on_delivery' => [
            'label'      => 'الدفع عند الاستلام',
            'icon'       => 'fa-hand-holding-usd',
            'iconBg'     => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
            'iconRing'   => 'ring-1 ring-emerald-200/50',
            'iconColor'  => 'text-emerald-600',
            'textColor'  => 'text-emerald-700',
            'badgeBg'    => 'bg-gradient-to-br from-emerald-50 to-white',
            'badgeBorder'=> 'border border-emerald-200/60',
            'barFrom'    => 'from-emerald-500',
            'barTo'      => 'to-emerald-400',
        ],
        'wallet' => [
            'label'      => 'المحفظة الإلكترونية',
            'icon'       => 'fa-wallet',
            'iconBg'     => 'bg-gradient-to-br from-indigo-50 to-indigo-100',
            'iconRing'   => 'ring-1 ring-indigo-200/50',
            'iconColor'  => 'text-indigo-600',
            'textColor'  => 'text-indigo-700',
            'badgeBg'    => 'bg-gradient-to-br from-indigo-50 to-white',
            'badgeBorder'=> 'border border-indigo-200/60',
            'barFrom'    => 'from-indigo-500',
            'barTo'      => 'to-indigo-400',
        ],
        'card' => [
            'label'      => 'بطاقة ائتمانية',
            'icon'       => 'fa-credit-card',
            'iconBg'     => 'bg-gradient-to-br from-blue-50 to-blue-100',
            'iconRing'   => 'ring-1 ring-blue-200/50',
            'iconColor'  => 'text-blue-600',
            'textColor'  => 'text-blue-700',
            'badgeBg'    => 'bg-gradient-to-br from-blue-50 to-white',
            'badgeBorder'=> 'border border-blue-200/60',
            'barFrom'    => 'from-blue-500',
            'barTo'      => 'to-blue-400',
        ],
        'moyasar' => [
            'label'      => 'بطاقة (Moyasar)',
            'icon'       => 'fa-credit-card',
            'iconBg'     => 'bg-gradient-to-br from-violet-50 to-violet-100',
            'iconRing'   => 'ring-1 ring-violet-200/50',
            'iconColor'  => 'text-violet-600',
            'textColor'  => 'text-violet-700',
            'badgeBg'    => 'bg-gradient-to-br from-violet-50 to-white',
            'badgeBorder'=> 'border border-violet-200/60',
            'barFrom'    => 'from-violet-500',
            'barTo'      => 'to-violet-400',
        ],
        'hyperpay' => [
            'label'      => 'بطاقة (HyperPay)',
            'icon'       => 'fa-credit-card',
            'iconBg'     => 'bg-gradient-to-br from-purple-50 to-purple-100',
            'iconRing'   => 'ring-1 ring-purple-200/50',
            'iconColor'  => 'text-purple-600',
            'textColor'  => 'text-purple-700',
            'badgeBg'    => 'bg-gradient-to-br from-purple-50 to-white',
            'badgeBorder'=> 'border border-purple-200/60',
            'barFrom'    => 'from-purple-500',
            'barTo'      => 'to-purple-400',
        ],
        'tap' => [
            'label'      => 'بطاقة (Tap)',
            'icon'       => 'fa-credit-card',
            'iconBg'     => 'bg-gradient-to-br from-cyan-50 to-cyan-100',
            'iconRing'   => 'ring-1 ring-cyan-200/50',
            'iconColor'  => 'text-cyan-600',
            'textColor'  => 'text-cyan-700',
            'badgeBg'    => 'bg-gradient-to-br from-cyan-50 to-white',
            'badgeBorder'=> 'border border-cyan-200/60',
            'barFrom'    => 'from-cyan-500',
            'barTo'      => 'to-cyan-400',
        ],
        'paytabs' => [
            'label'      => 'بطاقة (PayTabs)',
            'icon'       => 'fa-credit-card',
            'iconBg'     => 'bg-gradient-to-br from-teal-50 to-teal-100',
            'iconRing'   => 'ring-1 ring-teal-200/50',
            'iconColor'  => 'text-teal-600',
            'textColor'  => 'text-teal-700',
            'badgeBg'    => 'bg-gradient-to-br from-teal-50 to-white',
            'badgeBorder'=> 'border border-teal-200/60',
            'barFrom'    => 'from-teal-500',
            'barTo'      => 'to-teal-400',
        ],
    ];

    $defaultMethod = [
        'label'      => null,
        'icon'       => 'fa-money-bill',
        'iconBg'     => 'bg-gradient-to-br from-slate-50 to-slate-100',
        'iconRing'   => 'ring-1 ring-slate-200/50',
        'iconColor'  => 'text-slate-600',
        'textColor'  => 'text-slate-700',
        'badgeBg'    => 'bg-gradient-to-br from-slate-50 to-white',
        'badgeBorder'=> 'border border-slate-200/60',
        'barFrom'    => 'from-slate-500',
        'barTo'      => 'to-slate-400',
    ];

    /* ═══════════════════════════════════════════════════════════════
       الإجماليات
    ═══════════════════════════════════════════════════════════════ */
    $netRevenue     = ($commissions ?? 0) - ($refunds ?? 0);
    $totalPayments  = collect($payments)->sum('total') ?? 0;
    $refundRate     = ($commissions ?? 0) > 0
        ? (($refunds ?? 0) / ($commissions ?? 0)) * 100
        : 0;

    /* ═══════════════════════════════════════════════════════════════
       ✅ صافي الإيراد — كلاسات كاملة
    ═══════════════════════════════════════════════════════════════ */
    $netIsPositive = $netRevenue >= 0;
    $netConfig = $netIsPositive ? [
        'hoverBorder'    => 'hover:border-emerald-300',
        'hoverShadow'    => 'hover:shadow-lg hover:shadow-emerald-500/5',
        'iconBg'         => 'bg-gradient-to-br from-emerald-50 to-emerald-100',
        'iconRing'       => 'ring-1 ring-emerald-200/50',
        'iconColor'      => 'text-emerald-600',
        'hoverIconRing'  => 'group-hover:ring-emerald-300',
        'textColor'      => 'text-emerald-600',
    ] : [
        'hoverBorder'    => 'hover:border-rose-300',
        'hoverShadow'    => 'hover:shadow-lg hover:shadow-rose-500/5',
        'iconBg'         => 'bg-gradient-to-br from-rose-50 to-rose-100',
        'iconRing'       => 'ring-1 ring-rose-200/50',
        'iconColor'      => 'text-rose-600',
        'hoverIconRing'  => 'group-hover:ring-rose-300',
        'textColor'      => 'text-rose-600',
    ];
@endphp

{{-- ═══════════════════════════════════════════════════════════════
     1. KPI Cards
═══════════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-5 mb-4 sm:mb-6 md:mb-8">

    {{-- إجمالي العمولات (Featured) --}}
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
                    إجمالي العمولات
                </p>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/15 backdrop-blur-sm
                            ring-1 ring-white/20 flex items-center justify-center shrink-0">
                    <i class="fas fa-coins text-white text-xs sm:text-sm"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl md:text-4xl font-bold text-white tabular-nums tracking-tight leading-none truncate">
                {{ number_format($commissions ?? 0, 2) }}
            </p>
            <p class="text-[10px] sm:text-[11px] text-indigo-200 mt-2 flex items-center gap-1.5">
                <i class="fas fa-chart-line text-[9px]"></i>
                <span>العمولات المُحصَّلة</span>
            </p>
        </div>
    </div>

    {{-- إجمالي المستردات --}}
    <div class="group bg-white rounded-2xl md:rounded-3xl
                border border-slate-200/70 shadow-sm
                hover:border-rose-300 hover:shadow-lg hover:shadow-rose-500/5
                hover:-translate-y-0.5
                p-4 sm:p-5 md:p-6 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                إجمالي المستردات
            </p>
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl
                        bg-gradient-to-br from-rose-50 to-rose-100
                        ring-1 ring-rose-200/50 flex items-center justify-center shrink-0
                        group-hover:scale-105 group-hover:ring-rose-300 transition-all duration-300">
                <i class="fas fa-undo text-rose-600 text-xs sm:text-sm"></i>
            </div>
        </div>
        <p class="text-2xl sm:text-3xl md:text-4xl font-bold text-rose-600 tabular-nums tracking-tight leading-none truncate">
            {{ number_format($refunds ?? 0, 2) }}
        </p>
        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-2 flex items-center gap-1.5">
            <i class="fas fa-percent text-[9px]"></i>
            <span>نسبة الاسترداد <strong class="text-rose-600 tabular-nums">{{ number_format($refundRate, 1) }}%</strong></span>
        </p>
    </div>

    {{-- صافي الإيراد (محسوب) --}}
    <div class="group bg-white rounded-2xl md:rounded-3xl
                border border-slate-200/70 shadow-sm
                {{ $netConfig['hoverBorder'] }} {{ $netConfig['hoverShadow'] }}
                hover:-translate-y-0.5
                p-4 sm:p-5 md:p-6 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                صافي الإيراد
            </p>
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl
                        {{ $netConfig['iconBg'] }} {{ $netConfig['iconRing'] }}
                        flex items-center justify-center shrink-0
                        group-hover:scale-105 {{ $netConfig['hoverIconRing'] }} transition-all duration-300">
                <i class="fas fa-chart-pie {{ $netConfig['iconColor'] }} text-xs sm:text-sm"></i>
            </div>
        </div>
        <p class="text-2xl sm:text-3xl md:text-4xl font-bold {{ $netConfig['textColor'] }} tabular-nums tracking-tight leading-none truncate">
            {{ number_format($netRevenue, 2) }}
        </p>
        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-2 flex items-center gap-1.5">
            <i class="fas fa-calculator text-[9px]"></i>
            <span>العمولات − المستردات</span>
        </p>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     2. Payment Methods Breakdown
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
                <i class="fas fa-credit-card text-white text-xs"></i>
            </div>
            <div class="min-w-0">
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                    المدفوعات حسب الطريقة
                </h2>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                    {{ collect($payments)->count() }} طريقة دفع
                </p>
            </div>
        </div>

        @if($totalPayments > 0)
        <div class="shrink-0 inline-flex items-center gap-2
                    px-3 py-1.5 bg-gradient-to-br from-indigo-50 to-white
                    border border-indigo-200/60 rounded-xl">
            <i class="fas fa-coins text-indigo-500 text-[10px]"></i>
            <span class="text-[10px] sm:text-xs font-bold text-indigo-700 tabular-nums">
                {{ number_format($totalPayments, 2) }}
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
                    <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">طريقة الدفع</th>
                    <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">الإجمالي</th>
                    <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">النسبة</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($payments as $payment)
                @php
                    $methodCfg = $paymentMethods[$payment->payment_method] ?? array_merge($defaultMethod, ['label' => $payment->payment_method]);
                    $percentage = $totalPayments > 0 ? ($payment->total / $totalPayments) * 100 : 0;
                @endphp
                <tr class="group hover:bg-slate-50/70 transition-colors duration-200">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg
                                        {{ $methodCfg['iconBg'] }} {{ $methodCfg['iconRing'] }}
                                        flex items-center justify-center shrink-0
                                        group-hover:scale-105 transition-transform duration-300">
                                <i class="fas {{ $methodCfg['icon'] }} {{ $methodCfg['iconColor'] }} text-xs"></i>
                            </div>
                            <span class="font-bold text-slate-900 text-sm truncate">{{ $methodCfg['label'] }}</span>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 text-end">
                        <span class="inline-flex items-center justify-center gap-1
                                     px-3 py-1.5 {{ $methodCfg['badgeBg'] }} {{ $methodCfg['badgeBorder'] }}
                                     rounded-lg font-bold {{ $methodCfg['textColor'] }} tabular-nums tracking-tight text-sm">
                            {{ number_format($payment->total, 2) }}
                            <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                        </span>
                    </td>
                    <td class="px-5 py-3.5 text-end">
                        <div class="inline-flex flex-col items-end gap-1 min-w-[80px]">
                            <span class="text-[11px] font-bold text-slate-700 tabular-nums">{{ number_format($percentage, 1) }}%</span>
                            <div class="w-20 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full
                                            bg-gradient-to-r {{ $methodCfg['barFrom'] }} {{ $methodCfg['barTo'] }}
                                            transition-all duration-700 ease-out"
                                     style="width: {{ $percentage }}%"></div>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="p-12 text-center">
                        <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200
                                    rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                            <i class="fas fa-credit-card text-slate-400 text-xl"></i>
                        </div>
                        <p class="text-slate-700 font-semibold text-sm">لا توجد بيانات</p>
                        <p class="text-slate-500 text-xs mt-1">لم يتم تسجيل أي دفعات في هذه الفترة</p>
                    </td>
                </tr>
                @endforelse
            </tbody>

            @if(collect($payments)->count() > 1)
            <tfoot>
                <tr class="bg-gradient-to-l from-slate-50 via-white to-slate-50
                           border-t-2 border-dashed border-slate-200">
                    <td class="px-5 py-4"><span class="font-bold text-slate-900 text-sm">الإجمالي</span></td>
                    <td class="px-5 py-4 text-end">
                        <span class="inline-flex items-center justify-center gap-1
                                     px-3 py-1.5 bg-gradient-to-br from-indigo-500 to-purple-600
                                     rounded-lg font-bold text-white tabular-nums tracking-tight text-sm
                                     shadow-md shadow-indigo-500/30">
                            {{ number_format($totalPayments, 2) }}
                            <span class="text-[10px] text-indigo-100 font-normal">ر.س</span>
                        </span>
                    </td>
                    <td class="px-5 py-4 text-end">
                        <span class="text-[11px] font-bold text-slate-500">100%</span>
                    </td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="lg:hidden divide-y divide-slate-100">
        @forelse($payments as $payment)
        @php
            $methodCfg = $paymentMethods[$payment->payment_method] ?? array_merge($defaultMethod, ['label' => $payment->payment_method]);
            $percentage = $totalPayments > 0 ? ($payment->total / $totalPayments) * 100 : 0;
        @endphp
        <div class="p-3.5 sm:p-4 space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl {{ $methodCfg['iconBg'] }} {{ $methodCfg['iconRing'] }}
                            flex items-center justify-center shrink-0">
                    <i class="fas {{ $methodCfg['icon'] }} {{ $methodCfg['iconColor'] }} text-xs"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-slate-900 text-xs sm:text-sm truncate tracking-tight">{{ $methodCfg['label'] }}</p>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                        <i class="fas fa-percent text-[8px]"></i> {{ number_format($percentage, 1) }}%
                    </p>
                </div>
                <div class="text-end shrink-0">
                    <p class="font-bold {{ $methodCfg['textColor'] }} tabular-nums tracking-tight text-sm sm:text-base">
                        {{ number_format($payment->total, 2) }}
                        <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                    </p>
                </div>
            </div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full rounded-full
                            bg-gradient-to-r {{ $methodCfg['barFrom'] }} {{ $methodCfg['barTo'] }}
                            transition-all duration-700 ease-out"
                     style="width: {{ $percentage }}%"></div>
            </div>
        </div>
        @empty
        <div class="p-8 sm:p-12 text-center">
            <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200
                        rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                <i class="fas fa-credit-card text-slate-400 text-xl"></i>
            </div>
            <p class="text-slate-700 font-semibold text-sm">لا توجد بيانات</p>
            <p class="text-slate-500 text-xs mt-1">لم يتم تسجيل أي دفعات في هذه الفترة</p>
        </div>
        @endforelse

        @if(collect($payments)->count() > 1)
        <div class="p-3.5 sm:p-4 bg-gradient-to-l from-slate-50 via-white to-slate-50
                    border-t-2 border-dashed border-slate-200">
            <div class="flex items-center justify-between gap-3">
                <span class="font-bold text-slate-900 text-sm">الإجمالي</span>
                <span class="inline-flex items-center gap-1
                             px-3 py-1.5 bg-gradient-to-br from-indigo-500 to-purple-600
                             rounded-lg font-bold text-white tabular-nums tracking-tight text-sm
                             shadow-md shadow-indigo-500/30">
                    {{ number_format($totalPayments, 2) }}
                    <span class="text-[10px] text-indigo-100 font-normal">ر.س</span>
                </span>
            </div>
        </div>
        @endif
    </div>
</div>