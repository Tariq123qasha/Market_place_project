@extends('layouts.app')
@section('title', 'إنشاء شحنة')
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
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">إنشاء شحنة</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2"><i class="fas fa-hashtag text-[9px]"></i> <span class="font-mono">{{ $subOrder->sub_order_number }}</span></p>
                    </div>
                </div>
                <a href="{{ route('branch.orders.show', $subOrder) }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs rounded-xl backdrop-blur-sm transition-all">
                    <i class="fas fa-arrow-right text-xs"></i>
                    <span>العودة للطلب</span>
                </a>
            </div>
        </div>

        <form action="{{ route('branch.shipments.store', $subOrder) }}" method="POST" class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            @csrf

            {{-- Shipping Info --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0"><i class="fas fa-box text-white text-[10px]"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">معلومات الشحن</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">شركة الشحن</label>
                        <select name="carrier_id" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                            <option value="">شحن يدوي</option>
                            @foreach($carriers as $carrier)
                            <option value="{{ $carrier->id }}">{{ $carrier->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">اسم طريقة الشحن <span class="text-rose-500">*</span></label>
                        <input type="text" name="shipping_method_name" required placeholder="شحن عادي، شحن سريع..." class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">تكلفة الشحن <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" name="shipping_cost" required placeholder="0.00" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">رقم التتبع</label>
                        <input type="text" name="tracking_number" placeholder="اختياري" dir="ltr" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm font-mono focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">رابط التتبع</label>
                        <input type="url" name="tracking_url" placeholder="https://..." dir="ltr" class="w-full min-h-[44px] px-4 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none">
                    </div>
                </div>
            </div>

            {{-- Items --}}
            <div class="p-4 sm:p-5 md:p-6 border-b border-slate-100">
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0"><i class="fas fa-cubes text-white text-[10px]"></i></div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">العناصر المشحونة</h2>
                </div>

                <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3 sm:p-4 divide-y divide-slate-200/60">
                    @foreach($subOrder->items as $index => $item)
                    <div class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                        <input type="checkbox" name="items[]" value="{{ $item->id }}" id="item_{{ $item->id }}" class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" checked>
                        <label for="item_{{ $item->id }}" class="flex-1 min-w-0 cursor-pointer">
                            <span class="font-bold text-slate-900 text-sm truncate block">{{ $item->product_name }}</span>
                            <span class="text-[10px] text-slate-500 font-bold">المطلوب: {{ $item->quantity }}</span>
                        </label>
                        <input type="number" name="quantities[{{ $index }}]" value="{{ $item->quantity }}" min="1" max="{{ $item->quantity }}" class="w-20 min-h-[40px] px-3 py-1 bg-white border-2 border-slate-200 rounded-lg text-center text-sm font-bold tabular-nums focus:border-indigo-400 outline-none">
                    </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-500 mt-2 font-bold flex items-start gap-1.5"><i class="fas fa-info-circle text-sky-500 mt-0.5"></i> <span>يمكنك إلغاء تحديد بعض العناصر للشحن الجزئي.</span></p>
            </div>

            <div class="p-4 sm:p-5 md:p-6 bg-slate-50/50">
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                    <i class="fas fa-truck text-xs"></i>
                    <span>إنشاء الشحنة</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection