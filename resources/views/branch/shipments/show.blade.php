@extends('layouts.app')
@section('title', 'تفاصيل الشحنة')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8 max-w-4xl">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-truck text-white text-base sm:text-xl"></i></div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight font-mono truncate">{{ $shipment->shipment_number }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2"><i class="fas fa-clock text-[9px]"></i> <span class="tabular-nums">{{ $shipment->created_at->format('Y-m-d H:i') }}</span></p>
                    </div>
                </div>
                @include('branch.shipments.partials.status-badge', ['status' => $shipment->status])
            </div>
        </div>

        {{-- Main Info --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0"><i class="fas fa-info-circle text-white text-[10px]"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">معلومات أساسية</h2>
            </div>
            <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-2.5">
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">الطلب</span>
                        <span class="font-mono font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded">{{ $shipment->subOrder->sub_order_number ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">شركة الشحن</span>
                        <span class="font-bold text-slate-800">{{ $shipment->carrier->display_name ?? 'شحن يدوي' }}</span>
                    </div>
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">طريقة الشحن</span>
                        <span class="font-bold text-slate-800">{{ $shipment->shipping_method_name }}</span>
                    </div>
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">التكلفة</span>
                        <span class="font-bold text-emerald-600 tabular-nums">{{ number_format($shipment->shipping_cost, 2) }} ر.س</span>
                    </div>
                </div>
                <div class="space-y-2.5">
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">رقم التتبع</span>
                        <span class="font-mono font-bold text-slate-800 text-xs" dir="ltr">{{ $shipment->tracking_number ?? 'غير متوفر' }}</span>
                    </div>
                    @if($shipment->tracking_url)
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">رابط التتبع</span>
                        <a href="{{ $shipment->tracking_url }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-2 py-1 rounded transition">
                            <i class="fas fa-external-link-alt text-[9px]"></i> فتح
                        </a>
                    </div>
                    @endif
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">تاريخ الإنشاء</span>
                        <span class="font-bold text-slate-800 tabular-nums text-xs">{{ $shipment->created_at->format('Y-m-d H:i') }}</span>
                    </div>
                    @if($shipment->delivered_at)
                    <div class="flex justify-between items-center gap-2 text-sm">
                        <span class="text-slate-500 font-bold">تاريخ التسليم</span>
                        <span class="font-bold text-emerald-600 tabular-nums text-xs">{{ $shipment->delivered_at->format('Y-m-d H:i') }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Items --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0"><i class="fas fa-cubes text-white text-[10px]"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">العناصر المشحونة</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($shipment->items as $shipmentItem)
                <div class="p-4 flex justify-between items-center gap-3">
                    <span class="text-sm font-bold text-slate-800 truncate">{{ $shipmentItem->orderItem->product_name ?? '—' }}</span>
                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 text-indigo-700 rounded-full text-[11px] font-bold">
                        <i class="fas fa-cube text-[9px]"></i>
                        <span class="tabular-nums">{{ $shipmentItem->quantity }}</span>
                    </span>
                </div>
                @empty
                <div class="p-8 text-center text-slate-500 font-bold text-sm">لا توجد عناصر</div>
                @endforelse
            </div>
        </div>

        {{-- Update Status --}}
        @if(!in_array($shipment->status, ['delivered', 'cancelled', 'returned']))
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-emerald-50 via-white to-emerald-50/30 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0"><i class="fas fa-sync-alt text-white text-[10px]"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">تحديث الحالة</h2>
            </div>
            <form action="{{ route('branch.shipments.update-status', $shipment) }}" method="POST" class="p-4 sm:p-5 space-y-3">
                @csrf
                <select name="status" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    @foreach([
                        'pending' => 'قيد الانتظار',
                        'label_created' => 'تم إنشاء البوليصة',
                        'picked_up' => 'تم الاستلام',
                        'in_transit' => 'في الطريق',
                        'out_for_delivery' => 'جاري التوصيل',
                        'delivered' => 'تم التسليم',
                        'failed_delivery' => 'فشل التوصيل',
                        'returned' => 'مرتجع',
                        'cancelled' => 'ملغي',
                    ] as $value => $label)
                    <option value="{{ $value }}" {{ $shipment->status == $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <textarea name="note" placeholder="ملاحظة (اختياري)" class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none resize-none" rows="2"></textarea>
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-l from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-check text-xs"></i>
                    <span>تحديث</span>
                </button>
            </form>
        </div>
        @endif

        {{-- Tracking Events --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0"><i class="fas fa-history text-white text-[10px]"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">أحداث التتبع</h2>
            </div>
            <div class="p-4 sm:p-5">
                <div class="relative border-s-2 border-slate-200 ms-3 space-y-4">
                    @forelse($shipment->trackingEvents as $event)
                    <div class="relative ps-5">
                        <span class="absolute -start-[7px] top-1.5 w-3 h-3 bg-indigo-500 rounded-full ring-4 ring-white"></span>
                        <div class="flex flex-wrap items-center gap-2 text-xs mb-1">
                            <span class="font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded tabular-nums">{{ $event->event_timestamp->format('Y-m-d H:i') }}</span>
                        </div>
                        <p class="text-sm text-slate-700 leading-relaxed">{{ $event->description ?? $event->status }}</p>
                    </div>
                    @empty
                    <div class="text-center py-6"><div class="w-12 h-12 mx-auto mb-2 bg-slate-100 rounded-xl flex items-center justify-center"><i class="fas fa-history text-slate-400"></i></div><p class="text-slate-500 text-xs font-bold">لا توجد أحداث</p></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection