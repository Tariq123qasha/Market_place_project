{{-- resources/views/cart/index.blade.php --}}
@extends('layouts.app')
@section('title', 'سلة التسوق')

@php
    $general = $appSettings['general'] ?? [];
    $store   = $appSettings['store']   ?? [];
    $tax     = $appSettings['tax']     ?? [];

    $currencyCode = $general['default_currency'] ?? 'SAR';
    $currencySymbol = match($currencyCode) {
        'SAR' => 'ر.س', 'USD' => '$', 'AED' => 'د.إ', 'EGP' => 'ج.م', default => 'ر.س',
    };

    $taxEnabled       = $tax['tax_enabled'] ?? true;
    $taxName          = $tax['tax_name'] ?? 'ضريبة القيمة المضافة';
    $defaultTaxRate   = (float) ($tax['tax_rate'] ?? 0);
    $pricesIncludeTax = $tax['prices_include_tax'] ?? true;

    $minOrderAmount   = (float) ($store['min_order_amount'] ?? 0);
    $maxOrderAmount   = !empty($store['max_order_amount']) ? (float) $store['max_order_amount'] : null;
    $guestCheckout    = $store['guest_checkout'] ?? true;
    $freeShippingFrom = !empty($store['free_shipping_min_amount'])
        ? (float) $store['free_shipping_min_amount'] : null;

    $activeItems        = $cart->items->where('saved_for_later', false);
    $savedForLaterItems = $cart->items->where('saved_for_later', true);
    $branchGroups       = $activeItems->groupBy('branch_id');

    $branchSubtotals = $branchGroups->map(fn($items) => (float) $items->sum('total_price'))->toArray();

    $calculatedTaxTotal = 0;
    $itemsWithTax = [];
    if ($taxEnabled) {
        foreach ($activeItems as $item) {
            $itemRate = (float) ($item->tax_rate > 0 ? $item->tax_rate : $defaultTaxRate);
            $itemTaxableAmount = (float) $item->total_price;
            $itemTax = $pricesIncludeTax
                ? $itemTaxableAmount - ($itemTaxableAmount / (1 + $itemRate / 100))
                : ($itemTaxableAmount * $itemRate) / 100;
            $calculatedTaxTotal += $itemTax;
            $itemsWithTax[$item->id] = [
                'rate' => $itemRate, 'amount' => $itemTax, 'from_product' => $item->tax_rate > 0,
            ];
        }
        $calculatedTaxTotal = round($calculatedTaxTotal, 2);
    }
    $hasTax = $taxEnabled && $calculatedTaxTotal > 0;

    $shippingCost = $totalShipping ?? 0;
    $discount     = $cart->discount_total ?? 0;
    $grandTotal   = $cart->subtotal + $shippingCost - $discount + ($pricesIncludeTax ? 0 : $calculatedTaxTotal);

    $isBelowMin    = $minOrderAmount > 0 && $cart->subtotal < $minOrderAmount;
    $isAboveMax    = $maxOrderAmount && $cart->subtotal > $maxOrderAmount;
    $requiresLogin = !auth()->check() && !$guestCheckout;

    $checkoutBlockedReason = null;
    if ($isBelowMin) $checkoutBlockedReason = 'الحد الأدنى للطلب لم يُتحقق';
    elseif ($isAboveMax) $checkoutBlockedReason = 'قيمة الطلب تتجاوز الحد الأقصى';
    elseif ($requiresLogin) $checkoutBlockedReason = 'يجب تسجيل الدخول';
    elseif ($activeItems->isEmpty()) $checkoutBlockedReason = 'لا توجد منتجات في السلة';

    $savedAmount = 0;
    foreach ($activeItems as $item) {
        if ($item->compare_at_price && $item->compare_at_price > $item->unit_price) {
            $savedAmount += ($item->compare_at_price - $item->unit_price) * $item->quantity;
        }
    }

    $freeShippingProgress = 0;
    $freeShippingRemaining = 0;
    $isFreeShippingReached = false;
    if ($freeShippingFrom && $freeShippingFrom > 0) {
        $freeShippingProgress  = min(100, ($cart->subtotal / $freeShippingFrom) * 100);
        $freeShippingRemaining = max(0, $freeShippingFrom - $cart->subtotal);
        $isFreeShippingReached = $cart->subtotal >= $freeShippingFrom;
    }

    $totalSavings = $savedAmount + $discount;

    $checkoutUrl = route('orders.checkout') . '?' . http_build_query([
        'shipping_address_id' => $selectedAddressId ?? null,
        'shipping_methods'    => $selectedShippingMethods ?? [],
    ]);

    $cartStats = [
        'items'    => $activeItems->count(),
        'pieces'   => $activeItems->sum('quantity'),
        'branches' => $branchGroups->count(),
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══ HEADER ═══ --}}
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        سلة التسوق
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center gap-1">
                            <i class="fas fa-box-open text-slate-400 text-[10px]"></i>
                            <span data-cart-items-count>{{ $cartStats['items'] }}</span> عنصر
                        </span>
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="inline-flex items-center gap-1 tabular-nums">
                            <i class="fas fa-layer-group text-slate-400 text-[10px]"></i>
                            <span data-cart-pieces-count>{{ $cartStats['pieces'] }}</span> قطعة
                        </span>
                        @if($cartStats['branches'] > 1)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="inline-flex items-center gap-1 tabular-nums">
                            <i class="fas fa-store text-slate-400 text-[10px]"></i>
                            {{ $cartStats['branches'] }} متاجر
                        </span>
                        @endif
                    </p>
                </div>
            </div>
            @if($activeItems->count() > 0)
            <form action="{{ route('cart.clear') }}" method="POST"
                  onsubmit="return confirm('هل أنت متأكد من تفريغ السلة؟')" class="shrink-0">
                @csrf
                <button type="submit"
                        class="group inline-flex items-center gap-2
                               px-3 sm:px-4 py-2.5 min-h-[44px]
                               text-red-600 hover:text-red-700
                               bg-white hover:bg-red-50
                               border border-slate-200 hover:border-red-200
                               rounded-xl text-xs sm:text-sm font-semibold
                               transition-all duration-200">
                    <i class="fas fa-trash-alt text-[11px] sm:text-xs
                              group-hover:scale-110 transition-transform duration-200"></i>
                    <span>تفريغ السلة</span>
                </button>
            </form>
            @endif
        </div>

        {{-- ═══ MESSAGES ═══ --}}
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
                <p class="flex-1 text-xs sm:text-sm font-medium text-emerald-900">{{ session('success') }}</p>
                <button onclick="this.closest('div.relative').parentElement.remove()"
                        class="w-11 h-11 sm:w-10 sm:h-10 rounded-lg
                               hover:bg-emerald-100 flex items-center justify-center
                               text-emerald-600 transition-colors shrink-0" aria-label="إغلاق">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        @endif

        @if(session('cart_warnings'))
        <div class="space-y-2">
            @foreach(session('cart_warnings') as $warning)
            <div class="relative overflow-hidden rounded-2xl
                        bg-gradient-to-l from-amber-50 to-yellow-50
                        border border-amber-200/60 p-3.5 sm:p-4">
                <div class="relative flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-amber-500
                                shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                    </div>
                    <p class="flex-1 text-xs sm:text-sm font-medium text-amber-900 pt-1.5">{{ $warning }}</p>
                </div>
            </div>
            @endforeach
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
                <p class="flex-1 text-xs sm:text-sm font-medium text-red-900">{{ session('error') }}</p>
                <button onclick="this.closest('div.relative').parentElement.remove()"
                        class="w-11 h-11 sm:w-10 sm:h-10 rounded-lg
                               hover:bg-red-100 flex items-center justify-center
                               text-red-600 transition-colors shrink-0" aria-label="إغلاق">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        @endif

        @if($activeItems->count() > 0)

        {{-- ═══ FREE SHIPPING ═══ --}}
        @if($freeShippingFrom)
        <div class="relative overflow-hidden rounded-2xl border p-4 sm:p-5
                    @if($isFreeShippingReached)
                        bg-gradient-to-l from-emerald-50 to-teal-50 border-emerald-200/60
                    @else
                        bg-white border-slate-200/70
                    @endif">
            @if($isFreeShippingReached)
                <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-shipping-fast text-white"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-emerald-900 text-xs sm:text-sm flex items-center gap-2">
                            🎉 مبروك! حصلت على الشحن المجاني
                        </p>
                        <p class="text-[11px] sm:text-xs text-emerald-700 mt-0.5">
                            تم تطبيق الشحن المجاني على طلبك
                        </p>
                    </div>
                </div>
            @else
                <div class="flex items-start justify-between gap-3 mb-3 flex-wrap">
                    <div class="flex items-start gap-2.5 min-w-0 flex-1">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-shipping-fast text-white text-xs"></i>
                        </div>
                        <div class="min-w-0 flex-1 text-[11px] sm:text-xs md:text-sm text-slate-700 leading-snug">
                            <span class="block text-slate-600">للحصول على الشحن المجاني</span>
                            <span class="block mt-0.5">
                                أضف <strong class="text-indigo-600 tabular-nums">
                                    <span data-free-shipping-remaining>{{ number_format($freeShippingRemaining, 2) }}</span>
                                    {{ $currencySymbol }}
                                </strong>
                            </span>
                        </div>
                    </div>
                    <span data-free-shipping-percent
                          class="text-xs font-bold text-indigo-600 tabular-nums bg-indigo-50 px-2 py-1 rounded-lg shrink-0">
                        {{ round($freeShippingProgress) }}%
                    </span>
                </div>
                <div class="relative w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div data-free-shipping-bar
                         class="absolute inset-y-0 start-0 rounded-full
                                bg-gradient-to-l from-indigo-500 via-purple-500 to-pink-500
                                transition-all duration-700 ease-out"
                         style="width: {{ $freeShippingProgress }}%">
                        <div class="absolute inset-0 bg-white/20 animate-pulse"></div>
                    </div>
                </div>
            @endif
        </div>
        @endif

        {{-- ═══ ALERTS ═══ --}}
        @if($isBelowMin)
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-orange-50 to-amber-50
                    border border-orange-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-orange-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-orange-400 to-orange-500
                            shadow-md shadow-orange-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-info text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-orange-900 text-xs sm:text-sm mb-0.5">
                        الحد الأدنى للطلب لم يتحقق
                    </p>
                    <p class="text-[11px] sm:text-xs text-orange-800 leading-relaxed">
                        الحد الأدنى هو
                        <strong class="tabular-nums">{{ number_format($minOrderAmount, 2) }} {{ $currencySymbol }}</strong>
                        — أضف
                        <strong class="tabular-nums">{{ number_format($minOrderAmount - $cart->subtotal, 2) }} {{ $currencySymbol }}</strong>
                        للمتابعة
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if($isAboveMax)
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-red-50 to-rose-50
                    border border-red-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="font-bold text-red-900 text-xs sm:text-sm mb-0.5">قيمة الطلب تتجاوز الحد الأقصى</p>
                    <p class="text-[11px] sm:text-xs text-red-800">
                        الحد الأقصى:
                        <strong class="tabular-nums">{{ number_format($maxOrderAmount, 2) }} {{ $currencySymbol }}</strong>
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if($requiresLogin)
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-yellow-50 to-amber-50
                    border border-yellow-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-yellow-400 to-amber-500
                            shadow-md shadow-yellow-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-user-lock text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm text-yellow-900">
                    يجب <a href="{{ route('login') }}"
                            class="font-bold text-indigo-600 hover:text-indigo-700 underline">تسجيل الدخول</a>
                    لإتمام عملية الشراء
                </p>
            </div>
        </div>
        @endif

        {{-- ═══ MAIN GRID ═══ --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 md:gap-6">

            {{-- ═══ LEFT ═══ --}}
            <div class="lg:col-span-2 space-y-4 sm:space-y-5">

     {{-- Shipping Address --}}
@if(isset($addresses) && $addresses->count() > 0)
<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
    <div class="flex items-center gap-2.5 mb-3">
        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                    ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
            <i class="fas fa-map-marker-alt text-indigo-600 text-xs"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-xs sm:text-sm">عنوان الشحن</h3>
    </div>

    <div class="flex gap-2">
        <form method="GET" id="shipping-form" class="flex-1 min-w-0">
            <select name="shipping_address_id"
                    data-shipping-address-select
                    class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                           border border-slate-200 rounded-xl bg-slate-50
                           focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                           text-xs sm:text-sm text-slate-800 transition-all duration-200">
                @foreach($addresses as $address)
                    <option value="{{ $address->id }}"
                            @selected(isset($selectedAddressId) && $selectedAddressId == $address->id)>
                        {{ $address->full_address }}
                    </option>
                @endforeach
            </select>
        </form>

        {{-- ✅ جديد: زر تحديد من الخريطة --}}
        <button type="button"
                onclick="openMapModal()"
                class="inline-flex items-center justify-center gap-1.5
                       min-h-[44px] px-3 sm:px-4 py-3 shrink-0
                       bg-gradient-to-l from-emerald-600 to-teal-600
                       hover:from-emerald-700 hover:to-teal-700
                       text-white text-xs sm:text-sm font-bold
                       rounded-xl shadow-md shadow-emerald-500/20
                       hover:shadow-lg active:scale-95
                       transition-all duration-200">
            <i class="fas fa-map-marked-alt"></i>
            <span class="hidden sm:inline">تحديد من الخريطة</span>
        </button>
    </div>
</div>
@endif

                {{-- ═══ Branch Groups ═══ --}}
                @foreach($branchGroups as $branchId => $items)
                    @php
                        $branch = $items->first()->branch;
                        $branchSubtotal = $branchSubtotals[$branchId] ?? 0;
                        $branchPieces   = $items->sum('quantity');
                        $branchItemCount = $items->count();
                    @endphp

                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/70 overflow-hidden"
                         data-branch-card="{{ $branchId }}">

                        {{-- Branch Header --}}
                        <div class="p-3.5 sm:p-4 border-b border-slate-100
                                    bg-gradient-to-l from-slate-50 to-white
                                    flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl
                                            bg-gradient-to-br from-indigo-50 to-indigo-100
                                            ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
                                    <i class="fas fa-store text-indigo-600 text-sm"></i>
                                </div>
                                <div class="min-w-0">
                  <h3 class="font-bold text-sm sm:text-base truncate tracking-tight
           bg-gradient-to-l from-emerald-600 via-teal-600 to-cyan-600
           bg-clip-text text-transparent">
    {{ $branch->store->name ?? 'متجر' }}
</h3>
                                    <p class="text-[10px] sm:text-xs text-slate-500 tabular-nums mt-0.5">
                                        <span data-branch-pieces="{{ $branchId }}">{{ $branchPieces }}</span> قطعة
                                        <span class="mx-1 text-slate-300">·</span>
                                        <span data-branch-items="{{ $branchId }}">{{ $branchItemCount }}</span> منتج
                                    </p>
                                </div>
                            </div>
<form action="{{ route('cart.remove-branch', $branch) }}" method="POST"
      class="shrink-0"
      data-remove-branch-form="{{ $branchId }}"
      data-branch-name="{{ $branch->store->name ?? 'هذا الفرع' }}">
    @csrf
    @method('DELETE')
    <button type="submit"
            title="حذف كل منتجات الفرع" aria-label="حذف منتجات الفرع"                        class="w-11 h-11 md:w-10 md:h-10 rounded-xl
                                               bg-red-50 hover:bg-red-100 text-red-600
                                               flex items-center justify-center
                                               ring-1 ring-red-100 hover:ring-red-200
                                               active:scale-95 transition-all duration-200">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            </form>
                        </div>

                        {{-- Items --}}
                        <div class="divide-y divide-slate-100">
                            @foreach($items as $item)
                            @php
                                $itemTaxInfo  = $itemsWithTax[$item->id] ?? ['rate' => 0, 'amount' => 0, 'from_product' => false];
                                $hasDiscount  = $item->compare_at_price && $item->compare_at_price > $item->unit_price;
                            @endphp

                            <div data-cart-item="{{ $item->id }}"
                                 class="p-3.5 sm:p-4 hover:bg-slate-50/50 transition-colors duration-200">
                                <div class="flex flex-row gap-3 sm:gap-4">

                                    <div class="flex-1 min-w-0 flex flex-col gap-2 sm:gap-3">
                                        <div class="min-w-0 space-y-1">
                                            <a href="{{ route('products.show', $item->product_id) }}"
                                               class="font-semibold text-slate-900 hover:text-indigo-600
                                                      transition-colors duration-200
                                                      line-clamp-2 text-xs sm:text-sm md:text-base tracking-tight">
                                                {{ $item->product_name }}
                                            </a>

                                            @if($item->variant_details)
                                            <p class="text-[10px] sm:text-xs text-slate-500 flex items-center gap-1.5">
                                                <i class="fas fa-tag text-slate-400 text-[10px]"></i>
                                                <span class="truncate">
                                                    {{ collect($item->variant_details)->pluck('value')->implode(' · ') }}
                                                </span>
                                            </p>
                                            @endif

                                            <p class="text-[10px] sm:text-[11px] text-slate-400 font-mono truncate">
                                                SKU: {{ $item->sku ?? '—' }}
                                            </p>

                                            @if($taxEnabled && $itemTaxInfo['rate'] > 0)
                                            <p class="text-[10px] sm:text-[11px] text-slate-500 flex items-center gap-1">
                                                <i class="fas fa-receipt text-slate-400 text-[10px]"></i>
                                                <span class="truncate">
                                                    {{ $taxName }}:
                                                    <strong class="tabular-nums">{{ number_format($itemTaxInfo['rate'], 2) }}%</strong>
                                                    @if($itemTaxInfo['from_product'])
                                                        <span class="text-slate-400">(خاص بالمنتج)</span>
                                                    @else
                                                        <span class="text-indigo-500">(افتراضية)</span>
                                                    @endif
                                                </span>
                                            </p>
                                            @endif
                                        </div>

                                        <div class="relative w-20 h-20 md:w-24 md:h-24 shrink-0
                                                    bg-slate-100 rounded-xl overflow-hidden
                                                    border-2 border-slate-200 shadow-sm">
                                            <img src="{{ $item->product_image ?? 'https://placehold.co/200x200?text=No+Image' }}"
                                                 alt="{{ $item->product_name }}"
                                                 class="w-full h-full object-cover">
                                            @if($hasDiscount)
                                            <span class="absolute top-1 end-1 px-1.5 py-0.5
                                                         bg-red-500/95 backdrop-blur-sm
                                                         text-white text-[9px] font-bold rounded-full">
                                                خصم
                                            </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Actions --}}
                                    <div class="flex flex-col items-end gap-2 sm:gap-3 sm:w-44 md:w-48 shrink-0">

                                        <div class="text-end">
                                            <div class="flex items-baseline gap-2 justify-end flex-wrap">
                                                <span class="font-bold text-slate-900 tabular-nums tracking-tight text-xs sm:text-sm md:text-base">
                                                    {{ number_format($item->unit_price, 2) }}
                                                </span>
                                                @if($hasDiscount)
                                                <span class="text-[10px] sm:text-[11px] text-slate-400 line-through tabular-nums">
                                                    {{ number_format($item->compare_at_price, 2) }}
                                                </span>
                                                @endif
                                                <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
                                            </div>

                                            <div class="mt-1.5 inline-flex items-center gap-1.5
                                                        px-2 py-1 bg-indigo-50 rounded-lg ring-1 ring-indigo-100">
                                                <span class="text-[9px] sm:text-[10px] text-slate-600 font-medium">الإجمالي:</span>
                                                <span data-item-total="{{ $item->id }}"
                                                      class="font-bold text-indigo-700 tabular-nums text-[11px] sm:text-xs md:text-sm">
                                                    {{ number_format($item->total_price, 2) }}
                                                    <span class="text-[9px] font-normal">{{ $currencySymbol }}</span>
                                                </span>
                                            </div>
                                        </div>

                                        {{-- Quantity Controls (AJAX) --}}
                                        <div class="flex items-center justify-end gap-1.5 sm:gap-2">
                                            <form action="{{ route('cart.update', $item) }}" method="POST"
                                                  class="inline-flex"
                                                  data-qty-form="{{ $item->id }}"
                                                  data-current-qty="{{ $item->quantity }}">
                                                @csrf
                                                <input type="hidden" name="quantity" value="{{ $item->quantity - 1 }}">
                                                <button type="submit"
                                                        data-qty-action="decrease"
                                                        data-item-id="{{ $item->id }}"
                                                        @disabled($item->quantity <= 1)
                                                        aria-label="تقليل الكمية"
                                                        class="w-11 h-11 rounded-xl bg-slate-100 hover:bg-slate-200
                                                               text-slate-700 hover:text-slate-900
                                                               flex items-center justify-center
                                                               ring-1 ring-slate-200/50 active:scale-95
                                                               disabled:opacity-40 disabled:cursor-not-allowed
                                                               transition-all duration-200">
                                                    <i class="fas fa-minus text-xs"></i>
                                                </button>
                                            </form>

                                            <span data-item-qty="{{ $item->id }}"
                                                  class="min-w-[2.25rem] sm:min-w-[2.5rem] text-center font-bold text-slate-900 tabular-nums text-sm md:text-base">
                                                {{ $item->quantity }}
                                            </span>

                                            <form action="{{ route('cart.update', $item) }}" method="POST"
                                                  class="inline-flex"
                                                  data-qty-form="{{ $item->id }}"
                                                  data-current-qty="{{ $item->quantity }}">
                                                @csrf
                                                <input type="hidden" name="quantity" value="{{ $item->quantity + 1 }}">
                                                <button type="submit"
                                                        data-qty-action="increase"
                                                        data-item-id="{{ $item->id }}"
                                                        aria-label="زيادة الكمية"
                                                        class="w-11 h-11 rounded-xl bg-slate-100 hover:bg-slate-200
                                                               text-slate-700 hover:text-slate-900
                                                               flex items-center justify-center
                                                               ring-1 ring-slate-200/50 active:scale-95
                                                               transition-all duration-200">
                                                    <i class="fas fa-plus text-xs"></i>
                                                </button>
                                            </form>
                                        </div>

                                        {{-- Save/Remove --}}
                                        <div class="flex items-center gap-1.5">
                                            <form action="{{ route('cart.save-for-later', $item) }}" method="POST" class="inline-flex">
                                                @csrf
                                                <button type="" title="حفظ للاحقاً"
                                                        class="inline-flex items-center justify-center gap-1.5
                                                               min-w-[44px] min-h-[44px] px-2.5 sm:px-3 py-2.5
                                                               text-slate-500 hover:text-indigo-600
                                                               bg-slate-50 hover:bg-indigo-50 rounded-lg
                                                               text-[10px] sm:text-xs font-medium
                                                               transition-all duration-200">
                                                    <i class="fas fa-bookmark text-xs"></i>
                                                    <span class="hidden sm:inline">حفظ</span>
                                                </button>
                                            </form>
<form action="{{ route('cart.remove', $item) }}" method="POST"
      class="inline-flex"
      data-remove-item-form="{{ $item->id }}">
    @csrf
    @method('DELETE')
    <button type="submit" title="حذف"
            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="حذف"
                                                        class="inline-flex items-center justify-center gap-1.5
                                                               min-w-[44px] min-h-[44px] px-2.5 sm:px-3 py-2.5
                                                               text-red-500 hover:text-red-700
                                                               bg-red-50/50 hover:bg-red-50 rounded-lg
                                                               text-[10px] sm:text-xs font-medium
                                                               transition-all duration-200">
                                                    <i class="fas fa-trash text-xs"></i>
                                                    <span class="hidden sm:inline">حذف</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        {{-- Branch Total --}}
                        <div class="px-3.5 sm:px-4 md:px-5 py-3.5 sm:py-4
                                    bg-gradient-to-l from-slate-50 via-white to-slate-50
                                    border-t-2 border-dashed border-slate-200">
                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                                shadow-sm shadow-indigo-500/20 flex items-center justify-center shrink-0">
                                        <i class="fas fa-calculator text-white text-[11px]"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] sm:text-xs font-bold text-slate-700">إجمالي الفرع</p>
                                        <p class="text-[10px] text-slate-500 tabular-nums">
                                            <span data-branch-items="{{ $branchId }}">{{ $branchItemCount }}</span> منتج · 
                                            <span data-branch-pieces="{{ $branchId }}">{{ $branchPieces }}</span> قطعة
                                        </p>
                                    </div>
                                </div>
                                <div class="text-end shrink-0">
                                    <p class="font-black text-indigo-700 tabular-nums tracking-tight
                                              text-base sm:text-lg md:text-xl">
                                        <span data-branch-subtotal="{{ $branchId }}">{{ number_format($branchSubtotal, 2) }}</span>
                                        <span class="text-[10px] sm:text-xs text-slate-500 font-bold">{{ $currencySymbol }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- ═══ Shipping Methods (Container for AJAX) ═══ --}}
                <div id="shipping-methods-container">
                    @include('cart._shipping-methods', [
                        'shippingGroups'          => $shippingGroups ?? [],
                        'selectedShippingMethods' => $selectedShippingMethods ?? [],
                        'currencySymbol'          => $currencySymbol,
                    ])
                </div>

                {{-- ═══ Saved for Later ═══ --}}
                @if($savedForLaterItems->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
                    <div class="flex items-center gap-2.5 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-50 to-amber-100
                                    ring-1 ring-amber-200/50 flex items-center justify-center shrink-0">
                            <i class="fas fa-bookmark text-amber-600 text-xs"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-xs sm:text-sm">محفوظات للاحقاً</h3>
                        <span class="px-2 py-0.5 bg-amber-100 text-amber-700 text-[10px] font-bold rounded-full tabular-nums">
                            {{ $savedForLaterItems->count() }}
                        </span>
                    </div>
                    <div class="space-y-2.5">
                        @foreach($savedForLaterItems as $savedItem)
                        <div class="flex items-center gap-3 p-2.5 sm:p-3
                                    bg-slate-50/80 rounded-xl hover:bg-slate-50
                                    transition-colors duration-200">
                            <img src="{{ $savedItem->product_image ?? 'https://placehold.co/80x80' }}"
                                 alt="{{ $savedItem->product_name }}"
                                 class="w-14 h-14 sm:w-16 sm:h-16 rounded-lg object-cover shrink-0
                                        ring-1 ring-slate-200/50">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs sm:text-sm font-semibold text-slate-800 truncate">
                                    {{ $savedItem->product_name }}
                                </p>
                                <p class="text-[11px] sm:text-xs text-slate-500 tabular-nums mt-0.5">
                                    {{ number_format($savedItem->unit_price, 2) }} {{ $currencySymbol }}
                                </p>
                            </div>
                            <form action="{{ route('cart.move-to-cart', $savedItem) }}" method="POST" class="inline-flex shrink-0">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-1.5
                                               min-w-[44px] min-h-[44px] px-3 py-2.5
                                               bg-gradient-to-l from-indigo-600 to-purple-600
                                               hover:from-indigo-700 hover:to-purple-700
                                               text-white text-[10px] sm:text-xs font-bold rounded-lg
                                               shadow-md shadow-indigo-500/20 hover:shadow-lg
                                               active:scale-95 transition-all duration-200">
                                    <i class="fas fa-cart-plus text-xs"></i>
                                    <span class="hidden sm:inline">نقل للسلة</span>
                                </button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Continue Shopping --}}
                <a href="{{ route('home') }}"
                   class="group flex items-center justify-center gap-2
                          py-3.5 sm:py-4 min-h-[48px] bg-white
                          border-2 border-dashed border-slate-300 hover:border-indigo-400
                          rounded-2xl text-xs sm:text-sm font-semibold
                          text-slate-600 hover:text-indigo-600 transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs group-hover:translate-x-1 transition-transform duration-300"></i>
                    <span>متابعة التسوق</span>
                </a>
            </div>

            {{-- ═══ RIGHT: Sticky Summary ═══ --}}
            <div class="lg:col-span-1 lg:self-start">
                <div class="lg:sticky lg:top-24 space-y-4 sm:space-y-5">

             {{-- ═══ Coupon ═══ --}}
<div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">
    <div class="flex items-center gap-2.5 mb-3">
        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                    ring-1 ring-indigo-200/50 flex items-center justify-center shrink-0">
            <i class="fas fa-ticket-alt text-indigo-600 text-xs"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-xs sm:text-sm">كود الخصم</h3>
    </div>

    {{-- Form View --}}
    <div data-coupon-form-view class="{{ $cart->applied_coupon_code ? 'hidden' : '' }}">
        <form action="{{ route('cart.coupon.apply') }}" method="POST"
              data-coupon-apply-form class="flex gap-2">
            @csrf
            <input type="text" name="coupon_code" placeholder="أدخل كود الخصم"
                   data-coupon-input
                   autocomplete="off"
                   maxlength="50"
                   class="flex-1 min-w-0 px-3 py-2.5 min-h-[44px]
                          border border-slate-200 rounded-xl text-xs sm:text-sm
                          bg-slate-50 focus:ring-2 focus:ring-indigo-500/20
                          focus:border-indigo-500 transition-all duration-200
                          disabled:opacity-60">
    <button type="submit"
        data-coupon-apply-btn
        class="px-4 py-2.5 min-h-[44px] min-w-[80px]
               bg-gradient-to-l from-indigo-600 to-purple-600
               hover:from-indigo-700 hover:to-purple-700 text-white
               rounded-xl text-xs sm:text-sm font-bold
               shadow-md shadow-indigo-500/20 hover:shadow-lg
               active:scale-95 disabled:opacity-60 disabled:cursor-wait
               transition-all duration-100 shrink-0
               flex items-center justify-center gap-1.5">
    <span>تطبيق</span>
</button>
        </form>
    </div>

    {{-- Applied View --}}
    <div data-coupon-applied-view class="{{ $cart->applied_coupon_code ? '' : 'hidden' }}">
        <div class="flex justify-between items-center gap-3 p-3
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 rounded-xl">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-sm shadow-emerald-500/30 flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <p data-coupon-code class="text-xs sm:text-sm font-bold text-emerald-900 font-mono truncate">
                        {{ $cart->applied_coupon_code }}
                    </p>
                    <p class="text-[10px] text-emerald-700">مُطبَّق بنجاح</p>
                </div>
            </div>
            <form action="{{ route('cart.coupon.remove') }}" method="POST"
                  data-coupon-remove-form class="shrink-0">
                @csrf
                <button type="submit" aria-label="إزالة الكوبون"
                        data-coupon-remove-btn
                        class="w-11 h-11 sm:w-10 sm:h-10 rounded-lg
                               bg-red-100 hover:bg-red-200 text-red-600
                               flex items-center justify-center
                               active:scale-95 disabled:opacity-60 disabled:cursor-wait
                               transition-all duration-200">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </form>
        </div>
    </div>
</div>

                    {{-- Summary --}}
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/70 p-4 sm:p-5 md:p-6">
                        <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                        shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-receipt text-white text-xs"></i>
                            </div>
                            <h3 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 tracking-tight">
                                ملخص الطلب
                            </h3>
                        </div>

                        <div class="space-y-3 text-xs sm:text-sm">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">المجموع الفرعي</span>
                                <span class="font-semibold text-slate-900 tabular-nums">
                                    <span data-cart-subtotal>{{ number_format($cart->subtotal, 2) }}</span>
                                    <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
                                </span>
                            </div>

                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">الشحن</span>
                                <span data-cart-shipping class="font-semibold tabular-nums">
                                    @if($shippingCost == 0)
                                        <span class="text-emerald-600 font-bold inline-flex items-center gap-1">
                                            <i class="fas fa-gift text-[10px]"></i>
                                            مجاني
                                        </span>
                                    @else
                                        <span class="text-slate-900">
                                            {{ number_format($shippingCost, 2) }}
                                            <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
                                        </span>
                                    @endif
                                </span>
                            </div>

                            @if($hasTax)
                            <div class="flex justify-between items-start gap-2">
                                <div class="min-w-0">
                                    <span class="text-slate-600 block">{{ $taxName }}</span>
                                    @if($pricesIncludeTax)
                                    <span class="text-[10px] text-slate-400 block mt-0.5">(مضمّنة بالسعر)</span>
                                    @endif
                                </div>
                                <span class="font-semibold text-slate-900 tabular-nums shrink-0">
                                    <span data-cart-tax>{{ number_format($calculatedTaxTotal, 2) }}</span>
                                    <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
                                </span>
                            </div>
                            @endif

               <div data-cart-discount-row
     class="flex justify-between items-center p-2.5
            bg-emerald-50/70 border border-emerald-200/60 rounded-lg
            {{ $discount > 0 ? '' : 'hidden' }}">
    <span class="text-emerald-800 font-medium inline-flex items-center gap-1.5">
        <i class="fas fa-tag text-[10px]"></i>
        الخصم:
    </span>
    <span class="font-bold text-emerald-700 tabular-nums">
        -<span data-cart-discount>{{ number_format($discount, 2) }}</span>
        <span class="text-[10px] font-normal">{{ $currencySymbol }}</span>
    </span>
</div>

                            <div class="pt-4 border-t-2 border-dashed border-slate-200">
                                <div class="flex justify-between items-center gap-2 flex-wrap">
                                    <span class="font-bold text-sm sm:text-base text-slate-900">الإجمالي</span>
                                    <span class="font-black text-lg sm:text-xl md:text-2xl lg:text-3xl
                                                 text-indigo-600 tabular-nums tracking-tight break-all
                                                 transition-colors duration-300">
                                        <span data-cart-grand-total>{{ number_format($grandTotal, 2) }}</span>
                                        <span class="text-xs sm:text-sm font-bold text-slate-500">{{ $currencySymbol }}</span>
                                    </span>
                                </div>
                            </div>
{{-- ✅ سطر "وفّرت" — يظهر/يختفي بـ JS --}}
<div data-cart-savings-row
     class="p-3 bg-gradient-to-l from-emerald-50 to-teal-50
            border border-emerald-200/60 rounded-xl
            {{ $totalSavings > 0 ? '' : 'hidden' }}">
    <p class="text-[11px] sm:text-xs text-emerald-900 text-center font-bold
              inline-flex items-center gap-1.5 w-full justify-center">
        <i class="fas fa-piggy-bank text-[10px]"></i>
        <span>وفّرت <span data-cart-savings>{{ number_format($totalSavings, 2) }}</span> {{ $currencySymbol }} 🎉</span>
    </p>
</div>
                        </div>

                        @if($checkoutBlockedReason)
                            <button type="button" disabled
                                    class="w-full mt-5 py-4 min-h-[56px] bg-slate-200 text-slate-500
                                           font-bold text-sm rounded-2xl cursor-not-allowed
                                           flex flex-col items-center justify-center gap-0.5">
                                <span class="inline-flex items-center gap-2">
                                    <i class="fas fa-lock text-xs"></i> إتمام الطلب
                                </span>
                                <span class="text-[10px] font-normal opacity-80">({{ $checkoutBlockedReason }})</span>
                            </button>
                        @else
                 <a href="{{ $checkoutUrl }}"
   id="checkout-btn"
   data-base-url="{{ route('orders.checkout') }}"
   data-address-id="{{ $selectedAddressId ?? '' }}"
                               class="group relative w-full mt-5 py-4 min-h-[56px]
                                      bg-gradient-to-l from-indigo-600 to-purple-600
                                      hover:from-indigo-700 hover:to-purple-700 text-white
                                      font-bold text-sm rounded-2xl
                                      shadow-lg shadow-indigo-500/30
                                      hover:shadow-xl hover:shadow-indigo-500/40
                                      hover:-translate-y-0.5 flex items-center justify-center gap-2.5
                                      transition-all duration-300 overflow-hidden">
                                <div class="absolute inset-0 bg-white/0 group-hover:bg-white/10 transition-colors duration-300"></div>
                                <i class="fas fa-lock text-xs relative"></i>
                                <span class="relative">إتمام الطلب</span>
                                <i class="fas fa-arrow-left text-xs relative
                                          group-hover:-translate-x-1 transition-transform duration-300"></i>
                            </a>
                        @endif

                        <div class="mt-5 pt-4 border-t border-slate-100">
                            <div class="grid grid-cols-3 gap-2">
                                @php
                                    $trustBadges = [
                                        ['icon' => 'fa-shield-halved', 'color' => 'emerald', 'label' => 'دفع آمن'],
                                        ['icon' => 'fa-truck-fast',    'color' => 'indigo',  'label' => 'توصيل سريع'],
                                        ['icon' => 'fa-undo',          'color' => 'amber',   'label' => 'إرجاع مجاني'],
                                    ];
                                @endphp
                                @foreach($trustBadges as $badge)
                                <div class="flex flex-col items-center gap-1.5 py-2 rounded-xl
                                            bg-{{ $badge['color'] }}-50/60
                                            border border-{{ $badge['color'] }}-100/70">
                                    <i class="fas {{ $badge['icon'] }} text-{{ $badge['color'] }}-600 text-base"></i>
                                    <p class="text-[10px] sm:text-[11px] text-slate-600 font-medium">{{ $badge['label'] }}</p>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="relative overflow-hidden rounded-2xl
                                bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50
                                border border-indigo-100 p-4 sm:p-5">
                        <div class="absolute -top-12 -end-12 w-32 h-32 bg-indigo-200/30 rounded-full blur-2xl"></div>
                        <div class="relative flex items-start gap-3">
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white shadow-sm
                                        flex items-center justify-center shrink-0">
                                <i class="fas fa-headset text-indigo-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm mb-0.5">تحتاج مساعدة؟</p>
                                <p class="text-[10px] sm:text-xs text-slate-600 mb-2">فريق الدعم متاح 24/7</p>
                                <a href="#" class="inline-flex items-center gap-1.5
                                                   text-[11px] sm:text-xs font-bold
                                                   text-indigo-600 hover:text-indigo-700
                                                   transition-colors">
                                    <i class="fab fa-whatsapp text-sm"></i>
                                    <span>تواصل معنا</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @else
        {{-- ═══ EMPTY CART ═══ --}}
        <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl
                    border border-slate-200/70 shadow-sm p-8 sm:p-12 md:p-16 text-center">
            <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>
            <div class="relative">
                <div class="relative inline-block mb-5 sm:mb-6">
                    <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                    <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 rounded-3xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-2xl shadow-indigo-500/30 flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-white text-3xl sm:text-4xl md:text-5xl"></i>
                    </div>
                </div>
                <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                    سلتك فارغة
                </h3>
                <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                    ابدأ التسوق واكتشف آلاف المنتجات الرائعة بأسعار لا تُقاوَم
                </p>
                <div class="flex items-center justify-center gap-2 sm:gap-3 flex-wrap mb-8 sm:mb-12">
                    <a href="{{ route('home') }}"
                       class="group inline-flex items-center gap-2 px-5 sm:px-6 py-3 min-h-[48px]
                              bg-gradient-to-l from-indigo-600 to-purple-600
                              hover:from-indigo-700 hover:to-purple-700 text-white
                              font-bold text-xs sm:text-sm rounded-xl
                              shadow-lg shadow-indigo-500/30 hover:shadow-xl hover:-translate-y-0.5
                              transition-all duration-300">
                        <i class="fas fa-shopping-bag text-sm group-hover:scale-110 transition-transform duration-300"></i>
                        <span>تصفح المنتجات</span>
                    </a>
                    @auth
                    <a href="{{ route('wishlist.index') }}"
                       class="group inline-flex items-center gap-2 px-5 sm:px-6 py-3 min-h-[48px]
                              bg-white border-2 border-slate-200 hover:border-rose-300
                              text-slate-700 hover:text-rose-600 font-bold text-xs sm:text-sm
                              rounded-xl hover:-translate-y-0.5 transition-all duration-300">
                        <i class="fas fa-heart text-sm group-hover:scale-110 transition-transform duration-300"></i>
                        <span>المفضلة</span>
                    </a>
                    @endauth
                </div>
                <div class="pt-6 sm:pt-8 border-t border-slate-100">
                    <p class="text-[10px] sm:text-xs font-semibold text-slate-400 uppercase tracking-[0.15em] mb-4">
                        اكتشف المزيد
                    </p>
                    @php
                        $emptyCategories = \App\Models\Category::whereNull('parent_id')
                            ->where('is_active', true)->limit(4)->get();
                    @endphp
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3 max-w-2xl mx-auto">
                        @foreach($emptyCategories as $cat)
                        <a href="{{ route('products.index', ['category' => $cat->id]) }}"
                           class="group flex flex-col items-center gap-2 p-3 sm:p-4
                                  bg-slate-50 hover:bg-white border border-transparent hover:border-indigo-200
                                  rounded-xl sm:rounded-2xl hover:shadow-md hover:shadow-indigo-500/5
                                  hover:-translate-y-0.5 transition-all duration-300">
                            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl
                                        bg-gradient-to-br from-indigo-50 to-indigo-100
                                        ring-1 ring-indigo-200/50 flex items-center justify-center
                                        group-hover:scale-110 group-hover:rotate-3 transition-all duration-300">
                                <i class="fas fa-tag text-indigo-600 text-sm"></i>
                            </div>
                            <span class="text-[11px] sm:text-xs font-semibold text-slate-700 text-center
                                         group-hover:text-indigo-600 transition-colors duration-200">
                                {{ $cat->name }}
                            </span>
                        </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
{{-- ═══════════════════════════════════════════════════════════════
     🗺️ Map Address Modal
═══════════════════════════════════════════════════════════════ --}}
<div id="map-address-modal" class="fixed inset-0 z-[9999] hidden">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
         onclick="closeMapModal()"></div>

    {{-- Dialog --}}
    <div class="relative h-full flex items-start sm:items-center justify-center
                p-3 sm:p-4 overflow-y-auto">
        <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl my-4 sm:my-8
                    flex flex-col max-h-[calc(100vh-2rem)]">

            {{-- Header --}}
            <div class="shrink-0 p-4 border-b border-slate-100
                        flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-map-marked-alt text-white text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate">
                            تحديد موقع جديد
                        </h2>
                        <p class="text-[10px] sm:text-xs text-slate-500">
                            انقر على الخريطة أو استخدم موقعك الحالي
                        </p>
                    </div>
                </div>
                <button type="button"
                        onclick="closeMapModal()"
                        aria-label="إغلاق"
                        class="w-9 h-9 rounded-lg
                               hover:bg-slate-100 text-slate-500
                               flex items-center justify-center shrink-0
                               active:scale-95 transition-all">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            {{-- Body --}}
            <form id="new-address-form"
                  action="{{ route('customer.addresses.store') }}"
                  method="POST"
                  class="flex-1 overflow-y-auto p-4 space-y-4">
                @csrf

                <input type="hidden" name="is_default_shipping" value="0">
                <input type="hidden" name="type"   value="home">
                <input type="hidden" name="label"  value="عنوان من الخريطة">
                <input type="hidden" name="country" value="السعودية">

                {{-- Name + Phone --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            الاسم الكامل <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="full_name" required
                               value="{{ auth()->user()->name ?? '' }}"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm
                                      border border-slate-200 rounded-xl
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            رقم الهاتف <span class="text-red-500">*</span>
                        </label>
                        <input type="tel" name="phone" required
                               value="{{ auth()->user()->phone ?? '' }}"
                               dir="ltr"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm font-mono
                                      border border-slate-200 rounded-xl
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                </div>

                {{-- Map Picker --}}
                <x-map-picker
                    :lat="null"
                    :lng="null"
                    name-lat="latitude"
                    name-lng="longitude"
                    name-country="country_code"
                    city-field="city"
                    district-field="district"
                    street-field="street"
                    :zoom="16"
                    height="300px"
                />

                {{-- Address details --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            المدينة <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="city"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm
                                      border border-slate-200 rounded-xl bg-slate-50
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            الحي
                        </label>
                        <input type="text" name="district"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm
                                      border border-slate-200 rounded-xl bg-slate-50
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                            الشارع
                        </label>
                        <input type="text" name="street"
                               class="w-full px-3 py-2.5 min-h-[44px] text-sm
                                      border border-slate-200 rounded-xl bg-slate-50
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                </div>
            </form>

            {{-- Footer --}}
            <div class="shrink-0 p-4 border-t border-slate-100
                        flex flex-col-reverse sm:flex-row gap-2">
                <button type="button"
                        onclick="closeMapModal()"
                        class="flex-1 py-3 min-h-[48px]
                               bg-slate-100 hover:bg-slate-200 text-slate-700
                               font-bold text-sm rounded-xl
                               active:scale-[0.98] transition-all">
                    إلغاء
                </button>
                <button type="button"
                        onclick="saveNewAddress()"
                        id="save-address-btn"
                        class="flex-[2] py-3 min-h-[48px]
                               bg-gradient-to-l from-emerald-600 to-teal-600
                               hover:from-emerald-700 hover:to-teal-700
                               text-white font-bold text-sm rounded-xl
                               shadow-md shadow-emerald-500/30 hover:shadow-lg
                               active:scale-[0.98] transition-all
                               flex items-center justify-center gap-2">
                    <i class="fas fa-check"></i>
                    <span>حفظ واستخدام العنوان</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    @media (max-width: 1024px) {
        .lg\:sticky { position: static; }
    }
    /* حالة التحميل */
    [data-cart-item].is-loading {
        opacity: 0.5;
        pointer-events: none;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    'use strict';

    const CSRF   = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const fmt    = (n) => Number(n || 0).toFixed(2);
    const setText = (sel, val) => {
        document.querySelectorAll(sel).forEach(el => el.textContent = val);
    };

    /* ══════════════════════════════════════════
       Toast
    ══════════════════════════════════════════ */
    function showToast(msg, type = 'info') {
        const colors = { error: 'bg-red-600', success: 'bg-emerald-600', info: 'bg-slate-800' };
        const t = document.createElement('div');
        t.className = `fixed bottom-6 left-1/2 -translate-x-1/2 z-[9999]
                       ${colors[type]} text-white px-5 py-3 rounded-xl
                       shadow-2xl text-sm font-semibold
                       transition-all duration-300 opacity-0 translate-y-2`;
        t.textContent = msg;
        document.body.appendChild(t);
        requestAnimationFrame(() => t.classList.remove('opacity-0', 'translate-y-2'));
        setTimeout(() => {
            t.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => t.remove(), 300);
        }, 2500);
    }

    /* ══════════════════════════════════════════
       تحديث الإجماليات
    ══════════════════════════════════════════ */
function updateCartTotals(data) {
    if (!data || !data.cart) return;

    // ═══════════════════════════════════════════════════════════
    // 💰 تحديث الإجماليات
    // ═══════════════════════════════════════════════════════════
    setText('[data-cart-subtotal]',     fmt(data.cart.subtotal));
    setText('[data-cart-tax]',          fmt(data.cart.tax));
    setText('[data-cart-grand-total]',  fmt(data.cart.grand_total));
    setText('[data-cart-savings]',      fmt(data.cart.savings));

    // ═══ Discount Row ═══
    const discountRow = document.querySelector('[data-cart-discount-row]');
    if (discountRow) {
        if (data.cart.discount > 0) {
            discountRow.classList.remove('hidden');
            setText('[data-cart-discount]', fmt(data.cart.discount));
        } else {
            discountRow.classList.add('hidden');
            setText('[data-cart-discount]', '0.00');
        }
    }

    // ═══ Counts (داخل صفحة السلة) ═══
    if (data.cart.items_count !== undefined) {
        setText('[data-cart-items-count]',  data.cart.items_count);
        setText('[data-cart-pieces-count]', data.cart.pieces_count);
    }

    // ═══ Shipping ═══
    const shipEl = document.querySelector('[data-cart-shipping]');
    if (shipEl) {
        shipEl.innerHTML = data.cart.shipping > 0
            ? `<span class="text-slate-900">${fmt(data.cart.shipping)}
                 <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
               </span>`
            : `<span class="text-emerald-600 font-bold inline-flex items-center gap-1">
                 <i class="fas fa-gift text-[10px]"></i> مجاني
               </span>`;
    }

    // ═══ Free Shipping Progress ═══
    if (data.free_shipping) {
        const bar = document.querySelector('[data-free-shipping-bar]');
        if (bar) bar.style.width = data.free_shipping.progress + '%';
        setText('[data-free-shipping-percent]', Math.round(data.free_shipping.progress) + '%');
        setText('[data-free-shipping-remaining]', fmt(data.free_shipping.remaining));
    }

    // ═══ Savings Row ═══
    const savingsRow = document.querySelector('[data-cart-savings-row]');
    if (savingsRow) {
        if (data.cart.savings > 0) {
            savingsRow.classList.remove('hidden');
        } else {
            savingsRow.classList.add('hidden');
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 🎯 ✅ الحل — مزامنة عدادات النافبار + mobile-nav
    // ═══════════════════════════════════════════════════════════
    if (window.BadgeBus && data.counts) {
        // ✅ الطريقة المثالية: استخدام counts من السيرفر
        window.BadgeBus.emit(data.counts);
    } else {
        // 🛟 Fallback: تحديث مباشر لعداد السلة فقط
        const cartCount = data.cart.items_count ?? 0;
        document.querySelectorAll('[data-cart-count]').forEach(el => {
            el.textContent = cartCount > 99 ? '99+' : cartCount;
            el.classList.toggle('hidden', cartCount <= 0);

            if (cartCount > 0) {
                el.classList.add('animate-bounce');
                setTimeout(() => el.classList.remove('animate-bounce'), 600);
            }
        });
    }
} // ← نهاية الدالة (بعد savingsRow)
    /* ═══════════════════════════════════════════════════════════
       ⭐ Quantity AJAX (Optimistic UI)
    ═══════════════════════════════════════════════════════════ */
    document.querySelectorAll('form[data-qty-form]').forEach(form => {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn?.disabled) return;

            const itemId = form.dataset.qtyForm;
            const row    = document.querySelector(`[data-cart-item="${itemId}"]`);
            const qtyEl  = document.querySelector(`[data-item-qty="${itemId}"]`);
            const action = submitBtn?.dataset.qtyAction;

            const currentQty = parseInt(qtyEl?.textContent.trim() || '0', 10);
            const newQty     = action === 'increase'
                ? currentQty + 1
                : Math.max(1, currentQty - 1);

            // ✅ Optimistic UI — تحديث فوري
            const previousQty = currentQty;
            if (qtyEl) qtyEl.textContent = newQty;
            if (submitBtn) submitBtn.disabled = true;
            row?.classList.add('bg-indigo-50/30');

            // منع النقر المزدوج
            const decBtn = form.parentElement.querySelector('[data-qty-action="decrease"]');
            const incBtn = form.parentElement.querySelector('[data-qty-action="increase"]');
            if (decBtn) decBtn.disabled = newQty <= 1;
            if (incBtn) incBtn.disabled = true;

            const formData = new FormData(form);
            formData.set('quantity', newQty);

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'فشل التحديث');

                setText(`[data-item-qty="${data.item.id}"]`, data.item.quantity);

                const itemTotalEl = document.querySelector(`[data-item-total="${data.item.id}"]`);
                if (itemTotalEl) {
                    const currencySpan = itemTotalEl.querySelector('span');
                    const currencyHtml = currencySpan ? currencySpan.outerHTML : '';
                    itemTotalEl.innerHTML = fmt(data.item.total_price) + ' ' + currencyHtml;
                }

                document.querySelectorAll(`form[data-qty-form="${data.item.id}"]`).forEach(f => {
                    const btn   = f.querySelector('button[data-qty-action]');
                    const a     = btn?.dataset.qtyAction;
                    const input = f.querySelector('input[name="quantity"]');
                    if (input && a) {
                        input.value = a === 'increase'
                            ? data.item.quantity + 1
                            : Math.max(0, data.item.quantity - 1);
                    }
                });

                if (data.branch) {
                    setText(`[data-branch-subtotal="${data.branch.id}"]`, fmt(data.branch.subtotal));
                    setText(`[data-branch-items="${data.branch.id}"]`,   data.branch.items);
                    setText(`[data-branch-pieces="${data.branch.id}"]`,  data.branch.pieces);
                }

                updateCartTotals(data);
                if (typeof refreshCheckoutLink === 'function') refreshCheckoutLink();

                if (data.cart?.is_empty) { window.location.reload(); return; }

            } catch (err) {
                if (qtyEl) qtyEl.textContent = previousQty;
                showToast(err.message || 'حدث خطأ', 'error');
            } finally {
                if (decBtn) decBtn.disabled = parseInt(qtyEl?.textContent.trim() || '1', 10) <= 1;
                if (incBtn) incBtn.disabled = false;
                row?.classList.remove('bg-indigo-50/30');
            }
        });
    });

    /* ═══════════════════════════════════════════════════════════
       Shipping AJAX
    ═══════════════════════════════════════════════════════════ */
    const shippingForm  = document.getElementById('shipping-form');
    const addressSelect = shippingForm?.querySelector('select[name="shipping_address_id"]');

    if (shippingForm) {
        shippingForm.addEventListener('submit', (e) => e.preventDefault());
    }

    function refreshCheckoutLink() {
        const btn = document.getElementById('checkout-btn');
        if (!btn) return;

        const baseUrl   = btn.dataset.baseUrl;
        const addressId = document.querySelector('[data-shipping-address-select]')?.value || '';

        const methods = {};
        document.querySelectorAll('input[data-shipping-method-radio]:checked').forEach(radio => {
            const match = radio.name.match(/shipping_methods\[(\d+)\]/);
            if (match) methods[match[1]] = radio.value;
        });

        const params = new URLSearchParams();
        if (addressId) params.append('shipping_address_id', addressId);
        Object.entries(methods).forEach(([branchId, methodId]) => {
            params.append(`shipping_methods[${branchId}]`, methodId);
        });

        btn.href = baseUrl + (params.toString() ? '?' + params.toString() : '');
    }

    async function submitShipping({ refreshHtml = false } = {}) {
        if (!shippingForm || !addressSelect?.value) return;

        const formData = new FormData(shippingForm);
        formData.append('refresh_html', refreshHtml ? '1' : '0');

        try {
            const res = await fetch('{{ url('/cart/update-shipping') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل تحديث الشحن');

            if (refreshHtml && data.shipping_html) {
                const container = document.getElementById('shipping-methods-container');
                if (container) {
                    container.innerHTML = data.shipping_html;
                    bindShippingRadios();
                }
            }

            updateCartTotals(data);
            refreshCheckoutLink(); // ✅ في المكان الصحيح

        } catch (err) {
            showToast(err.message || 'حدث خطأ', 'error');
        }
    }

    function bindShippingRadios() {
        document.querySelectorAll('input[data-shipping-method-radio]').forEach(radio => {
            radio.removeEventListener('change', radio._shippingHandler);

            radio._shippingHandler = (e) => {
                const clickedRadio = e.target;
                const groupName    = clickedRadio.name;

                document.querySelectorAll(`input[name="${groupName}"]`).forEach(r => {
                    const label = r.closest('label');
                    if (!label) return;

                    if (r.checked) {
                        label.classList.add('border-indigo-500', 'bg-indigo-50/50',
                                            'shadow-sm', 'shadow-indigo-500/10');
                        label.classList.remove('border-slate-200', 'hover:border-slate-300',
                                              'hover:bg-slate-50/50');
                    } else {
                        label.classList.remove('border-indigo-500', 'bg-indigo-50/50',
                                               'shadow-sm', 'shadow-indigo-500/10');
                        label.classList.add('border-slate-200', 'hover:border-slate-300',
                                            'hover:bg-slate-50/50');
                    }
                });

                submitShipping({ refreshHtml: false });
            };

            radio.addEventListener('change', radio._shippingHandler);
        });
    }

    if (addressSelect) {
        addressSelect.addEventListener('change', () => {
            submitShipping({ refreshHtml: true });
        });
    }
/* ═══════════════════════════════════════════════════════════
   🗑️ حذف منتج واحد (AJAX)
═══════════════════════════════════════════════════════════ */
/* ═══════════════════════════════════════════════════════════
   🗑️ حذف منتج واحد — Optimistic UI (فوري!)
═══════════════════════════════════════════════════════════ */
document.querySelectorAll('form[data-remove-item-form]').forEach(form => {
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const itemId = form.dataset.removeItemForm;
        if (!confirm('حذف هذا المنتج من السلة؟')) return;

        const row = document.querySelector(`[data-cart-item="${itemId}"]`);
        const btn = form.querySelector('button[type="submit"]');
        if (!row) return;

        // ✅ 1) إخفاء فوري (قبل الطلب) — بدون انتظار
        const rowHeight = row.offsetHeight;
        row.style.transition = 'all 0.25s ease';
        row.style.height = rowHeight + 'px';
        row.style.overflow = 'hidden';
        row.style.pointerEvents = 'none';

        // إجبار المتصفح على تطبيق الارتفاع قبل التصغير
        row.getBoundingClientRect();

        row.style.opacity = '0';
        row.style.transform = 'translateX(-30px)';
        row.style.height = '0';
        row.style.paddingTop = '0';
        row.style.paddingBottom = '0';
        row.style.marginTop = '0';
        row.style.marginBottom = '0';
        row.style.borderWidth = '0';

        if (btn) btn.disabled = true;

        // إزالة العنصر من DOM بعد الانتهاء من التصغير (250ms)
        const removeTimer = setTimeout(() => row.remove(), 250);

        // ✅ 2) إرسال الطلب (في الخلفية)
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: new FormData(form),
            });

            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل الحذف');

            updateCartTotals(data);

            // السلة فارغة → إعادة تحميل
            if (data.cart?.is_empty) {
                setTimeout(() => window.location.reload(), 350);
                return;
            }

            // الفرع أصبح فارغاً → احذف بطاقة الفرع
            if (data.branch?.branch_empty) {
                const branchCard = document.querySelector(`[data-branch-card="${data.branch.id}"]`);
                if (branchCard) {
                    branchCard.style.transition = 'all 0.3s ease';
                    branchCard.style.opacity = '0';
                    branchCard.style.transform = 'scale(0.95)';
                    setTimeout(() => branchCard.remove(), 300);
                }
                setTimeout(() => {
                    if (typeof submitShipping === 'function') {
                        submitShipping({ refreshHtml: true });
                    }
                }, 350);
            } else if (data.branch) {
                setText(`[data-branch-subtotal="${data.branch.id}"]`, fmt(data.branch.subtotal));
                setText(`[data-branch-items="${data.branch.id}"]`,   data.branch.items);
                setText(`[data-branch-pieces="${data.branch.id}"]`,  data.branch.pieces);
            }

            if (typeof refreshCheckoutLink === 'function') refreshCheckoutLink();
            showToast('تم حذف المنتج ✅', 'success');

        } catch (err) {
            // ❌ فشل → استعادة العنصر
            clearTimeout(removeTimer);
            row.style.transition = 'all 0.3s ease';
            row.style.opacity = '1';
            row.style.transform = '';
            row.style.height = rowHeight + 'px';
            row.style.paddingTop = '';
            row.style.paddingBottom = '';
            row.style.marginTop = '';
            row.style.marginBottom = '';
            row.style.borderWidth = '';
            row.style.pointerEvents = '';

            setTimeout(() => {
                row.style.height = '';
                row.style.overflow = '';
            }, 300);

            if (btn) btn.disabled = false;
            showToast(err.message || 'حدث خطأ', 'error');
        }
    });
});
/* ═══════════════════════════════════════════════════════════
   🏪 حذف كل منتجات فرع (AJAX)
═══════════════════════════════════════════════════════════ */
/* ═══════════════════════════════════════════════════════════
   🏪 حذف فرع كامل — Optimistic UI (فوري!)
═══════════════════════════════════════════════════════════ */
document.querySelectorAll('form[data-remove-branch-form]').forEach(form => {
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const branchId   = form.dataset.removeBranchForm;
        const branchName = form.dataset.branchName || 'هذا الفرع';
        if (!confirm(`حذف كل منتجات ${branchName}؟`)) return;

        const card = document.querySelector(`[data-branch-card="${branchId}"]`);
        const btn  = form.querySelector('button[type="submit"]');
        if (!card) return;

        // ✅ 1) إخفاء فوري
        const cardHeight = card.offsetHeight;
        card.style.transition = 'all 0.3s ease';
        card.style.height = cardHeight + 'px';
        card.style.overflow = 'hidden';
        card.style.pointerEvents = 'none';
        card.getBoundingClientRect();

        card.style.opacity = '0';
        card.style.transform = 'scale(0.92)';
        card.style.height = '0';
        card.style.marginTop = '0';
        card.style.marginBottom = '0';
        card.style.paddingTop = '0';
        card.style.paddingBottom = '0';

        if (btn) btn.disabled = true;

        const removeTimer = setTimeout(() => card.remove(), 300);

        // ✅ 2) إرسال الطلب
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: new FormData(form),
            });

            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل الحذف');

            updateCartTotals(data);

            if (data.cart?.is_empty) {
                setTimeout(() => window.location.reload(), 350);
                return;
            }

            // تحديث طرق الشحن (بطاقة الفرع اختفت)
            setTimeout(() => {
                if (typeof submitShipping === 'function') {
                    submitShipping({ refreshHtml: true });
                }
            }, 350);

            if (typeof refreshCheckoutLink === 'function') refreshCheckoutLink();
            showToast(`تم حذف منتجات ${branchName} ✅`, 'success');

        } catch (err) {
            // ❌ فشل → استعادة
            clearTimeout(removeTimer);
            card.style.transition = 'all 0.3s ease';
            card.style.opacity = '1';
            card.style.transform = '';
            card.style.height = cardHeight + 'px';
            card.style.marginTop = '';
            card.style.marginBottom = '';
            card.style.paddingTop = '';
            card.style.paddingBottom = '';
            card.style.pointerEvents = '';

            setTimeout(() => {
                card.style.height = '';
                card.style.overflow = '';
            }, 300);

            if (btn) btn.disabled = false;
            showToast(err.message || 'حدث خطأ', 'error');
        }
    });
});
/* ═══════════════════════════════════════════════════════════
   🗺️ Map Modal Logic
═══════════════════════════════════════════════════════════ */
window.openMapModal = function () {
    const modal = document.getElementById('map-address-modal');
    if (!modal) return;

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    // ✅ إعادة حساب أبعاد الخريطة (لأنها أُنشئت وهي مخفية)
    setTimeout(() => window.dispatchEvent(new Event('resize')), 150);
    setTimeout(() => window.dispatchEvent(new Event('resize')), 400);
};

window.closeMapModal = function () {
    const modal = document.getElementById('map-address-modal');
    if (!modal) return;

    modal.classList.add('hidden');
    document.body.style.overflow = '';
};

window.saveNewAddress = async function () {
    const form = document.getElementById('new-address-form');
    const btn  = document.getElementById('save-address-btn');
    if (!form || !btn) return;

    // ✅ التحقق من الحقول الإجبارية
    const name     = form.querySelector('[name="full_name"]').value.trim();
    const phone    = form.querySelector('[name="phone"]').value.trim();
    const city     = form.querySelector('[name="city"]').value.trim();
    const latitude = form.querySelector('[name="latitude"]').value;
    const longitude= form.querySelector('[name="longitude"]').value;

    if (!name || !phone) {
        showToast('يرجى إدخال الاسم ورقم الهاتف', 'error');
        return;
    }
    if (!latitude || !longitude || !city) {
        showToast('يرجى تحديد موقعك على الخريطة أولاً', 'error');
        return;
    }

    // حالة تحميل
    const originalHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';

    try {
        const res = await fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: new FormData(form),
        });

        const data = await res.json();

        if (!res.ok || !data.success) {
            // معالجة أخطاء Validation
            if (data.errors) {
                const first = Object.values(data.errors)[0]?.[0];
                throw new Error(first || 'تحقق من البيانات');
            }
            throw new Error(data.message || 'فشل حفظ العنوان');
        }

        // ✅ 1) أضف العنوان الجديد للقائمة واختره
        const select = document.querySelector('[data-shipping-address-select]');
        if (select) {
            const opt = document.createElement('option');
            opt.value = data.address.id;
            opt.textContent = data.address.full_address;
            opt.selected = true;
            select.appendChild(opt);
        }

        // ✅ 2) إغلاق المودال
        window.closeMapModal();

        // ✅ 3) إعادة حساب الشحن بالعنوان الجديد
        await submitShipping({ refreshHtml: true });

        // ✅ 4) تحديث رابط إتمام الطلب
        if (typeof refreshCheckoutLink === 'function') refreshCheckoutLink();

        showToast('✅ تم إضافة العنوان وتحديث الشحن', 'success');

    } catch (err) {
        showToast(err.message || 'حدث خطأ', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    }
};

// ✅ إغلاق المودال بـ ESC
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('map-address-modal');
        if (modal && !modal.classList.contains('hidden')) {
            window.closeMapModal();
        }
    }
});
/* ═══════════════════════════════════════════════════════════
   🎟️ Coupon AJAX — فوري وسلس
═══════════════════════════════════════════════════════════ */
function swapCouponView(applied, code = null) {
    const formView    = document.querySelector('[data-coupon-form-view]');
    const appliedView = document.querySelector('[data-coupon-applied-view]');
    const codeEl      = document.querySelector('[data-coupon-code]');
    if (!formView || !appliedView) return;

    if (applied) {
        formView.classList.add('hidden');
        appliedView.classList.remove('hidden');
        if (codeEl && code) codeEl.textContent = code;
    } else {
        appliedView.classList.add('hidden');
        formView.classList.remove('hidden');
        const input = formView.querySelector('[data-coupon-input]');
        if (input) { input.value = ''; input.focus(); }
    }
}
/* ─── تطبيق الكوبون — Optimistic UI (فوري!) ─── */
document.querySelectorAll('form[data-coupon-apply-form]').forEach(form => {
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const input = form.querySelector('[data-coupon-input]');
        const btn   = form.querySelector('[data-coupon-apply-btn]');
        if (!input || !btn) return;

        const code = input.value.trim();
        if (!code) {
            showToast('يرجى إدخال كود الخصم', 'error');
            input.focus();
            return;
        }

        // ✅ 1) فوراً: تبديل فوري للعرض المُطبَّق (0ms)
        swapCouponView(true, code);

        // ✅ 2) مؤشر تحميل صغير داخل "مُطبَّق" بدلاً من زر
        const codeEl = document.querySelector('[data-coupon-code]');
        if (codeEl) {
            codeEl.innerHTML = `${code}
                <i class="fas fa-spinner fa-spin text-[10px] opacity-60 ms-1"
                   data-coupon-spinner></i>`;
        }

        // ✅ 3) بناء FormData قبل أي تعطيل
        const formData = new FormData(form);
        formData.set('coupon_code', code);

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                // ❌ استخرج الرسالة الحقيقية
                let errMsg = data.message || 'فشل تطبيق الكوبون';
                if (data.errors) {
                    const first = Object.values(data.errors).flat()[0];
                    if (first) errMsg = first;
                }
                throw new Error(errMsg);
            }

            // ✅ نجح — أزل مؤشر التحميل
            document.querySelector('[data-coupon-spinner]')?.remove();
            if (codeEl && data.coupon?.code) {
                codeEl.textContent = data.coupon.code;
            }

            // حدّث الإجماليات + الرابط
            updateCartTotals(data);
            if (typeof refreshCheckoutLink === 'function') refreshCheckoutLink();

            showToast('🎉 ' + (data.message || 'تم تطبيق الكوبون'), 'success');

        } catch (err) {
            // ❌ فشل → rollback كامل
            swapCouponView(false);
            if (input) {
                input.value = code;
                input.focus();
                input.select();
            }
            showToast(err.message || 'حدث خطأ', 'error');
        }
    });
});

/* ─── إزالة الكوبون ─── */
/* ─── إزالة الكوبون — Optimistic UI (فوري!) ─── */
document.querySelectorAll('form[data-coupon-remove-form]').forEach(form => {
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        // ✅ احفظ الحالة للـ rollback
        const codeEl       = document.querySelector('[data-coupon-code]');
        const originalCode = codeEl?.textContent?.trim() || '';

        // ✅ 1) فوراً: إخفاء "مُطبَّق" وإظهار حقل الإدخال
        swapCouponView(false);

        // ✅ 2) بناء FormData
        const formData = new FormData(form);

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'فشل إزالة الكوبون');

            // حدّث الإجماليات
            updateCartTotals(data);
            if (typeof refreshCheckoutLink === 'function') refreshCheckoutLink();

            showToast('تم إزالة الكوبون', 'success');

        } catch (err) {
            // ❌ فشل → استعد "مُطبَّق"
            swapCouponView(true, originalCode);
            showToast(err.message || 'حدث خطأ', 'error');
        }
    });
});
    bindShippingRadios();
})();
</script>
@endpush