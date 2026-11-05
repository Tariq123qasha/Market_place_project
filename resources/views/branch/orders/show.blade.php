@extends('layouts.app')

@section('title', 'تفاصيل الطلب')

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
              <i class="fas fa-file-invoice text-white text-base sm:text-xl"></i>
            </div>
          </div>
          <div class="min-w-0">
            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">طلب {{ $subOrder->sub_order_number }}</h1>
            <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 font-mono">{{ $subOrder->created_at->format('Y-m-d H:i') }}</p>
          </div>
        </div>
        <a href="{{ route('branch.orders.index') }}"
           class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all">
          <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
          <span>كل الطلبات</span>
        </a>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">

      {{-- Main Column --}}
      <div class="lg:col-span-2 space-y-4 sm:space-y-6">

        {{-- Customer --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0"><i class="fas fa-user text-white text-[10px]"></i></div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">معلومات العميل</h2>
          </div>
          <div class="p-4 sm:p-5 space-y-3">
            <div class="flex justify-between items-start gap-3 text-sm"><span class="text-slate-500 font-bold">العميل</span><span class="font-bold text-slate-900 text-end">{{ $subOrder->order->customer->user->full_name ?? '—' }}</span></div>
            <div class="flex justify-between items-start gap-3 text-sm"><span class="text-slate-500 font-bold">البريد</span><span class="font-bold text-slate-900 text-end text-xs" dir="ltr">{{ $subOrder->order->customer->user->email ?? '—' }}</span></div>
            <div class="flex justify-between items-start gap-3 text-sm"><span class="text-slate-500 font-bold">الهاتف</span><span class="font-bold text-slate-900 text-end text-xs" dir="ltr">{{ $subOrder->order->customer->user->phone ?? '—' }}</span></div>
            <div class="pt-3 border-t border-slate-100"><p class="text-[11px] text-slate-500 font-bold mb-1">العنوان</p><p class="text-xs text-slate-800 leading-relaxed">{{ $subOrder->order->shippingAddress?->full_address ?? '—' }}</p></div>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
              <span class="text-slate-500 font-bold text-sm">الحالة</span>
              @include('partials.order-status-badge', ['status' => $subOrder->status])
            </div>
            <div class="flex justify-between items-center text-sm">
              <span class="text-slate-500 font-bold">حالة الدفع</span>
              <span class="font-bold {{ $subOrder->order->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">{{ $subOrder->order->payment_status === 'paid' ? 'مدفوع' : 'معلق' }}</span>
            </div>
          </div>
        </div>

        {{-- Items --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0"><i class="fas fa-box text-white text-[10px]"></i></div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">المنتجات</h2>
          </div>
          <div class="divide-y divide-slate-100">
            @foreach($subOrder->items as $item)
            <div class="p-4 flex items-center gap-3">
              <img src="{{ $item->product_image ?? 'https://placehold.co/50x50' }}" class="w-12 h-12 rounded-lg object-cover bg-slate-100 border border-slate-200/60" decoding="async" onerror="this.onerror=null;this.src='https://placehold.co/50x50?text=؟';">
              <div class="flex-1 min-w-0">
                <p class="font-bold text-slate-900 text-sm truncate">{{ $item->product_name }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">{{ $item->quantity }} × {{ number_format($item->unit_price, 2) }} ر.س</p>
              </div>
              <span class="font-bold text-slate-900 text-sm tabular-nums shrink-0">{{ number_format($item->line_total, 2) }} ر.س</span>
            </div>
            @endforeach
          </div>
        </div>

        {{-- Shipments --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0"><i class="fas fa-truck text-white text-[10px]"></i></div>
              <h2 class="font-bold text-slate-900 text-sm sm:text-base">الشحنات</h2>
            </div>
            <a href="{{ route('branch.shipments.create', $subOrder) }}" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow-md active:scale-95 transition-all">
              <i class="fas fa-plus text-[10px]"></i> إنشاء شحنة
            </a>
          </div>
          <div class="p-4 sm:p-5 space-y-3">
            @forelse($subOrder->shipments as $shipment)
            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3 sm:p-4">
              <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                <p class="font-mono text-xs font-bold text-slate-800">{{ $shipment->shipment_number }}</p>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $shipment->status === 'delivered' ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-100 text-sky-700' }}">{{ $shipment->status }}</span>
              </div>
              <p class="text-[11px] text-slate-600 mb-2"><i class="fas fa-barcode text-slate-400 text-[9px] me-1"></i> رقم التتبع: <span class="font-mono font-bold">{{ $shipment->tracking_number ?? 'غير متوفر' }}</span></p>
              <a href="{{ route('branch.shipments.show', $shipment) }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 hover:text-indigo-700">
                عرض التفاصيل <i class="fas fa-arrow-left text-[8px]"></i>
              </a>
            </div>
            @empty
            <div class="text-center py-6"><div class="w-12 h-12 mx-auto mb-2 bg-slate-100 rounded-xl flex items-center justify-center"><i class="fas fa-truck text-slate-400"></i></div><p class="text-slate-500 text-xs">لا توجد شحنات بعد</p></div>
            @endforelse
          </div>
        </div>

        {{-- Status History --}}
        @if($subOrder->statusHistory->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0"><i class="fas fa-history text-white text-[10px]"></i></div>
            <h2 class="font-bold text-slate-900 text-sm sm:text-base">سجل الحالة</h2>
          </div>
          <div class="p-4 sm:p-5">
            <div class="relative border-s-2 border-slate-200 ms-3 space-y-4">
              @foreach($subOrder->statusHistory as $history)
              <div class="relative ps-5">
                <span class="absolute -start-[7px] top-1.5 w-3 h-3 bg-indigo-500 rounded-full ring-4 ring-white"></span>
                <div class="flex flex-wrap items-center gap-2 text-xs mb-1">
                  <span class="font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $history->new_status }}</span>
                  <span class="text-slate-500 tabular-nums">{{ $history->created_at->format('Y-m-d H:i') }}</span>
                </div>
                @if($history->comment)<p class="text-[11px] text-slate-600 bg-slate-50 p-2 rounded-lg mt-1">{{ $history->comment }}</p>@endif
              </div>
              @endforeach
            </div>
          </div>
        </div>
        @endif
      </div>

      {{-- Sidebar --}}
      <div class="space-y-4 sm:space-y-6">

        {{-- Amounts --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0"><i class="fas fa-coins text-white text-[10px]"></i></div>
            <h2 class="font-bold text-slate-900 text-sm">المبالغ</h2>
          </div>
          <div class="p-4 space-y-3 text-sm">
            <div class="flex justify-between items-center"><span class="text-slate-500 font-bold">الإجمالي</span><span class="font-bold text-indigo-600 tabular-nums">{{ number_format($subOrder->grand_total, 2) }} ر.س</span></div>
            <div class="flex justify-between items-center"><span class="text-slate-500 font-bold">العمولة ({{ $subOrder->commission_rate }}%)</span><span class="font-bold text-rose-600 tabular-nums">{{ number_format($subOrder->commission_amount, 2) }} ر.س</span></div>
            <div class="flex justify-between items-center pt-3 border-t border-slate-100"><span class="text-slate-700 font-bold">صافي الربح</span><span class="font-bold text-emerald-600 tabular-nums">{{ number_format($subOrder->branch_earning, 2) }} ر.س</span></div>
          </div>
        </div>

        {{-- Update Status --}}
        @if(!in_array($subOrder->status, ['delivered', 'cancelled']))
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0"><i class="fas fa-sync-alt text-white text-[10px]"></i></div>
            <h2 class="font-bold text-slate-900 text-sm">تحديث الحالة</h2>
          </div>
          <form action="{{ route('branch.orders.update-status', $subOrder) }}" method="POST" class="p-4 space-y-3">
            @csrf
            <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none">
              @foreach(['confirmed','processing','shipped','delivered'] as $st)
              <option value="{{ $st }}" {{ $subOrder->status === $st ? 'selected' : '' }}>{{ $st }}</option>
              @endforeach
            </select>
            <input type="text" name="comment" placeholder="ملاحظة (اختياري)" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-emerald-400 focus:bg-white outline-none">
            <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-500/30 active:scale-95 transition-all">تحديث</button>
          </form>
        </div>
        @endif

        {{-- Reject --}}
        @if(in_array($subOrder->status, ['pending', 'confirmed']))
        <div class="bg-white rounded-2xl md:rounded-3xl border border-rose-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-rose-100 bg-gradient-to-l from-rose-50 via-white to-rose-50/30 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-[10px]"></i></div>
            <h2 class="font-bold text-rose-900 text-sm">رفض الطلب</h2>
          </div>
          <form action="{{ route('branch.orders.reject', $subOrder) }}" method="POST" class="p-4 space-y-3">
            @csrf
            <textarea name="reason" placeholder="سبب الرفض (إلزامي)" class="w-full px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-rose-400 focus:bg-white outline-none resize-none" rows="3" required></textarea>
            <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm rounded-xl shadow-md shadow-rose-500/30 active:scale-95 transition-all">رفض الطلب</button>
          </form>
        </div>
        @endif

        {{-- Invoice --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
          <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-600 to-slate-800 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0"><i class="fas fa-file-invoice text-white text-[10px]"></i></div>
            <h2 class="font-bold text-slate-900 text-sm">الفاتورة</h2>
          </div>
          <div class="p-4">
            <a href="{{ route('branch.orders.invoice', $subOrder) }}" class="w-full inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm rounded-xl shadow-md active:scale-95 transition-all">
              <i class="fas fa-download text-xs"></i>
              <span>تنزيل PDF</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection