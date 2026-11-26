@php
    $statItems = [
        ['id' => 'stat-total',    'title' => 'إجمالي الطلبات',  'value' => $stats['total'],                                    'icon' => 'fa-inbox',           'color' => 'indigo'],
        ['id' => 'stat-pending',  'title' => 'قيد المراجعة',    'value' => $stats['pending'],                                  'icon' => 'fa-clock',           'color' => 'amber'],
        ['id' => 'stat-approved', 'title' => 'مقبولة',          'value' => $stats['approved'],                                 'icon' => 'fa-check-circle',    'color' => 'emerald'],
        ['id' => 'stat-rejected', 'title' => 'مرفوضة',          'value' => $stats['rejected'],                                 'icon' => 'fa-times-circle',    'color' => 'rose'],
        ['id' => 'stat-refunded', 'title' => 'مستردة',          'value' => $stats['refunded'],                                 'icon' => 'fa-undo',            'color' => 'emerald'],
        ['id' => 'stat-amount',   'title' => 'إجمالي الاسترداد','value' => number_format($stats['total_refund'], 0),            'icon' => 'fa-money-bill-wave', 'color' => 'violet'],
        ['id' => 'stat-days',     'title' => 'متوسط المعالجة',  'value' => $stats['avg_days'] . ' يوم',                        'icon' => 'fa-hourglass-half',  'color' => 'sky'],
        ['id' => 'stat-rate',     'title' => 'نسبة القبول',     'value' => $approvalRate . '%',                                'icon' => 'fa-chart-line',      'color' => 'teal'],
    ];

    $chartItems = [
        ['id' => 'trendChart',   'title' => 'اتجاه الطلبات اليومي',       'height' => 'h-[300px]'],
        ['id' => 'statusChart',  'title' => 'توزيع الحالات',               'height' => 'h-[300px]'],
        ['id' => 'typeChart',    'title' => 'توزيع الأنواع',               'height' => 'h-[300px]'],
        ['id' => 'reasonsChart', 'title' => 'أعلى 5 أسباب للإرجاع',        'height' => 'h-[300px]'],
        ['id' => 'branchChart',  'title' => 'أعلى 5 فروع',                 'height' => 'h-[300px]'],
        ['id' => 'refundChart',  'title' => 'اتجاه مبالغ الاسترداد',       'height' => 'h-[300px]'],
        ['id' => 'rateChart',    'title' => 'معدل القبول مقابل الرفض',    'height' => 'h-[300px]'],
    ];
@endphp

{{-- 1. Stats Grid --}}
<x-stats-grid :items="$statItems" />

{{-- 2. Charts Grid (7) --}}
<x-charts-grid :items="$chartItems" />

{{-- 3. Recent Orders + Summary --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 mt-6">

    {{-- Recent Orders --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 to-white flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fas fa-shopping-cart text-indigo-500"></i> آخر الطلبات
            </h3>
            <a href="{{ route('admin.orders.index') }}" class="text-[11px] text-indigo-600 font-bold hover:underline">عرض الكل ←</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($recentOrders as $order)
                <div class="p-3.5 flex items-center justify-between hover:bg-slate-50/50 transition">
                    <div class="min-w-0">
                        <p class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded inline-block">{{ $order->order_number }}</p>
                        <p class="text-[11px] text-slate-600 mt-1 truncate">{{ $order->customer->user->full_name ?? '—' }}</p>
                    </div>
                    <div class="text-end shrink-0 ms-2">
                        <p class="font-bold text-emerald-700 text-sm tabular-nums">{{ number_format($order->grand_total, 2) }} ر.س</p>
                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $order->created_at->format('Y-m-d') }}</p>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500">لا توجد طلبات حديثة</div>
            @endforelse
        </div>
    </div>

    {{-- Quick Insights --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 to-white">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fas fa-lightbulb text-amber-500"></i> ملخص سريع
            </h3>
        </div>
        <div class="p-4 space-y-3 text-sm">
            <div class="flex items-center justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500 text-xs">نسبة الرفض</span>
                <span class="font-bold text-rose-600 tabular-nums">
                    {{ $stats['total'] > 0 ? round(($stats['rejected'] / $stats['total']) * 100) : 0 }}%
                </span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500 text-xs">نسبة الاسترداد</span>
                <span class="font-bold text-emerald-600 tabular-nums">
                    {{ $stats['total'] > 0 ? round(($stats['refunded'] / $stats['total']) * 100) : 0 }}%
                </span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-slate-100">
                <span class="text-slate-500 text-xs">نسبة الاستبدال</span>
                <span class="font-bold text-violet-600 tabular-nums">
                    {{ $stats['total'] > 0 ? round(($stats['replaced'] / $stats['total']) * 100) : 0 }}%
                </span>
            </div>
            <div class="flex items-center justify-between py-2">
                <span class="text-slate-500 text-xs">متوسط الاسترداد للطلب</span>
                <span class="font-bold text-slate-800 tabular-nums">
                    {{ $stats['total'] > 0 ? number_format($stats['total_refund'] / $stats['total'], 2) : '0.00' }} ر.س
                </span>
            </div>
        </div>
    </div>
</div>

{{-- 4. Returns Table (uses existing partial) --}}
<div class="mt-6 bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 to-white">
        <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
            <i class="fas fa-list-ul text-indigo-500"></i> قائمة المرتجعات في هذه الفترة
        </h3>
    </div>
    @include('admin.returns._table', ['returns' => $returns])
</div>