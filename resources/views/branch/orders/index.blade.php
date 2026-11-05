@extends('layouts.app')

@section('title', 'طلبات المتجر')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
  <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
      <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
      <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
      <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
          <div class="relative shrink-0">
            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
              <i class="fas fa-shopping-bag text-white text-base sm:text-xl"></i>
            </div>
          </div>
          <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">طلبات المتجر</h1>
            <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
              <i class="fas fa-info-circle text-[9px]"></i>
              <span>إدارة جميع طلبات متجرك</span>
            </p>
          </div>
        </div>
        <a href="{{ route('branch.orders.export', request()->query()) }}"
           class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all active:scale-95">
          <i class="fas fa-download text-xs group-hover:translate-y-1 transition-transform"></i>
          <span>تصدير CSV</span>
        </a>
      </div>
    </div>

    {{-- Filters --}}
    <form method="GET" class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-end">
        <div>
          <label class="block text-[10px] font-bold text-slate-700 mb-1">الحالة</label>
          <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
            <option value="">كل الحالات</option>
            @foreach(['pending' => 'قيد الانتظار', 'confirmed' => 'مؤكد', 'processing' => 'قيد التجهيز', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم', 'cancelled' => 'ملغي'] as $value => $label)
            <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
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

    {{-- List --}}
    <div class="space-y-3 sm:space-y-4">
      @forelse($subOrders as $subOrder)
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 overflow-hidden">
        <div class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3 sm:gap-4">

          {{-- Order Info --}}
          <div class="min-w-0 flex-1">
            <p class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-1 rounded-lg inline-block mb-1.5">{{ $subOrder->sub_order_number }}</p>
            <p class="font-bold text-slate-900 text-sm truncate">{{ $subOrder->order->customer->user->full_name ?? '—' }}</p>
            <p class="text-[10px] text-slate-500 tabular-nums mt-0.5">{{ $subOrder->created_at->format('Y-m-d H:i') }}</p>
          </div>

          {{-- Status --}}
          <div class="text-center">
            <p class="text-[10px] text-slate-500 font-bold mb-1">الحالة</p>
            @include('partials.order-status-badge', ['status' => $subOrder->status])
          </div>

          {{-- Shipments --}}
          <div class="text-center">
            <p class="text-[10px] text-slate-500 font-bold mb-1">الشحنات</p>
            <p class="font-bold text-slate-900 tabular-nums">{{ $subOrder->shipments_count }}</p>
          </div>

          {{-- Total --}}
          <div class="text-center">
            <p class="text-[10px] text-slate-500 font-bold mb-1">الإجمالي</p>
            <p class="font-bold text-emerald-600 tabular-nums text-sm">{{ number_format($subOrder->grand_total, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
          </div>

          {{-- Action --}}
          <a href="{{ route('branch.orders.show', $subOrder) }}"
             class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 hover:border-indigo-200 font-bold text-xs rounded-xl active:scale-95 transition-all w-full sm:w-auto">
            <i class="fas fa-eye text-[10px]"></i>
            <span>عرض التفاصيل</span>
          </a>
        </div>
      </div>
      @empty
      <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-12 text-center">
        <div class="w-20 h-20 mx-auto mb-4 bg-slate-100 rounded-2xl flex items-center justify-center"><i class="fas fa-shopping-bag text-slate-300 text-3xl"></i></div>
        <p class="text-slate-700 font-bold text-sm">لا توجد طلبات بعد</p>
      </div>
      @endforelse
    </div>

    @if($subOrders->hasPages())
    <div class="mt-4">{{ $subOrders->links() }}</div>
    @endif
  </div>
</div>
@endsection