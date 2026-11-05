{{-- resources/views/reports/partials/customers.blade.php --}}

{{-- ═══════════════════════════════════════════════════════════════
     KPI Cards
═══════════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 md:gap-5 mb-4 sm:mb-6 md:mb-8">

    {{-- العملاء الجدد --}}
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
                    العملاء الجدد
                </p>
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/15 backdrop-blur-sm
                            ring-1 ring-white/20 flex items-center justify-center shrink-0">
                    <i class="fas fa-user-plus text-white text-xs sm:text-sm"></i>
                </div>
            </div>
            <p class="text-3xl sm:text-4xl md:text-5xl font-bold text-white tabular-nums tracking-tight leading-none">
                {{ number_format($newCustomers ?? 0) }}
            </p>
            <p class="text-[10px] sm:text-[11px] text-indigo-200 mt-2 flex items-center gap-1.5">
                <i class="far fa-calendar text-[9px]"></i>
                <span>خلال الفترة المحددة</span>
            </p>
        </div>
    </div>

    {{-- أعلى شراء --}}
    <div class="group bg-white rounded-2xl md:rounded-3xl
                border border-slate-200/70 shadow-sm
                hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-500/5
                hover:-translate-y-0.5
                p-4 sm:p-5 md:p-6 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                عملاء بأعلى شراء
            </p>
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl
                        bg-gradient-to-br from-emerald-50 to-emerald-100
                        ring-1 ring-emerald-200/50 flex items-center justify-center shrink-0
                        group-hover:scale-105 group-hover:ring-emerald-300 transition-all duration-300">
                <i class="fas fa-trophy text-emerald-600 text-xs sm:text-sm"></i>
            </div>
        </div>
        <p class="text-2xl sm:text-3xl md:text-4xl font-bold text-slate-900 tabular-nums tracking-tight leading-none">
            {{ number_format($topCustomers->count() ?? 0) }}
        </p>
        <p class="text-[10px] sm:text-[11px] text-emerald-600 mt-2 flex items-center gap-1.5">
            <i class="fas fa-star text-[9px]"></i>
            <span>الأكثر شراءً</span>
        </p>
    </div>

    {{-- إجمالي المشتريات --}}
    @php $totalPurchases = $topCustomers->sum('orders_sum_grand_total') ?? 0; @endphp
    <div class="group bg-white rounded-2xl md:rounded-3xl
                border border-slate-200/70 shadow-sm
                hover:border-amber-300 hover:shadow-lg hover:shadow-amber-500/5
                hover:-translate-y-0.5
                p-4 sm:p-5 md:p-6 transition-all duration-300">
        <div class="flex items-center justify-between mb-3">
            <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                إجمالي المبيعات
            </p>
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl
                        bg-gradient-to-br from-amber-50 to-amber-100
                        ring-1 ring-amber-200/50 flex items-center justify-center shrink-0
                        group-hover:scale-105 group-hover:ring-amber-300 transition-all duration-300">
                <i class="fas fa-coins text-amber-600 text-xs sm:text-sm"></i>
            </div>
        </div>
        <p class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
            {{ number_format($totalPurchases, 0) }}
        </p>
        <p class="text-[10px] sm:text-[11px] text-amber-600 mt-2 flex items-center gap-1.5">
            <i class="fas fa-chart-line text-[9px]"></i>
            <span>من كبار العملاء</span>
        </p>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     Top Customers Table / Cards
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
                <i class="fas fa-users text-white text-xs"></i>
            </div>
            <div class="min-w-0">
                <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                    كبار العملاء
                </h2>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                    {{ $topCustomers->count() }} عميل
                </p>
            </div>
        </div>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider w-16">#</th>
                    <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">العميل</th>
                    <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">إجمالي المشتريات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($topCustomers as $index => $customer)
                @php
                    $rank = $index + 1;
                    $rankConfig = match($rank) {
                        1 => ['bg-gradient-to-br from-amber-400 to-amber-500',   'fa-crown', 'text-white'],
                        2 => ['bg-gradient-to-br from-slate-300 to-slate-400',   'fa-medal', 'text-white'],
                        3 => ['bg-gradient-to-br from-orange-400 to-orange-500', 'fa-award', 'text-white'],
                        default => ['bg-slate-100', 'fa-hashtag', 'text-slate-500'],
                    };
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
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($customer->full_name ?? 'C') }}&background=6366f1&color=fff&size=100"
                                 alt="{{ $customer->full_name }}"
                                 class="w-10 h-10 rounded-full object-cover ring-2 ring-slate-100 shrink-0">
                            <p class="font-bold text-slate-900 text-sm truncate tracking-tight">
                                {{ $customer->full_name }}
                            </p>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 text-end">
                        <span class="inline-flex items-center justify-center gap-1
                                     px-3 py-1.5 bg-gradient-to-br from-indigo-50 to-white
                                     border border-indigo-200/60 rounded-lg
                                     font-bold text-indigo-700 tabular-nums tracking-tight text-sm">
                            {{ number_format($customer->orders_sum_grand_total ?? 0, 2) }}
                            <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="p-12 text-center">
                        <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200
                                    rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                            <i class="fas fa-users-slash text-slate-400 text-xl"></i>
                        </div>
                        <p class="text-slate-700 font-semibold text-sm">لا توجد بيانات</p>
                        <p class="text-slate-500 text-xs mt-1">لا يوجد عملاء بهذه الفترة</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Cards --}}
    <div class="lg:hidden divide-y divide-slate-100">
        @forelse($topCustomers as $index => $customer)
        @php
            $rank = $index + 1;
            $rankConfig = match($rank) {
                1 => ['bg-gradient-to-br from-amber-400 to-amber-500',   'fa-crown', 'text-white'],
                2 => ['bg-gradient-to-br from-slate-300 to-slate-400',   'fa-medal', 'text-white'],
                3 => ['bg-gradient-to-br from-orange-400 to-orange-500', 'fa-award', 'text-white'],
                default => ['bg-slate-100', 'fa-hashtag', 'text-slate-500'],
            };
        @endphp
        <div class="p-3.5 sm:p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl {{ $rankConfig[0] }} shadow-sm
                        flex items-center justify-center shrink-0">
                <i class="fas {{ $rankConfig[1] }} {{ $rankConfig[2] }} text-xs"></i>
            </div>
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($customer->full_name ?? 'C') }}&background=6366f1&color=fff&size=100"
                     alt="{{ $customer->full_name }}"
                     class="w-10 h-10 rounded-full object-cover ring-2 ring-slate-100 shrink-0">
                <p class="font-bold text-slate-900 text-xs sm:text-sm truncate tracking-tight">
                    {{ $customer->full_name }}
                </p>
            </div>
            <div class="text-end shrink-0">
                <p class="font-bold text-indigo-700 tabular-nums tracking-tight text-xs sm:text-sm">
                    {{ number_format($customer->orders_sum_grand_total ?? 0, 2) }}
                    <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                </p>
            </div>
        </div>
        @empty
        <div class="p-8 sm:p-12 text-center">
            <div class="w-14 h-14 mx-auto mb-3 bg-gradient-to-br from-slate-100 to-slate-200
                        rounded-2xl ring-1 ring-slate-200/50 flex items-center justify-center">
                <i class="fas fa-users-slash text-slate-400 text-xl"></i>
            </div>
            <p class="text-slate-700 font-semibold text-sm">لا توجد بيانات</p>
            <p class="text-slate-500 text-xs mt-1">لا يوجد عملاء بهذه الفترة</p>
        </div>
        @endforelse
    </div>
</div>