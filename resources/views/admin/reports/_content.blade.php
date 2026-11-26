@php
    $currentRange = request('range', 'today');
    $rangeOptions = [
        'today' => ['label' => 'اليوم',  'icon' => 'fa-calendar-day'],
        'week'  => ['label' => 'أسبوع',  'icon' => 'fa-calendar-week'],
        'month' => ['label' => 'شهر',    'icon' => 'fa-calendar-alt'],
    ];

    // دمج المخططات في مصفوفة واحدة لتمريرها لـ x-charts-grid
    $chartItems = [
        ['id' => 'salesChart',       'title' => 'المبيعات خلال الفترة', 'height' => 'h-[300px]'],
        ['id' => 'statusChart',      'title' => 'الطلبات حسب الحالة',    'height' => 'h-[300px]'],
        ['id' => 'paymentChart',     'title' => 'توزيع طرق الدفع',       'height' => 'h-[300px]'],
        ['id' => 'topBranchesChart', 'title' => 'أفضل 5 فروع مبيعاً',    'height' => 'h-[300px]'],
        ['id' => 'topProductsChart', 'title' => 'أفضل 5 منتجات مبيعاً',  'height' => 'h-[300px]'],
    ];
@endphp

{{-- 1. Stats Grid --}}
<x-stats-grid :items="[
    ['id' => 'stat-users',    'title' => 'المستخدمين',   'value' => $stats['total_users'] ?? 0,    'icon' => 'fa-users',           'color' => 'indigo'],
    ['id' => 'stat-branches', 'title' => 'الفروع',       'value' => $stats['total_branches'] ?? 0, 'icon' => 'fa-store',           'color' => 'emerald'],
    ['id' => 'stat-products', 'title' => 'المنتجات',     'value' => $stats['total_products'] ?? 0, 'icon' => 'fa-box',             'color' => 'violet'],
    ['id' => 'stat-orders',   'title' => 'طلبات اليوم',  'value' => $stats['total_orders_today'] ?? 0, 'icon' => 'fa-shopping-cart', 'color' => 'amber'],
    ['id' => 'stat-revenue',  'title' => 'إيرادات اليوم','value' => round($stats['revenue_today'] ?? 0, 0), 'icon' => 'fa-money-bill-wave', 'color' => 'rose'],
]" />

{{-- 2. Charts Grid (5 Charts) --}}
<x-charts-grid :items="$chartItems" />

{{-- 3. Bottom Grid (Tables) --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
    {{-- أحدث الطلبات --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-4 border-b border-slate-100 pb-3">
            <i class="fas fa-clipboard-list text-indigo-500"></i>
            <h2 class="font-bold text-slate-900 text-sm">أحدث الطلبات</h2>
        </div>
        <div class="space-y-3">
            @forelse($recentOrders as $order)
                @if(is_object($order) && isset($order->order_number))
                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-100 hover:bg-slate-100 transition">
                    <div>
                        <p class="font-mono text-xs font-bold text-slate-800">{{ $order->order_number }}</p>
                        <p class="text-[10px] text-slate-500 mt-0.5">{{ $order->customer->user->full_name ?? '—' }}</p>
                    </div>
                    <div class="text-end">
                        <p class="font-bold text-slate-900 text-xs tabular-nums">{{ number_format($order->grand_total, 2) }} ر.س</p>
                        @include('partials.order-status-badge', ['status' => $order->status])
                    </div>
                </div>
                @endif
            @empty
                <p class="text-xs text-slate-500 text-center py-4">لا توجد طلبات.</p>
            @endforelse
        </div>
    </div>

    {{-- التنبيهات ومنخفضة المخزون --}}
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-4 border-b border-slate-100 pb-3">
            <i class="fas fa-bell text-rose-500"></i>
            <h2 class="font-bold text-slate-900 text-sm">التنبيهات</h2>
        </div>
        <div class="space-y-2">
            @forelse($alerts as $alert)
                @php $isDanger = $alert['type'] === 'danger'; @endphp
                <div class="flex items-center gap-2 p-2.5 rounded-lg border {{ $isDanger ? 'bg-rose-50 border-rose-100 text-rose-700' : 'bg-amber-50 border-amber-100 text-amber-700' }}">
                    <i class="fas {{ $isDanger ? 'fa-exclamation-circle' : 'fa-exclamation-triangle' }} text-xs"></i>
                    <span class="text-xs font-bold">{{ $alert['message'] }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-500 text-center py-4">لا توجد تنبيهات حالياً.</p>
            @endforelse
        </div>
    </div>
</div>