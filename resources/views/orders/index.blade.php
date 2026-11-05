{{-- resources/views/orders/index.blade.php --}}
@extends('layouts.app')
@section('title', 'طلباتي')

@php
    /* ═══════════════════════════════════════════════════════════════
       الحالات والتسميات
    ═══════════════════════════════════════════════════════════════ */
    $statusLabels = [
        'pending_payment'      => 'بانتظار الدفع',
        'pending'              => 'قيد الانتظار',
        'confirmed'            => 'مؤكد',
        'processing'           => 'قيد التجهيز',
        'partially_shipped'    => 'مشحون جزئياً',
        'shipped'              => 'تم الشحن',
        'partially_delivered'  => 'مُسلَّم جزئياً',
        'delivered'            => 'تم التسليم',
        'cancelled'            => 'ملغي',
        'returned'             => 'مرتجع',
        'refunded'             => 'مسترد',
        'partially_refunded'   => 'مسترد جزئياً',
    ];

    $statusStyles = [
        'pending_payment'      => ['bg-amber-100 text-amber-700',    'fa-clock'],
        'pending'              => ['bg-amber-100 text-amber-700',    'fa-clock'],
        'confirmed'            => ['bg-blue-100 text-blue-700',      'fa-check-circle'],
        'processing'           => ['bg-indigo-100 text-indigo-700',  'fa-cog'],
        'partially_shipped'    => ['bg-violet-100 text-violet-700',  'fa-truck-loading'],
        'shipped'              => ['bg-cyan-100 text-cyan-700',      'fa-truck'],
        'partially_delivered'  => ['bg-emerald-100 text-emerald-700','fa-check-double'],
        'delivered'            => ['bg-emerald-100 text-emerald-700','fa-check-double'],
        'cancelled'            => ['bg-slate-100 text-slate-600',    'fa-ban'],
        'returned'             => ['bg-orange-100 text-orange-700',  'fa-undo-alt'],
        'refunded'             => ['bg-rose-100 text-rose-700',      'fa-money-bill-wave'],
        'partially_refunded'   => ['bg-pink-100 text-pink-700',      'fa-money-bill-wave'],
    ];

    $cancellableStatuses  = ['pending_payment', 'pending', 'confirmed', 'processing'];
    $reorderableStatuses  = ['delivered', 'returned', 'refunded', 'partially_refunded', 'cancelled'];
    $returnableStatuses   = ['delivered', 'partially_delivered'];

    $hasActiveFilters = request()->hasAny(['search', 'status', 'payment_status', 'date_from', 'date_to']);
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- 1. HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-box text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        طلباتي
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-store text-slate-400 text-[10px]"></i>
                        <span>تتبع جميع طلباتك من مختلف المتاجر</span>
                        @if($orders->total() > 0)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-medium text-slate-600">{{ $orders->total() }} طلب</span>
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('products.index') }}"
               class="group shrink-0 inline-flex items-center justify-center gap-2
                      px-4 sm:px-5 min-h-[44px]
                      bg-gradient-to-l from-indigo-600 to-purple-600
                      hover:from-indigo-700 hover:to-purple-700
                      text-white font-bold text-xs sm:text-sm
                      rounded-xl
                      shadow-md shadow-indigo-500/30
                      hover:shadow-lg hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-shopping-bag text-xs
                          group-hover:scale-110 transition-transform duration-300"></i>
                <span>متابعة التسوق</span>
            </a>
        </div>

        {{-- 2. MESSAGES --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-emerald-900">
                    {{ session('success') }}
                </p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-red-50 to-rose-50
                    border border-red-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-red-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-red-900">
                    {{ session('error') }}
                </p>
            </div>
        </div>
        @endif

        {{-- 3. FILTERS --}}
        @if($orders->total() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                    <i class="fas fa-sliders-h text-indigo-600 text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">تصفية الطلبات</h2>
                @if($hasActiveFilters)
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse"></span>
                @endif
            </div>

            <form action="{{ route('orders.index') }}" method="GET"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">

                <div class="sm:col-span-2">
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-search text-slate-400 text-[10px] me-1"></i>
                        البحث
                    </label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="ابحث برقم الطلب..."
                           class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                  text-xs sm:text-sm
                                  border border-slate-200 rounded-xl bg-slate-50
                                  focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                  transition-all duration-200">
                </div>

                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-tag text-slate-400 text-[10px] me-1"></i>
                        حالة الطلب
                    </label>
                    <select name="status"
                            class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                   text-xs sm:text-sm
                                   border border-slate-200 rounded-xl bg-slate-50
                                   focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                   transition-all duration-200">
                        <option value="">الكل</option>
                        @foreach($statusLabels as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-credit-card text-slate-400 text-[10px] me-1"></i>
                        حالة الدفع
                    </label>
                    <select name="payment_status"
                            class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                   text-xs sm:text-sm
                                   border border-slate-200 rounded-xl bg-slate-50
                                   focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                   transition-all duration-200">
                        <option value="">الكل</option>
                        <option value="paid"                {{ request('payment_status') === 'paid'                ? 'selected' : '' }}>مدفوع</option>
                        <option value="pending"             {{ request('payment_status') === 'pending'             ? 'selected' : '' }}>معلق</option>
                        <option value="partially_refunded"  {{ request('payment_status') === 'partially_refunded'  ? 'selected' : '' }}>مسترد جزئياً</option>
                        <option value="refunded"            {{ request('payment_status') === 'refunded'            ? 'selected' : '' }}>مسترد بالكامل</option>
                        <option value="failed"              {{ request('payment_status') === 'failed'              ? 'selected' : '' }}>فشل</option>
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   px-4 sm:px-5 min-h-[44px]
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-md shadow-indigo-500/30
                                   hover:shadow-lg active:scale-95
                                   transition-all duration-200">
                        <i class="fas fa-filter text-xs"></i>
                        <span>تطبيق</span>
                    </button>

                    @if($hasActiveFilters)
                    <a href="{{ route('orders.index') }}"
                       class="inline-flex items-center justify-center gap-2
                              px-4 sm:px-5 min-h-[44px]
                              bg-slate-100 hover:bg-slate-200
                              text-slate-700
                              font-bold text-xs sm:text-sm
                              rounded-xl active:scale-95
                              transition-all duration-200">
                        <i class="fas fa-times text-xs"></i>
                        <span>مسح الفلاتر</span>
                    </a>
                    @endif
                </div>
            </form>
        </div>
        @endif

        {{-- 4. ORDERS LIST --}}
        @if($orders->count() > 0)
        <div class="space-y-3 sm:space-y-4 md:space-y-5">
            @foreach($orders as $order)
            @php
                $hasReturnableItems = $order->items->contains(function ($item) {
                    return $item->product && !in_array($item->product->product_type ?? 'simple', ['digital', 'service']);
                });

                $hasOpenReturn = \App\Models\ReturnRequest::where('order_id', $order->id)
                    ->where('customer_id', auth()->user()->customer?->id)
                    ->whereNotIn('status', ['cancelled', 'rejected', 'completed'])
                    ->exists();

                $isPaid = in_array($order->payment_status, ['paid', 'partially_refunded', 'refunded']);
                $isCancelled = $order->status === 'cancelled';

                $latestShipment = $order->subOrders
                    ->flatMap(fn($s) => $s->shipments ?? collect())
                    ->sortByDesc('created_at')
                    ->first();

                $statusStyle = $statusStyles[$order->status] ?? ['bg-slate-100 text-slate-600', 'fa-circle'];

                /* ✅ حالة الدفع — كلاسات كاملة */
                $paymentStatusConfig = match($order->payment_status) {
                    'paid' => [
                        'label' => 'مدفوع',
                        'textColor' => 'text-emerald-700',
                        'icon' => 'fa-check-circle',
                    ],
                    'partially_refunded' => [
                        'label' => 'مسترد جزئياً',
                        'textColor' => 'text-pink-700',
                        'icon' => 'fa-undo',
                    ],
                    'refunded' => [
                        'label' => 'مسترد بالكامل',
                        'textColor' => 'text-rose-700',
                        'icon' => 'fa-undo-alt',
                    ],
                    'failed' => [
                        'label' => 'فشل الدفع',
                        'textColor' => 'text-red-700',
                        'icon' => 'fa-times-circle',
                    ],
                    default => [
                        'label' => 'معلق',
                        'textColor' => 'text-amber-700',
                        'icon' => 'fa-clock',
                    ],
                };

                /* ✅ طريقة الدفع — كلاسات كاملة (إصلاح Tailwind build) */
                $paymentMethodConfig = match($order->payment_method) {
                    'cash_on_delivery' => [
                        'label' => 'الدفع عند الاستلام',
                        'icon' => 'fa-hand-holding-usd',
                        'badgeClass' => 'bg-emerald-50 text-emerald-700 border border-emerald-100',
                    ],
                    'wallet' => [
                        'label' => 'المحفظة',
                        'icon' => 'fa-wallet',
                        'badgeClass' => 'bg-indigo-50 text-indigo-700 border border-indigo-100',
                    ],
                    'card' => [
                        'label' => 'بطاقة ائتمانية',
                        'icon' => 'fa-credit-card',
                        'badgeClass' => 'bg-blue-50 text-blue-700 border border-blue-100',
                    ],
                    default => [
                        'label' => $order->payment_method,
                        'icon' => 'fa-money-bill',
                        'badgeClass' => 'bg-slate-50 text-slate-700 border border-slate-200',
                    ],
                };
            @endphp

            <div class="group relative bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-slate-300 hover:shadow-lg hover:shadow-slate-500/5
                        transition-all duration-300 overflow-hidden">

                {{-- Header --}}
                <div class="p-3.5 sm:p-4 md:p-5
                            bg-gradient-to-l from-slate-50 via-white to-slate-50
                            border-b border-slate-100
                            flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl
                                    bg-gradient-to-br from-indigo-50 to-indigo-100
                                    ring-1 ring-indigo-200/50
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-receipt text-indigo-600 text-sm"></i>
                        </div>

                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm md:text-base
                                      font-mono tabular-nums tracking-tight truncate">
                                {{ $order->order_number }}
                            </p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-0.5 flex items-center gap-1.5">
                                <i class="far fa-calendar text-slate-400 text-[9px]"></i>
                                <span class="tabular-nums">{{ $order->created_at->format('Y-m-d h:i A') }}</span>
                            </p>
                        </div>
                    </div>

                    <span class="shrink-0 inline-flex items-center gap-1.5
                                 px-2.5 sm:px-3 py-1
                                 {{ $statusStyle[0] }}
                                 rounded-full
                                 text-[10px] sm:text-xs font-bold">
                        <i class="fas {{ $statusStyle[1] }} text-[9px]"></i>
                        <span>{{ $statusLabels[$order->status] ?? $order->status }}</span>
                    </span>
                </div>

                {{-- Body --}}
                <div class="p-3.5 sm:p-4 md:p-5 space-y-3 sm:space-y-4">

                    {{-- Product Images --}}
                    @if($order->items && $order->items->count() > 0)
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="flex -space-x-3 rtl:space-x-reverse shrink-0">
                            @foreach($order->items->take(5) as $item)
                            <img src="{{ $item->product_image ?? 'https://placehold.co/40x40?text=No+Image' }}"
                                 alt="{{ $item->product_name }}"
                                 class="w-11 h-11 sm:w-12 sm:h-12
                                        rounded-xl border-2 border-white
                                        object-cover shadow-sm
                                        ring-1 ring-slate-200/50
                                        hover:scale-110 hover:z-10 relative
                                        transition-transform duration-200">
                            @endforeach
                            @if($order->items->count() > 5)
                            <div class="w-11 h-11 sm:w-12 sm:h-12
                                        rounded-xl
                                        bg-gradient-to-br from-slate-100 to-slate-200
                                        border-2 border-white shadow-sm
                                        ring-1 ring-slate-200/50
                                        flex items-center justify-center
                                        text-[10px] sm:text-xs font-bold text-slate-600">
                                +{{ $order->items->count() - 5 }}
                            </div>
                            @endif
                        </div>

                        <div class="text-[11px] sm:text-xs text-slate-500 flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1">
                                <i class="fas fa-box text-slate-400 text-[10px]"></i>
                                <span class="tabular-nums">{{ $order->items->count() }} منتج</span>
                            </span>
                            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                            <span class="inline-flex items-center gap-1">
                                <i class="fas fa-layer-group text-slate-400 text-[10px]"></i>
                                <span class="tabular-nums">{{ $order->items->sum('quantity') }} قطعة</span>
                            </span>
                        </div>
                    </div>
                    @endif

                    {{-- Financial Summary --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
                        <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-2.5 sm:p-3">
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mb-1 inline-flex items-center gap-1">
                                <i class="fas fa-truck text-slate-400 text-[9px]"></i>
                                <span>الشحن</span>
                            </p>
                            <p class="font-bold text-slate-900 tabular-nums text-xs sm:text-sm truncate">
                                {{ number_format($order->shipping_total, 2) }}
                                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                            </p>
                        </div>

                        <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-2.5 sm:p-3">
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mb-1 inline-flex items-center gap-1">
                                <i class="fas fa-percent text-slate-400 text-[9px]"></i>
                                <span>الضريبة</span>
                            </p>
                            <p class="font-bold text-slate-900 tabular-nums text-xs sm:text-sm truncate">
                                {{ number_format($order->tax_total, 2) }}
                                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                            </p>
                        </div>

                        @if($order->discount_total > 0)
                        <div class="bg-emerald-50/70 rounded-xl border border-emerald-200/60 p-2.5 sm:p-3">
                            <p class="text-[10px] sm:text-[11px] text-emerald-700 mb-1 inline-flex items-center gap-1">
                                <i class="fas fa-tag text-emerald-500 text-[9px]"></i>
                                <span>الخصم</span>
                            </p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs sm:text-sm truncate">
                                -{{ number_format($order->discount_total, 2) }}
                                <span class="text-[9px] text-emerald-600 font-normal">ر.س</span>
                            </p>
                        </div>
                        @else
                        <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-2.5 sm:p-3">
                            <p class="text-[10px] sm:text-[11px] text-slate-500 mb-1 inline-flex items-center gap-1">
                                <i class="fas fa-store text-slate-400 text-[9px]"></i>
                                <span>المتاجر</span>
                            </p>
                            <p class="font-bold text-slate-900 tabular-nums text-xs sm:text-sm truncate">
                                {{ $order->subOrders->count() }}
                            </p>
                        </div>
                        @endif

                        <div class="bg-gradient-to-br from-indigo-50/70 to-white
                                    rounded-xl border border-indigo-200/60 p-2.5 sm:p-3">
                            <p class="text-[10px] sm:text-[11px] text-indigo-700 mb-1 inline-flex items-center gap-1">
                                <i class="fas fa-coins text-indigo-500 text-[9px]"></i>
                                <span>الإجمالي</span>
                            </p>
                            <p class="font-black text-indigo-700 tabular-nums tracking-tight text-xs sm:text-sm truncate">
                                {{ number_format($order->grand_total, 2) }}
                                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                            </p>
                        </div>
                    </div>

                    {{-- Latest Shipment --}}
                    @if($latestShipment && $latestShipment->tracking_number)
                    <div class="relative overflow-hidden rounded-xl
                                bg-gradient-to-l from-blue-50 to-indigo-50
                                border border-blue-200/60 p-3 sm:p-3.5">
                        <div class="absolute -top-6 -end-6 w-24 h-24 bg-blue-200/30 rounded-full blur-2xl"></div>
                        <div class="relative flex items-center justify-between gap-3 flex-wrap">
                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600
                                            shadow-md shadow-blue-500/30
                                            flex items-center justify-center shrink-0">
                                    <i class="fas fa-truck text-white text-[10px]"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] text-blue-700">آخر شحنة</p>
                                    <p class="text-[11px] sm:text-xs font-bold text-blue-900 font-mono tabular-nums truncate" dir="ltr">
                                        {{ $latestShipment->tracking_number }}
                                    </p>
                                </div>
                            </div>

                            <a href="{{ route('shipment.track', $latestShipment) }}"
                               class="group/track shrink-0 inline-flex items-center gap-1
                                      min-h-[36px] px-3
                                      bg-blue-600 hover:bg-blue-700
                                      text-white text-[10px] sm:text-xs font-bold
                                      rounded-lg
                                      shadow-sm hover:shadow-md active:scale-95
                                      transition-all duration-200">
                                <span>تتبع</span>
                                <i class="fas fa-arrow-left text-[9px] group-hover/track:-translate-x-0.5 transition-transform rtl:rotate-180"></i>
                            </a>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="p-3.5 sm:p-4 md:p-5
                            bg-gradient-to-l from-slate-50 to-white
                            border-t-2 border-dashed border-slate-200
                            space-y-3">

                    {{-- Payment Badges --}}
                    <div class="flex items-center gap-2 flex-wrap text-[11px] sm:text-xs">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                     {{ $paymentMethodConfig['badgeClass'] }}
                                     rounded-full font-medium">
                            <i class="fas {{ $paymentMethodConfig['icon'] }} text-[9px]"></i>
                            <span>{{ $paymentMethodConfig['label'] }}</span>
                        </span>

                        <span class="inline-flex items-center gap-1.5
                                     px-2.5 py-1
                                     bg-slate-50 border border-slate-200/70
                                     {{ $paymentStatusConfig['textColor'] }}
                                     rounded-full font-medium">
                            <i class="fas {{ $paymentStatusConfig['icon'] }} text-[9px]"></i>
                            <span>{{ $paymentStatusConfig['label'] }}</span>
                        </span>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap gap-2">

                        <a href="{{ route('orders.show', $order) }}"
                           class="group/btn inline-flex items-center justify-center gap-1.5
                                  min-h-[44px] px-3 sm:px-4
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-[11px] sm:text-xs
                                  rounded-xl active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-eye text-[10px]
                                      group-hover/btn:scale-110 transition-transform duration-200"></i>
                            <span>التفاصيل</span>
                        </a>

                        @if(!$isPaid && !$isCancelled)
                        <a href="{{ route('payment.show', $order) }}"
                           class="group/btn inline-flex items-center justify-center gap-1.5
                                  min-h-[44px] px-3 sm:px-4
                                  bg-gradient-to-l from-emerald-600 to-teal-600
                                  hover:from-emerald-700 hover:to-teal-700
                                  text-white font-bold text-[11px] sm:text-xs
                                  rounded-xl
                                  shadow-md shadow-emerald-500/20 hover:shadow-lg
                                  active:scale-95 transition-all duration-200">
                            <i class="fas fa-credit-card text-[10px]
                                      group-hover/btn:scale-110 transition-transform duration-200"></i>
                            <span>إكمال الدفع</span>
                        </a>
                        @endif

                        @if($isPaid && !$isCancelled)
                        <a href="{{ route('orders.invoice', $order) }}"
                           class="group/btn inline-flex items-center justify-center gap-1.5
                                  min-h-[44px] px-3 sm:px-4
                                  bg-blue-50 hover:bg-blue-100
                                  text-blue-700
                                  border border-blue-100 hover:border-blue-200
                                  font-bold text-[11px] sm:text-xs
                                  rounded-xl active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-file-invoice text-[10px]
                                      group-hover/btn:scale-110 transition-transform duration-200"></i>
                            <span>الفاتورة</span>
                        </a>
                        @endif

                        @if(in_array($order->status, $returnableStatuses) && $hasReturnableItems)
                            @if(!$hasOpenReturn)
                            <a href="{{ route('orders.show', $order) }}#returns"
                               class="group/btn inline-flex items-center justify-center gap-1.5
                                      min-h-[44px] px-3 sm:px-4
                                      bg-orange-50 hover:bg-orange-100
                                      text-orange-700
                                      border border-orange-100 hover:border-orange-200
                                      font-bold text-[11px] sm:text-xs
                                      rounded-xl active:scale-95
                                      transition-all duration-200">
                                <i class="fas fa-undo-alt text-[10px]
                                          group-hover/btn:scale-110 transition-transform duration-200"></i>
                                <span>طلب إرجاع</span>
                            </a>
                            @else
                            <span class="inline-flex items-center justify-center gap-1.5
                                         min-h-[44px] px-3 sm:px-4
                                         bg-orange-100 text-orange-700
                                         font-bold text-[11px] sm:text-xs
                                         rounded-xl border border-orange-200">
                                <i class="fas fa-hourglass-half text-[10px]"></i>
                                <span>إرجاع قيد المعالجة</span>
                            </span>
                            @endif
                        @endif

                        @if(in_array($order->status, $reorderableStatuses))
                        <form action="{{ route('orders.reorder', $order) }}" method="POST" class="inline-flex">
                            @csrf
                            <button type="submit"
                                    class="group/btn inline-flex items-center justify-center gap-1.5
                                           min-h-[44px] px-3 sm:px-4
                                           bg-slate-50 hover:bg-slate-100
                                           text-slate-700
                                           border border-slate-200 hover:border-slate-300
                                           font-bold text-[11px] sm:text-xs
                                           rounded-xl active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-redo text-[10px]
                                          group-hover/btn:scale-110 group-hover/btn:rotate-180
                                          transition-all duration-300"></i>
                                <span>إعادة الطلب</span>
                            </button>
                        </form>
                        @endif

                        @if(in_array($order->status, $cancellableStatuses))
                        <form action="{{ route('orders.cancel', $order) }}" method="POST" class="inline-flex"
                              onsubmit="return confirm('هل أنت متأكد من إلغاء الطلب؟\nسيتم استرداد المبلغ إلى حسابك.')">
                            @csrf
                            <button type="submit"
                                    class="group/btn inline-flex items-center justify-center gap-1.5
                                           min-h-[44px] px-3 sm:px-4
                                           bg-red-50 hover:bg-red-100
                                           text-red-700
                                           border border-red-100 hover:border-red-200
                                           font-bold text-[11px] sm:text-xs
                                           rounded-xl active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-times text-[10px]
                                          group-hover/btn:rotate-90 transition-transform duration-300"></i>
                                <span>إلغاء</span>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-6 sm:mt-8">{{ $orders->links() }}</div>

        @else
        {{-- 5. EMPTY STATE --}}
        <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl
                    border border-slate-200/70 shadow-sm
                    p-8 sm:p-12 md:p-16 text-center">
            <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>

            <div class="relative">
                <div class="relative inline-block mb-5 sm:mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28
                                rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-2xl shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-shopping-bag text-white text-3xl sm:text-4xl md:text-5xl"></i>
                    </div>
                </div>

                @if($hasActiveFilters)
                <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                    لا توجد نتائج مطابقة
                </h3>
                <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                    لم نجد طلبات تطابق معايير البحث الحالية
                </p>
                <a href="{{ route('orders.index') }}"
                   class="group inline-flex items-center gap-2
                          px-5 sm:px-6 py-3 min-h-[48px]
                          bg-white border-2 border-slate-200 hover:border-indigo-300
                          text-slate-700 hover:text-indigo-600
                          font-bold text-xs sm:text-sm
                          rounded-xl hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-times text-sm group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>مسح الفلاتر</span>
                </a>
                @else
                <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                    لا توجد طلبات بعد
                </h3>
                <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                    ابدأ التسوق واكتشف آلاف المنتجات من أفضل المتاجر
                </p>
                <a href="{{ route('products.index') }}"
                   class="group inline-flex items-center gap-2
                          px-5 sm:px-6 py-3 min-h-[48px]
                          bg-gradient-to-l from-indigo-600 to-purple-600
                          hover:from-indigo-700 hover:to-purple-700
                          text-white font-bold text-xs sm:text-sm
                          rounded-xl
                          shadow-lg shadow-indigo-500/30
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-shopping-cart text-sm group-hover:scale-110 transition-transform duration-300"></i>
                    <span>تسوق الآن</span>
                </a>
                @endif
            </div>
        </div>
        @endif

    </div>
</div>
@endsection