@extends('layouts.app')

@section('title', 'لوحة تحكم الفرع - التقارير')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-chart-line text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">لوحة تحكم المتجر</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                            <i class="fas fa-clock text-[9px]"></i>
                            <span class="tabular-nums">{{ now()->format('Y-m-d H:i') }}</span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span>آخر تحديث</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('reports.index') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all active:scale-95">
                    <i class="fas fa-file-alt text-xs group-hover:scale-110 transition-transform"></i>
                    <span>التقارير</span>
                </a>
            </div>
        </div>

        {{-- Stats --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
            {{-- Products --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-box text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">إجمالي المنتجات</p>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['total_products'] ?? 0) }}</p>
            </div>

            {{-- Active Products --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                        <i class="fas fa-check-circle text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">المنتجات النشطة</p>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-emerald-600 tabular-nums">{{ number_format($stats['active_products'] ?? 0) }}</p>
            </div>

            {{-- Orders --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-all">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-orange-500 to-amber-600 shadow-md shadow-orange-500/30 flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">إجمالي الطلبات</p>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['total_orders'] ?? 0) }}</p>
            </div>

            {{-- Revenue --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-all">
                <div class="flex items-center justify-between gap-1 mb-2">
                    <div class="flex items-center gap-2">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-white text-[10px]"></i>
                        </div>
                        <p class="text-[11px] text-slate-500 font-bold">إيرادات الشهر</p>
                    </div>
                    @if(isset($stats['revenue_growth']))
                    <span @class([
                        'text-[10px] font-bold px-1.5 py-0.5 rounded-md tabular-nums shrink-0',
                        'bg-emerald-100 text-emerald-700' => $stats['revenue_growth'] >= 0,
                        'bg-rose-100 text-rose-700' => $stats['revenue_growth'] < 0,
                    ])>{{ $stats['revenue_growth'] >= 0 ? '+' : '' }}{{ $stats['revenue_growth'] }}%</span>
                    @endif
                </div>
                <p class="text-lg sm:text-xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['revenue_this_month'] ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
            </div>

            {{-- Rating --}}
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-all col-span-2 md:col-span-1">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center">
                        <i class="fas fa-star text-white text-[10px]"></i>
                    </div>
                    <p class="text-[11px] text-slate-500 font-bold">التقييم</p>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($stats['average_rating'] ?? 0, 1) }}</p>
                <p class="text-[10px] text-slate-500 font-bold mt-0.5 tabular-nums">{{ $stats['total_reviews'] ?? 0 }} مراجعة</p>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-wrap">
                <span class="text-xs font-bold text-slate-700 shrink-0">النطاق الزمني:</span>

                @foreach(['today' => 'اليوم', 'week' => 'أسبوع', 'month' => 'شهر'] as $val => $label)
                <button type="submit" name="range" value="{{ $val }}"
                        @class([
                            'min-h-[40px] px-4 py-2 rounded-xl text-sm font-bold transition-all',
                            'bg-gradient-to-l from-indigo-600 to-purple-600 text-white shadow-md shadow-indigo-500/30' => request('range') === $val,
                            'bg-slate-100 text-slate-700 hover:bg-slate-200 active:scale-95' => request('range') !== $val,
                        ])>
                    {{ $label }}
                </button>
                @endforeach

                <div class="flex items-center gap-2 flex-wrap">
                    <input type="date" name="date_from" value="{{ request('date_from') }}" dir="ltr"
                           class="min-h-[40px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    <span class="text-slate-500 text-sm">إلى</span>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" dir="ltr"
                           class="min-h-[40px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    <button type="submit" name="range" value="custom"
                            class="min-h-[40px] px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm rounded-xl active:scale-95 transition-all">
                        تطبيق
                    </button>
                </div>
            </div>
        </form>

        {{-- Charts Row --}}
        <div class="grid lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- Sales Chart --}}
            <div class="lg:col-span-2 bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-line text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">المبيعات</h2>
                </div>
                <div class="p-4 sm:p-5 relative" style="height: 300px;">
                    <canvas id="branchSalesChart"></canvas>
                </div>
            </div>

            {{-- Orders by Status --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-pie text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">الطلبات حسب الحالة</h2>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="relative" style="height: 250px;">
                        <canvas id="branchOrdersChart"></canvas>
                    </div>
                    <div class="mt-4 space-y-2">
                        @foreach($ordersByStatus['labels'] as $index => $label)
                        <div class="flex items-center justify-between text-xs sm:text-sm">
                            <span class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full shrink-0" style="background: {{ $ordersByStatus['colors'][$index] ?? '#ddd' }}"></span>
                                <span class="font-bold text-slate-700">{{ $label }}</span>
                            </span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $ordersByStatus['data'][$index] ?? 0 }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Earnings Summary --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-amber-200/60 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center"><i class="fas fa-clock text-amber-600 text-[10px]"></i></div>
                    <p class="text-[10px] text-slate-500 font-bold">أرباح معلقة</p>
                </div>
                <p class="text-lg sm:text-2xl font-bold text-amber-600 tabular-nums">{{ number_format($earningsSummary['pending'] ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200/60 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center"><i class="fas fa-wallet text-emerald-600 text-[10px]"></i></div>
                    <p class="text-[10px] text-slate-500 font-bold">أرباح متاحة</p>
                </div>
                <p class="text-lg sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ number_format($earningsSummary['available'] ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center"><i class="fas fa-receipt text-slate-600 text-[10px]"></i></div>
                    <p class="text-[10px] text-slate-500 font-bold">إجمالي التكلفة</p>
                </div>
                <p class="text-lg sm:text-2xl font-bold text-slate-700 tabular-nums">{{ number_format($earningsSummary['total_cost'] ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
            </div>
            <div class="bg-white rounded-2xl border border-teal-200/60 shadow-sm p-4 sm:p-5">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-teal-100 flex items-center justify-center"><i class="fas fa-trending-up text-teal-600 text-[10px]"></i></div>
                    <p class="text-[10px] text-slate-500 font-bold">الربح الحقيقي</p>
                </div>
                <p class="text-lg sm:text-2xl font-bold text-teal-600 tabular-nums">{{ number_format($earningsSummary['total_profit'] ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
            </div>
        </div>

        {{-- Bottom Row --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">

            {{-- Top Products --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-purple-500 to-pink-600 shadow-md shadow-purple-500/30 flex items-center justify-center shrink-0"><i class="fas fa-box text-white text-[10px]"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">أعلى المنتجات مبيعاً</h2>
                </div>
                <div class="p-4 sm:p-5 space-y-2.5">
                    @forelse($topProducts as $product)
                        @if(is_object($product) && isset($product->name))
                        <div class="flex items-center justify-between gap-2 p-3 bg-slate-50 border border-slate-200/60 rounded-xl hover:bg-slate-100/70 transition-colors">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <span class="w-8 h-8 bg-gradient-to-br from-purple-500 to-pink-600 text-white rounded-lg flex items-center justify-center text-xs font-bold shrink-0 shadow-sm tabular-nums">{{ $loop->iteration }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-slate-900 text-xs truncate">{{ $product->name }}</p>
                                    <p class="text-[10px] text-slate-500 tabular-nums font-bold">{{ $product->total_sold ?? 0 }} عملية بيع</p>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-purple-600 tabular-nums shrink-0">{{ number_format($product->total_revenue ?? 0, 2) }} <span class="text-[9px] font-normal">ر.س</span></span>
                        </div>
                        @endif
                    @empty
                    <div class="text-center py-6"><i class="fas fa-box-open text-slate-300 text-2xl mb-2"></i><p class="text-slate-500 text-xs font-bold">لا توجد بيانات</p></div>
                    @endforelse
                </div>
            </div>

            {{-- Recent Orders --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0"><i class="fas fa-shopping-bag text-white text-[10px]"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">أحدث الطلبات</h2>
                </div>
                <div class="p-4 sm:p-5 space-y-2.5">
                    @forelse($recentOrders as $subOrder)
                    <div class="flex items-center justify-between gap-2 p-3 bg-slate-50 border border-slate-200/60 rounded-xl hover:bg-slate-100/70 transition-colors">
                        <div class="min-w-0 flex-1">
                            <p class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded inline-block mb-1">{{ $subOrder->sub_order_number ?? '—' }}</p>
                            <p class="text-xs text-slate-600 truncate font-bold">{{ $subOrder->order->customer->user->full_name ?? '—' }}</p>
                        </div>
                        <span class="font-bold text-xs text-emerald-600 tabular-nums shrink-0">{{ number_format($subOrder->grand_total ?? 0, 2) }} <span class="text-[9px] font-normal">ر.س</span></span>
                    </div>
                    @empty
                    <div class="text-center py-6"><i class="fas fa-shopping-bag text-slate-300 text-2xl mb-2"></i><p class="text-slate-500 text-xs font-bold">لا توجد طلبات</p></div>
                    @endforelse
                </div>
            </div>

            {{-- Recent Reviews --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0"><i class="fas fa-star text-white text-[10px]"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">أحدث المراجعات</h2>
                </div>
                <div class="p-4 sm:p-5 space-y-2.5">
                    @forelse($recentReviews as $review)
                        @if(is_object($review))
                        <div class="p-3 bg-slate-50 border border-slate-200/60 rounded-xl">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="font-bold text-xs text-slate-800 truncate">{{ $review->customer->user->full_name ?? 'عميل' }}</span>
                                <div class="flex gap-0.5 shrink-0">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fas fa-star text-[10px] {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-300' }}"></i>
                                    @endfor
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-600 line-clamp-2 leading-relaxed">{{ $review->content ?? $review->title }}</p>
                        </div>
                        @endif
                    @empty
                    <div class="text-center py-6"><i class="fas fa-star text-slate-300 text-2xl mb-2"></i><p class="text-slate-500 text-xs font-bold">لا توجد مراجعات</p></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let branchSalesChartInstance = null;
    let branchOrdersChartInstance = null;

    document.addEventListener('DOMContentLoaded', function() {
        if (branchSalesChartInstance) branchSalesChartInstance.destroy();
        if (branchOrdersChartInstance) branchOrdersChartInstance.destroy();

        const salesLabels = @json($salesChart['labels'] ?? []);
        const salesData = @json($salesChart['datasets'][0]['data'] ?? []);

        const salesCtx = document.getElementById('branchSalesChart');
        if (salesCtx && salesLabels.length > 0) {
            branchSalesChartInstance = new Chart(salesCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: salesLabels,
                    datasets: [{
                        label: 'المبيعات',
                        data: salesData,
                        borderColor: '#FF9800',
                        backgroundColor: 'rgba(255, 152, 0, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        const statusLabels = @json($ordersByStatus['labels'] ?? []);
        const statusData = @json($ordersByStatus['data'] ?? []);
        const statusColors = @json($ordersByStatus['colors'] ?? []);

        const statusCtx = document.getElementById('branchOrdersChart');
        if (statusCtx && statusLabels.length > 0) {
            branchOrdersChartInstance = new Chart(statusCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: statusColors
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
</script>
@endpush