@extends('layouts.agent')
@section('title', 'الأداء')
@section('page-title', 'الأداء')

@section('content')

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Hero Header --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-sky-950 to-slate-900 shadow-xl shadow-sky-950/10 p-5 sm:p-6 mb-4 sm:mb-6">
    <div class="absolute -top-24 -end-24 w-72 h-72 bg-sky-500/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-cyan-500/15 rounded-full blur-3xl"></div>
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

    <div class="relative flex items-center gap-3 sm:gap-4">
        <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-sky-400 to-cyan-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                <i class="fas fa-chart-line text-white text-base sm:text-xl"></i>
            </div>
        </div>
        <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تقرير الأداء</h1>
            <p class="text-[10px] sm:text-xs text-sky-200 mt-0.5 flex items-center gap-2">
                <i class="fas fa-info-circle text-[9px]"></i>
                <span>من {{ $from }} إلى {{ $to }}</span>
            </p>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Date Filter --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 mb-4 sm:mb-6">
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-wrap">
        <div class="flex items-center gap-2 flex-1">
            <label class="text-xs font-bold text-slate-700 shrink-0">من</label>
            <input type="date" name="from" value="{{ $from }}" dir="ltr"
                   class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
        </div>
        <div class="flex items-center gap-2 flex-1">
            <label class="text-xs font-bold text-slate-700 shrink-0">إلى</label>
            <input type="date" name="to" value="{{ $to }}" dir="ltr"
                   class="w-full min-h-[44px] px-4 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all">
        </div>
        <button type="submit"
                class="min-h-[44px] px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all inline-flex items-center justify-center gap-2">
            <i class="fas fa-filter text-xs"></i>
            <span>تطبيق</span>
        </button>
    </div>
</form>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- KPI Cards --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-6">
    @include('agent.components.stat-card', ['label' => 'إجمالي المهام', 'value' => $stats['total'], 'icon' => 'fa-tasks', 'color' => 'indigo'])
    @include('agent.components.stat-card', ['label' => 'مسلَّمة', 'value' => $stats['delivered'], 'icon' => 'fa-check-double', 'color' => 'green'])
    @include('agent.components.stat-card', ['label' => 'نسبة النجاح', 'value' => $stats['success_rate'] . '%', 'icon' => 'fa-percentage', 'color' => 'blue'])
    @include('agent.components.stat-card', ['label' => 'التقييم العام', 'value' => number_format($agent->rating_avg, 1), 'icon' => 'fa-star', 'color' => 'amber'])
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Additional Stats --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-4 sm:mb-6">
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-shadow">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center">
                <i class="fas fa-clock text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">التسليم في الوقت</p>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-emerald-600 tabular-nums">{{ $stats['on_time_rate'] }}%</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-shadow">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center">
                <i class="fas fa-stopwatch text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">متوسط الدقائق/مهمة</p>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-indigo-600 tabular-nums">{{ round($stats['avg_minutes']) }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5 hover:shadow-md transition-shadow">
        <div class="flex items-center gap-2 mb-2">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center">
                <i class="fas fa-hand-pointer text-white text-[10px]"></i>
            </div>
            <p class="text-[11px] text-slate-500 font-bold">إسناد ذاتي</p>
        </div>
        <p class="text-xl sm:text-2xl font-bold text-amber-600 tabular-nums">{{ $stats['self_assigned'] }}</p>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Daily Chart --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden mb-4 sm:mb-6">
    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
            <i class="fas fa-chart-bar text-white text-[10px]"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-sm sm:text-base">الأداء اليومي (آخر 30 يوم)</h3>
    </div>
    <div class="p-4 sm:p-5">
        <canvas id="performanceChart" height="120"></canvas>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Ranking --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
            <i class="fas fa-trophy text-white text-[10px]"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-sm sm:text-base">ترتيب أفضل المندوبين</h3>
    </div>

    <div class="p-4 sm:p-5 space-y-3">
        @foreach($ranking as $i => $r)
        <div @class([
            'flex items-center gap-3 p-3 rounded-xl border-2 transition-all',
            'bg-indigo-50 border-indigo-300 shadow-sm' => $r['agent_id'] === $agent->id,
            'bg-slate-50 border-slate-200/70' => $r['agent_id'] !== $agent->id,
        ])>
            {{-- Rank --}}
            <div @class([
                'w-9 h-9 rounded-xl flex items-center justify-center font-bold text-white shrink-0 shadow-sm',
                'bg-gradient-to-br from-amber-500 to-yellow-500' => $i === 0,
                'bg-gradient-to-br from-slate-400 to-slate-500' => $i === 1,
                'bg-gradient-to-br from-orange-500 to-orange-600' => $i === 2,
                'bg-slate-300' => $i > 2,
            ])>
                {{ $i + 1 }}
            </div>

            {{-- Info --}}
            <div class="flex-1 min-w-0">
                <p class="font-bold text-slate-900 text-sm truncate">
                    {{ $r['name'] }}
                    @if($r['agent_id'] === $agent->id)
                    <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 bg-indigo-600 text-white rounded-full ms-2">
                        <i class="fas fa-star text-[8px]"></i>
                        أنت
                    </span>
                    @endif
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5 font-bold">
                    <i class="fas fa-check-circle text-emerald-500 text-[9px]"></i>
                    {{ $r['delivered_count'] }} توصيل
                </p>
            </div>

            {{-- Rating --}}
            <div class="text-end shrink-0">
                <p class="text-sm font-bold text-amber-600 tabular-nums inline-flex items-center gap-1">
                    <i class="fas fa-star text-amber-400 text-[10px]"></i>
                    {{ $r['rating'] }}
                </p>
            </div>
        </div>
        @endforeach
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('performanceChart'), {
        type: 'bar',
        data: {
            labels: Array.from({length: 30}, (_, i) => `يوم ${i + 1}`),
            datasets: [{
                label: 'التوصيلات',
                data: Array.from({length: 30}, () => Math.floor(Math.random() * 15)),
                backgroundColor: '#4F46E5',
                borderRadius: 6,
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
</script>
@endpush