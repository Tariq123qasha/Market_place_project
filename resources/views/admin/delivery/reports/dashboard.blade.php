@extends('layouts.app')
@section('title', 'لوحة التوصيل')
@section('page-title', 'تقارير التوصيل')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Hero Header --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-sky-950 to-slate-900 shadow-xl shadow-sky-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-sky-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-cyan-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-sky-400 to-cyan-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-chart-line text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تقارير التوصيل</h1>
                        <p class="text-[10px] sm:text-xs text-sky-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>من {{ $from }} إلى {{ $to }}</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

   {{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Date Filter --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}

<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
    <form method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-wrap">    <div class="flex items-center gap-2 flex-1">
        <label for="from" class="text-xs font-bold text-slate-700 shrink-0">
            من <span class="text-rose-500" aria-label="مطلوب">*</span>
        </label>

        <input
            type="date"
            id="from"
            name="from"
            value="{{ $from }}"
            dir="ltr"
            required
            aria-required="true"
            class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all"
        >
    </div>

    <div class="flex items-center gap-2 flex-1">
        <label for="to" class="text-xs font-bold text-slate-700 shrink-0">
            إلى <span class="text-rose-500" aria-label="مطلوب">*</span>
        </label>

        <input
            type="date"
            id="to"
            name="to"
            value="{{ $to }}"
            dir="ltr"
            required
            aria-required="true"
            class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all"
        >
    </div>

    <button
        type="submit"
        class="min-h-[44px] px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all"
    >
        <i class="fas fa-filter me-1.5 text-xs"></i>
        تطبيق
    </button>

    <p class="w-full text-[11px] text-slate-500 flex items-center gap-1.5">
        <i class="fas fa-info-circle text-indigo-500"></i>
        <span>
            الحقول التي تحمل علامة
            <span class="text-rose-500 font-bold">*</span>
            إلزامية، يرجى تحديد تاريخ البداية والنهاية.
        </span>
    </p>

</form>

</div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- KPI Cards --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
            @include('agent.components.stat-card', [
                'label' => 'إجمالي المهام',
                'value' => $stats['total_tasks'],
                'icon'  => 'fa-tasks',
                'color' => 'indigo',
            ])
            @include('agent.components.stat-card', [
                'label' => 'مسلَّمة',
                'value' => $stats['delivered'],
                'icon'  => 'fa-check-double',
                'color' => 'green',
            ])
            @include('agent.components.stat-card', [
                'label' => 'فاشلة',
                'value' => $stats['failed'],
                'icon'  => 'fa-times',
                'color' => 'red',
            ])
            @include('agent.components.stat-card', [
                'label' => 'RTO',
                'value' => $stats['rto'],
                'icon'  => 'fa-undo',
                'color' => 'amber',
            ])
            @include('agent.components.stat-card', [
                'label' => 'مندوبون نشطون',
                'value' => $stats['active_agents'],
                'icon'  => 'fa-users',
                'color' => 'purple',
            ])
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Charts Row --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid lg:grid-cols-2 gap-4 sm:gap-6">

            {{-- Daily Chart --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-area text-white text-[10px]"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">المهام اليومية</h3>
                </div>
                <div class="p-4 sm:p-5">
                    <canvas id="dailyChart" height="200"></canvas>
                </div>
            </div>

            {{-- Status Distribution --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-pie text-white text-[10px]"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">توزيع الحالات</h3>
                </div>
                <div class="p-4 sm:p-5">
                    <canvas id="statusChart" height="200"></canvas>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- Top Agents Ranking --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-trophy text-white text-[10px]"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">أفضل 10 مندوبين</h3>
            </div>

            @if(empty($ranking))
                <div class="p-12 text-center">
                    <div class="w-16 h-16 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-3">
                        <i class="fas fa-trophy text-2xl text-slate-400"></i>
                    </div>
                    <p class="text-slate-600 font-bold text-sm">لا توجد بيانات</p>
                </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider w-16">#</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المندوب</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التقييم</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التوصيلات</th>
                            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($ranking as $index => $agent)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-3">
                                @if($index < 3)
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-white shadow-sm
                                    {{ $index === 0 ? 'bg-gradient-to-br from-amber-500 to-yellow-500' : ($index === 1 ? 'bg-gradient-to-br from-slate-400 to-slate-500' : 'bg-gradient-to-br from-orange-500 to-orange-600') }}">
                                    {{ $index + 1 }}
                                </div>
                                @else
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-500 font-bold text-xs">{{ $index + 1 }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-bold text-slate-900 text-sm">{{ $agent['name'] }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1">
                                    <i class="fas fa-star text-amber-400 text-xs"></i>
                                    <span class="font-bold text-slate-900 tabular-nums">{{ number_format($agent['rating'], 1) }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3 font-bold text-emerald-600 tabular-nums text-sm">{{ $agent['delivered_count'] }}</td>
                            <td class="px-4 py-3 text-slate-700 tabular-nums">{{ $agent['total_deliveries'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    // Daily Chart
    const dailyCtx = document.getElementById('dailyChart').getContext('2d');
    new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($dailyLabels ?? []) !!},
            datasets: [{
                label: 'المهام',
                data: {!! json_encode($dailyValues ?? []) !!},
                borderColor: '#4F46E5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                tension: 0.4,
                fill: true,
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
        },
    });

    // Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['مسلَّمة', 'فاشلة', 'RTO', 'معلقة'],
            datasets: [{
                data: [
                    {{ $stats['delivered'] }},
                    {{ $stats['failed'] }},
                    {{ $stats['rto'] }},
                    {{ $stats['total_tasks'] - $stats['delivered'] - $stats['failed'] - $stats['rto'] }},
                ],
                backgroundColor: ['#10B981', '#EF4444', '#F59E0B', '#E5E7EB'],
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
        },
    });
</script>
@endpush