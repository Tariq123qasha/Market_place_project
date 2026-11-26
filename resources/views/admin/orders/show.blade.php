@extends('layouts.app')
@section('title', 'تفاصيل الطلب: ' . $order->order_number)

@php
    $statusMap = [
        'pending_payment' => ['label' => 'بانتظار الدفع', 'color' => 'amber'],
        'confirmed'       => ['label' => 'مؤكد',          'color' => 'blue'],
        'processing'      => ['label' => 'قيد التجهيز',   'color' => 'indigo'],
        'shipped'         => ['label' => 'تم الشحن',      'color' => 'violet'],
        'delivered'       => ['label' => 'تم التسليم',    'color' => 'emerald'],
        'cancelled'       => ['label' => 'ملغي',          'color' => 'rose'],
    ];
    $status = $statusMap[$order->status] ?? ['label' => $order->status, 'color' => 'slate'];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 pb-32 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Header --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <a href="{{ route('admin.orders.index') }}" class="group inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform"></i> العودة للطلبات
            </a>
        </div>

        {{-- Hero --}}
        <x-hero 
            title="{{ $order->order_number }}" 
            subtitle="تم الطلب في {{ $order->created_at->format('Y-m-d H:i') }}" 
            icon="fa-file-invoice" 
            color="{{ $status['color'] }}" 
        >
            <x-slot:actions>
                <div class="flex flex-col items-end gap-1">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white/20 text-white rounded-lg text-xs font-bold border border-white/20">
                        {{ $status['label'] }}
                    </span>
                    <span class="text-2xl font-bold text-white tabular-nums">{{ number_format($order->grand_total, 2) }} ر.س</span>
                </div>
            </x-slot:actions>
        </x-hero>

        {{-- Main Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
            
            {{-- Sidebar (Customer & Actions) --}}
            <div class="space-y-4 sm:space-y-6 lg:col-span-1">
                
                {{-- Customer Info --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
                        <i class="fas fa-user text-indigo-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm">بيانات العميل</h3>
                    </div>
                    <div class="p-4 space-y-3 text-sm">
                        <p class="font-bold text-slate-900">{{ $order->customer->user->full_name ?? '—' }}</p>
                        <p class="text-slate-500 text-xs" dir="ltr">{{ $order->customer->user->email ?? '—' }}</p>
                        <p class="text-slate-500 text-xs" dir="ltr">{{ $order->customer->user->phone ?? '—' }}</p>
                    </div>
                </div>

                {{-- Addresses --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
                        <i class="fas fa-map-marker-alt text-rose-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm">العناوين</h3>
                    </div>
                    <div class="p-4 space-y-4 text-xs">
                        <div>
                            <p class="font-bold text-slate-700 mb-1">عنوان الشحن:</p>
                            <p class="text-slate-600 leading-relaxed">{{ $order->shippingAddress?->full_address ?? ($order->shipping_address_snapshot['address'] ?? '—') }}</p>
                        </div>
                        @if($order->billingAddress)
                        <div class="pt-3 border-t border-slate-100">
                            <p class="font-bold text-slate-700 mb-1">عنوان الفوترة:</p>
                            <p class="text-slate-600 leading-relaxed">{{ $order->billingAddress->full_address }}</p>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Update Status --}}
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
                        <i class="fas fa-sync-alt text-emerald-500"></i>
                        <h3 class="font-bold text-slate-900 text-sm">تحديث الحالة</h3>
                    </div>
                    <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" class="p-4 space-y-3">
                        @csrf
                        <select name="status" class="w-full min-h-[40px] px-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none">
                            @foreach($statusMap as $key => $val)
                                <option value="{{ $key }}" {{ $order->status === $key ? 'selected' : '' }}>{{ $val['label'] }}</option>
                            @endforeach
                        </select>
                        <textarea name="admin_notes" rows="2" placeholder="ملاحظات..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:border-indigo-400 outline-none resize-none">{{ $order->admin_notes }}</textarea>
                        <button type="submit" class="w-full min-h-[40px] bg-indigo-600 text-white rounded-xl font-bold text-sm shadow-md active:scale-95 transition-all">تحديث</button>
                    </form>
                </div>
            </div>

            {{-- Main Content (SubOrders, Transactions, History) --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-6">
                
                {{-- Sub Orders --}}
                <div class="space-y-4">
                    @foreach($order->subOrders as $subOrder)
                    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                        {{-- Header --}}
                        <div class="p-4 border-b border-slate-100 bg-slate-50 flex justify-between items-center gap-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center"><i class="fas fa-store text-indigo-600 text-xs"></i></div>
                                <div>
                                    <h3 class="font-bold text-slate-900 text-sm">{{ $subOrder->branch->store->name ?? 'متجر' }}</h3>
                                    <p class="text-[10px] text-slate-500 font-mono">{{ $subOrder->sub_order_number }}</p>
                                </div>
                            </div>
                            <div>@include('partials.order-status-badge', ['status' => $subOrder->status])</div>
                        </div>

                        {{-- Items --}}
                        <div class="divide-y divide-slate-100">
                            @foreach($subOrder->items as $item)
                            <div class="p-4 flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-slate-100 overflow-hidden shrink-0">
                                    <img src="{{ $item->product?->primary_image_url ?? 'https://placehold.co/100x100' }}" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-800 truncate">{{ $item->product_name }}</p>
                                    <p class="text-[10px] text-slate-500">الكمية: {{ $item->quantity }} × {{ number_format($item->unit_price, 2) }} ر.س</p>
                                </div>
                                <div class="text-end">
                                    <p class="text-sm font-bold text-emerald-600 tabular-nums">{{ number_format($item->line_total, 2) }} ر.س</p>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        {{-- Footer --}}
                        <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-between items-center flex-wrap gap-3">
                            <div class="text-sm">
                                <span class="text-slate-500">إجمالي الفرع:</span>
                                <span class="font-bold text-emerald-600">{{ number_format($subOrder->grand_total, 2) }} ر.س</span>
                            </div>
                            <a href="{{ route('admin.orders.invoice', $subOrder) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 text-indigo-600 hover:bg-indigo-50 rounded-lg text-xs font-bold transition">
                                <i class="fas fa-file-pdf"></i> فاتورة
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Transactions (المدفوعات) --}}
                @if($order->transactions->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-900 text-sm">المعاملات المالية (Transactions)</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-[10px] font-bold text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-2 text-start">رقم العملية</th>
                                    <th class="px-4 py-2 text-start">بوابة الدفع</th>
                                    <th class="px-4 py-2 text-end">المبلغ</th>
                                    <th class="px-4 py-2 text-center">الحالة</th>
                                    <th class="px-4 py-2 text-center">التاريخ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($order->transactions as $trx)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $trx->transaction_id ?? '—' }}</td>
                                    <td class="px-4 py-3 text-xs font-bold text-slate-800">{{ $trx->gateway_name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-end font-bold text-emerald-600 tabular-nums">{{ number_format($trx->amount, 2) }} ر.س</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold {{ $trx->status === 'success' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                            {{ $trx->status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center text-[11px] text-slate-500 tabular-nums">{{ $trx->created_at->format('Y-m-d') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Status History --}}
                @if($order->statusHistory->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-5">
                    <h3 class="font-bold text-slate-900 text-sm mb-4">سجل حالة الطلب</h3>
                    <div class="relative space-y-4 before:absolute before:inset-0 before:ms-3.5 before:w-0.5 before:bg-slate-200">
                        @foreach($order->statusHistory as $history)
                        <div class="relative ps-8">
                            <div class="absolute start-0 top-1 w-7 h-7 bg-slate-100 text-slate-600 rounded-full flex items-center justify-center ring-4 ring-white">
                                <i class="fas fa-circle text-[6px]"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 mb-0.5">
                                    <p class="text-sm font-bold text-slate-800">{{ $history->new_status }}</p>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $history->created_at->format('Y-m-d H:i') }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500">بواسطة {{ $history->changedBy?->full_name ?? 'النظام' }}</p>
                                @if($history->comment)
                                    <p class="text-[11px] text-slate-600 mt-1 bg-slate-50 p-2 rounded-lg border border-slate-100">{{ $history->comment }}</p>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>
</div>
@endsection