@extends('layouts.app')
@section('title', 'أرباحي والعمولات')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
  <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 shadow-xl shadow-emerald-950/10 p-5 sm:p-6">
      <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
      <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-teal-500/15 rounded-full blur-3xl"></div>
      <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

      <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
          <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
              <i class="fas fa-coins text-white text-base sm:text-xl"></i>
            </div>
          </div>
          <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">أرباحي والعمولات</h1>
            <p class="text-[10px] sm:text-xs text-emerald-200 mt-0.5 flex items-center gap-2">
              <i class="fas fa-info-circle text-[9px]"></i>
              <span>تقرير مفصّل بالأرباح والعمولات</span>
            </p>
          </div>
        </div>
        <a href="{{ route('branch.commissions.export', request()->query()) }}"
           class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-emerald-50 text-emerald-700 font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all active:scale-95">
          <i class="fas fa-file-export text-xs group-hover:translate-x-1 transition-transform"></i>
          <span>تصدير CSV</span>
        </a>
      </div>
    </div>

    {{-- Summary Stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
        <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center"><i class="fas fa-chart-line text-white text-[9px]"></i></div><p class="text-[10px] text-slate-500 font-bold">إجمالي العائد</p></div>
        <p class="text-lg font-bold text-indigo-600 tabular-nums">{{ number_format($summary['total_earned'], 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
        <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 flex items-center justify-center"><i class="fas fa-receipt text-white text-[9px]"></i></div><p class="text-[10px] text-slate-500 font-bold">إجمالي التكلفة</p></div>
        <p class="text-lg font-bold text-slate-700 tabular-nums">{{ number_format($summary['total_cost'] ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
        <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center"><i class="fas fa-check-double text-white text-[9px]"></i></div><p class="text-[10px] text-slate-500 font-bold">الربح الحقيقي</p></div>
        <p class="text-lg font-bold text-emerald-600 tabular-nums">{{ number_format($summary['total_profit_after_cost'] ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
        <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center"><i class="fas fa-clock text-white text-[9px]"></i></div><p class="text-[10px] text-slate-500 font-bold">قيد التعليق</p></div>
        <p class="text-lg font-bold text-amber-600 tabular-nums">{{ number_format($summary['pending'], 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
        <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-gradient-to-br from-emerald-500 to-green-600 flex items-center justify-center"><i class="fas fa-wallet text-white text-[9px]"></i></div><p class="text-[10px] text-slate-500 font-bold">متاح للسحب</p></div>
        <p class="text-lg font-bold text-emerald-600 tabular-nums">{{ number_format($summary['available'], 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4">
        <div class="flex items-center gap-2 mb-2"><div class="w-7 h-7 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 flex items-center justify-center"><i class="fas fa-undo text-white text-[9px]"></i></div><p class="text-[10px] text-slate-500 font-bold">معكوس</p></div>
        <p class="text-lg font-bold text-rose-600 tabular-nums">{{ number_format($summary['reversed'], 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
      </div>
    </div>

    {{-- Filters --}}
    <form class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-end">
        <div>
          <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
          <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
            <option value="">كل الحالات</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>معلق</option>
            <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>متاح</option>
            <option value="withdrawn" {{ request('status') == 'withdrawn' ? 'selected' : '' }}>مسحوب</option>
            <option value="reversed" {{ request('status') == 'reversed' ? 'selected' : '' }}>معكوس</option>
          </select>
        </div>
        <div>
          <label class="block text-[10px] font-bold text-slate-700 mb-1">من تاريخ</label>
          <input type="date" name="date_from" value="{{ request('date_from') }}" dir="ltr" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
        </div>
        <div>
          <label class="block text-[10px] font-bold text-slate-700 mb-1">إلى تاريخ</label>
          <input type="date" name="date_to" value="{{ request('date_to') }}" dir="ltr" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
        </div>
        <button type="submit" class="min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
          <i class="fas fa-filter me-1.5 text-xs"></i> تصفية
        </button>
      </div>
    </form>

    {{-- Table --}}
    <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
      {{-- Desktop --}}
      <div class="hidden lg:block overflow-x-auto">
        <table class="w-full">
          <thead><tr class="bg-slate-50 border-b border-slate-200">
            <th class="px-4 py-3 text-start text-[11px] font-bold text-slate-500 uppercase">الطلب الفرعي</th>
            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase">إجمالي الطلب</th>
            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase">تكلفة المنتجات</th>
            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase">العمولة</th>
            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase">العائد</th>
            <th class="px-4 py-3 text-end text-[11px] font-bold text-slate-500 uppercase">الربح الحقيقي</th>
            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase">الحالة</th>
            <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 uppercase">التاريخ</th>
          </tr></thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($earnings as $earning)
            @php
              $statusConf = match($earning->status) {
                'available' => ['bg-emerald-100 text-emerald-700 ring-emerald-200/50', 'متاح', 'fa-check-circle'],
                'pending'   => ['bg-amber-100 text-amber-700 ring-amber-200/50', 'معلق', 'fa-clock'],
                'withdrawn' => ['bg-sky-100 text-sky-700 ring-sky-200/50', 'مسحوب', 'fa-arrow-up'],
                'reversed'  => ['bg-rose-100 text-rose-700 ring-rose-200/50', 'معكوس', 'fa-undo'],
                default => ['bg-slate-100 text-slate-600 ring-slate-200/50', $earning->status, 'fa-circle'],
              };
            @endphp
            <tr class="hover:bg-slate-50/70 transition-colors">
              <td class="px-4 py-3.5"><span class="font-mono text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg">{{ $earning->sub_order_id }}</span></td>
              <td class="px-4 py-3.5 text-end text-sm font-bold text-slate-800 tabular-nums">{{ number_format($earning->order_amount, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></td>
              <td class="px-4 py-3.5 text-end text-sm text-slate-600 tabular-nums">{{ number_format($earning->total_cost ?? 0, 2) }}</td>
              <td class="px-4 py-3.5 text-end text-sm text-rose-600 tabular-nums">{{ number_format($earning->commission_amount, 2) }}</td>
              <td class="px-4 py-3.5 text-end text-sm font-bold text-indigo-600 tabular-nums">{{ number_format($earning->earning_amount, 2) }}</td>
              <td class="px-4 py-3.5 text-end text-sm font-bold text-emerald-600 tabular-nums">{{ number_format($earning->profit_after_cost ?? 0, 2) }}</td>
              <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold ring-1 {{ $statusConf[0] }}">
                  <i class="fas {{ $statusConf[2] }} text-[8px]"></i>
                  <span>{{ $statusConf[1] }}</span>
                </span>
              </td>
              <td class="px-4 py-3.5 text-center text-[11px] text-slate-500 tabular-nums">{{ $earning->created_at->format('Y-m-d') }}</td>
            </tr>
            @empty
            <tr><td colspan="8" class="p-12 text-center"><div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-coins text-slate-400 text-2xl"></i></div><p class="text-slate-700 font-bold text-sm">لا توجد أرباح</p></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Mobile --}}
      <div class="lg:hidden divide-y divide-slate-100">
        @forelse($earnings as $earning)
        @php
          $statusConf = match($earning->status) {
            'available' => ['bg-emerald-100 text-emerald-700', 'متاح', 'fa-check-circle'],
            'pending'   => ['bg-amber-100 text-amber-700', 'معلق', 'fa-clock'],
            'withdrawn' => ['bg-sky-100 text-sky-700', 'مسحوب', 'fa-arrow-up'],
            'reversed'  => ['bg-rose-100 text-rose-700', 'معكوس', 'fa-undo'],
            default => ['bg-slate-100 text-slate-600', $earning->status, 'fa-circle'],
          };
        @endphp
        <div class="p-4 space-y-3">
          <div class="flex items-start justify-between gap-2">
            <span class="font-mono text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded">{{ $earning->sub_order_id }}</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $statusConf[0] }}"><i class="fas {{ $statusConf[2] }} text-[8px]"></i> {{ $statusConf[1] }}</span>
          </div>
          <div class="grid grid-cols-2 gap-2">
            <div class="bg-slate-50 border border-slate-200/60 rounded-lg p-2.5"><p class="text-[10px] text-slate-500 mb-0.5">إجمالي الطلب</p><p class="font-bold text-slate-800 text-xs tabular-nums">{{ number_format($earning->order_amount, 2) }}</p></div>
            <div class="bg-emerald-50 border border-emerald-200/60 rounded-lg p-2.5"><p class="text-[10px] text-emerald-700 mb-0.5">الربح الحقيقي</p><p class="font-bold text-emerald-700 text-xs tabular-nums">{{ number_format($earning->profit_after_cost ?? 0, 2) }}</p></div>
            <div class="bg-rose-50 border border-rose-200/60 rounded-lg p-2.5"><p class="text-[10px] text-rose-700 mb-0.5">العمولة</p><p class="font-bold text-rose-700 text-xs tabular-nums">{{ number_format($earning->commission_amount, 2) }}</p></div>
            <div class="bg-indigo-50 border border-indigo-200/60 rounded-lg p-2.5"><p class="text-[10px] text-indigo-700 mb-0.5">العائد</p><p class="font-bold text-indigo-700 text-xs tabular-nums">{{ number_format($earning->earning_amount, 2) }}</p></div>
          </div>
          <p class="text-[10px] text-slate-500 text-center tabular-nums">{{ $earning->created_at->format('Y-m-d') }}</p>
        </div>
        @empty
        <div class="p-8 text-center"><div class="w-14 h-14 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-coins text-slate-400 text-xl"></i></div><p class="text-slate-700 font-bold text-sm">لا توجد أرباح</p></div>
        @endforelse
      </div>

      @if($earnings->hasPages())
      <div class="p-4 border-t border-slate-100 bg-slate-50/50">{{ $earnings->links() }}</div>
      @endif
    </div>
  </div>
</div>
@endsection