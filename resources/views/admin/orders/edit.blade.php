@extends('layouts.app')

@section('title', 'تعديل طلب ' . $order->order_number)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-edit text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تعديل طلب {{ $order->order_number }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i> <span>تعديل كميات وأسعار المنتجات</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.orders.show', $order) }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-eye text-xs"></i> <span>عرض الطلب</span>
                </a>
            </div>
        </div>

        {{-- ═══ Alerts ═══ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- ═══ Form ═══ --}}
        <form action="{{ route('admin.orders.update', $order) }}" method="POST" class="space-y-4 sm:space-y-6">
            @csrf @method('PUT')

            {{-- الطلبات الفرعية --}}
            @foreach($order->subOrders as $subOrder)
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0"><i class="fas fa-store text-white text-xs"></i></div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">{{ $subOrder->store->name ?? 'متجر' }}</h2>
                    </div>
                    <span class="text-xs text-slate-500 font-mono bg-slate-100 px-2 py-1 rounded-lg">{{ $subOrder->sub_order_number }}</span>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach($subOrder->items as $item)
                    <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center gap-4 hover:bg-slate-50/50 transition-colors">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <img src="{{ $item->product_image ?? 'https://placehold.co/40x40' }}" 
                                 class="w-12 h-12 rounded-xl object-cover bg-slate-100 ring-1 ring-slate-200/60 shrink-0" 
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='https://placehold.co/40x40';">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $item->product_name }}</p>
                                <p class="text-[11px] text-slate-500 font-mono mt-0.5">SKU: {{ $item->product_sku ?? '—' }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 sm:gap-6">
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-1 font-bold">الكمية</label>
                                <input type="number" name="items[{{ $item->id }}][quantity]" value="{{ $item->quantity }}" min="1" class="w-20 min-h-[40px] px-3 py-1 bg-slate-50 border border-slate-200 rounded-lg text-center text-sm font-bold focus:border-indigo-400 outline-none transition-all">
                            </div>
                            
                            <div>
                                <label class="block text-[10px] text-slate-500 mb-1 font-bold">سعر الوحدة</label>
                                <input type="number" step="0.01" name="items[{{ $item->id }}][unit_price]" value="{{ $item->unit_price }}" class="w-28 min-h-[40px] px-3 py-1 bg-slate-50 border border-slate-200 rounded-lg text-center text-sm font-bold focus:border-indigo-400 outline-none transition-all tabular-nums">
                            </div>

                            <div class="w-24 text-start lg:text-end">
                                <p class="text-[10px] text-slate-500 mb-1 font-bold">الإجمالي</p>
                                <span class="font-bold text-emerald-700 text-sm tabular-nums">{{ number_format($item->line_total, 2) }} <span class="text-[10px] font-normal text-slate-500">ر.س</span></span>
                            </div>

                            <button type="button" class="w-9 h-9 flex items-center justify-center bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-100 transition-colors" onclick="if(confirm('حذف هذا المنتج؟')) this.closest('div').remove()" title="حذف">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-100 text-end">
                    <span class="text-sm text-slate-600">إجمالي الطلب الفرعي: <strong class="text-slate-900 tabular-nums">{{ number_format($subOrder->grand_total, 2) }} ر.س</strong></span>
                </div>
            </div>
            @endforeach

            {{-- ملاحظات إدارية --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0"><i class="fas fa-sticky-note text-white text-xs"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">ملاحظات إدارية</h2>
                </div>
                <div class="p-4 sm:p-5">
                    <textarea name="admin_notes" rows="3" class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-50 outline-none transition-all resize-none">{{ $order->admin_notes }}</textarea>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col sm:flex-row gap-3">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] px-5 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all duration-300">
                    <i class="fas fa-save text-xs"></i> حفظ التعديلات
                </button>
                <a href="{{ route('admin.orders.show', $order) }}" class="inline-flex items-center justify-center min-h-[52px] px-6 py-3 bg-white text-slate-700 border border-slate-200 hover:bg-slate-100 font-bold text-sm rounded-xl active:scale-95 transition-all duration-200">إلغاء</a>
            </div>
        </form>
    </div>
</div>
@endsection