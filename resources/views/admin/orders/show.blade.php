@extends('layouts.app')

@section('title', 'تفاصيل الطلب')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            
            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center"><i class="fas fa-file-invoice text-white text-base sm:text-xl"></i></div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $order->order_number }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-calendar text-[9px]"></i> <span class="tabular-nums">{{ $order->created_at->format('Y-m-d H:i') }}</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.orders.index') }}" class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i> كل الطلبات
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
            
            {{-- العمود الأيسر: معلومات وتحديث الحالة --}}
            <div class="space-y-4 sm:space-y-6 lg:col-span-1">
                
                {{-- معلومات الطلب --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-info-circle text-indigo-500"></i>
                        <h2 class="font-bold text-slate-900 text-sm">معلومات الطلب</h2>
                    </div>
                    <div class="p-4 space-y-3 text-sm">
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-slate-500 font-medium">العميل</span>
                            <span class="font-bold text-slate-900 text-end">{{ $order->customer->user->full_name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-slate-500 font-medium">البريد</span>
                            <span class="font-bold text-slate-900 text-end text-xs" dir="ltr">{{ $order->customer->user->email ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-slate-500 font-medium">الهاتف</span>
                            <span class="font-bold text-slate-900 text-end text-xs" dir="ltr">{{ $order->customer->user->phone ?? '—' }}</span>
                        </div>
                        <div class="border-t border-slate-100 my-2"></div>
                        <div>
                            <span class="text-slate-500 font-medium block mb-1">عنوان الشحن</span>
                            <p class="font-bold text-slate-900 text-xs leading-relaxed">{{ $order->shippingAddress?->full_address ?? '—' }}</p>
                        </div>
                        <div class="border-t border-slate-100 my-2"></div>
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-slate-500 font-medium">طريقة الدفع</span>
                            <span class="font-bold text-slate-900">{{ $order->payment_method }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-2">
                            <span class="text-slate-500 font-medium">حالة الدفع</span>
                            <span class="font-bold text-slate-900">{{ $order->payment_status }}</span>
                        </div>
                    </div>
                </div>

                {{-- تحديث الحالة --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center"><i class="fas fa-sync-alt text-white text-[10px]"></i></div>
                        <h3 class="font-bold text-slate-900 text-sm">تحديث الحالة</h3>
                    </div>
                    <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" class="p-4 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1.5">الحالة</label>
                            <select name="status" class="w-full min-h-[44px] px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none transition-all">
                                @foreach(['confirmed','processing','shipped','delivered','cancelled'] as $st)
                                <option value="{{ $st }}" {{ $order->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1.5">ملاحظات</label>
                            <textarea name="admin_notes" rows="2" class="w-full px-3 py-2 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm focus:border-indigo-400 focus:bg-white outline-none resize-none">{{ $order->admin_notes }}</textarea>
                        </div>
                        <button type="submit" class="w-full min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-md active:scale-95 transition-all">تحديث</button>
                    </form>
                </div>
            </div>

            {{-- العمود الأيمن: الطلبات الفرعية وسجل الحالة --}}
            <div class="space-y-4 sm:space-y-6 lg:col-span-2">
                
                {{-- الطلبات الفرعية --}}
                <div class="space-y-4">
                    @foreach($order->subOrders as $subOrder)
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                        <div class="p-4 border-b border-slate-100 bg-slate-50 flex justify-between items-center gap-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center"><i class="fas fa-store text-indigo-600 text-xs"></i></div>
                                <h2 class="font-bold text-slate-900 text-sm">{{ $subOrder->branch->store->name ?? 'متجر' }} <span class="text-slate-400 font-normal text-xs">({{ $subOrder->sub_order_number }})</span></h2>
                            </div>
                            <div>@include('partials.order-status-badge', ['status' => $subOrder->status])</div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($subOrder->items as $item)
                            <div class="p-4 flex justify-between items-center gap-3">
                                <span class="text-sm text-slate-700 font-medium">{{ $item->product_name }} <span class="text-slate-400 text-xs ms-1">× {{ $item->quantity }}</span></span>
                                <span class="text-sm font-bold text-slate-900 tabular-nums">{{ number_format($item->line_total, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                            </div>
                            @endforeach
                        </div>

                        <div class="p-4 bg-slate-50 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3">
                            <span class="font-bold text-sm text-slate-900">إجمالي: <span class="text-emerald-600 tabular-nums">{{ number_format($subOrder->grand_total, 2) }} ر.س</span></span>
                            <a href="{{ route('admin.orders.invoice', $subOrder) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 text-indigo-600 hover:bg-indigo-50 rounded-lg text-xs font-bold transition"><i class="fas fa-file-pdf"></i> فاتورة PDF</a>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- سجل الحالة --}}
                @if($order->statusHistory->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="fas fa-history text-slate-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm">سجل الطلب</h3>
                    </div>
                    <div class="p-4">
                        <div class="relative border-s-2 border-slate-100 ms-3 space-y-6">
                            @foreach($order->statusHistory as $history)
                            <div class="relative ps-6">
                                <span class="absolute -start-[7px] top-1.5 w-3 h-3 bg-indigo-500 rounded-full ring-4 ring-white"></span>
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded">{{ $history->new_status }}</span>
                                    <span class="text-slate-500 tabular-nums">{{ $history->created_at->format('Y-m-d H:i') }}</span>
                                    <span class="text-slate-400">بواسطة {{ $history->changedBy?->full_name ?? 'النظام' }}</span>
                                </div>
                                @if($history->comment)
                                    <p class="text-xs text-slate-600 mt-1 bg-slate-50 p-2 rounded-lg">{{ $history->comment }}</p>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection