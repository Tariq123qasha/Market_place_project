{{-- resources/views/checkout/index.blade.php --}}
@extends('layouts.app')
@section('title', 'إتمام الطلب')

@section('content')
@php
    /* ═══════════════════════════════════════════════════════════════
       الإعدادات
    ═══════════════════════════════════════════════════════════════ */
    $general = $appSettings['general'] ?? [];
    $store   = $appSettings['store']   ?? [];
    $tax     = $appSettings['tax']     ?? [];
    $payment = $appSettings['payment'] ?? [];

    /* ─── العملة ─── */
    $currencyCode = $general['default_currency'] ?? 'SAR';
    $currencySymbol = match($currencyCode) {
        'SAR' => 'ر.س', 'USD' => '$', 'AED' => 'د.إ', 'EGP' => 'ج.م',
        default => 'ر.س',
    };

    /* ─── الضريبة ─── */
    $taxEnabled       = $tax['tax_enabled'] ?? true;
    $taxName          = $tax['tax_name'] ?? 'ضريبة القيمة المضافة';
    $defaultTaxRate   = (float) ($tax['tax_rate'] ?? 0);
    $pricesIncludeTax = $tax['prices_include_tax'] ?? true;

    /* ─── COD ─── */
    $codEnabled       = $payment['cod_enabled'] ?? true;
    $codFee           = (float) ($payment['cod_fee'] ?? 0);
    $codMinAmount     = !empty($payment['cod_min_amount']) ? (float) $payment['cod_min_amount'] : null;
    $codMaxAmount     = !empty($payment['cod_max_amount']) ? (float) $payment['cod_max_amount'] : null;
    $codAllowedCities = $payment['cod_allowed_cities'] ?? [];

    /* ─── الضريبة ─── */
    $calculatedTaxTotal = 0;
    if ($taxEnabled) {
        foreach ($cart->items as $item) {
            $itemRate = (float) ($item->tax_rate > 0 ? $item->tax_rate : $defaultTaxRate);
            $calculatedTaxTotal += (($item->unit_price * $item->quantity) * $itemRate) / 100;
        }
        $calculatedTaxTotal = round($calculatedTaxTotal, 2);
    }
    $hasTax = $taxEnabled && $calculatedTaxTotal > 0;

    /* ─── الإجمالي ─── */
    $subtotal     = $cart->subtotal;
    $shippingCost = $totalShipping ?? 0;
    $discount     = $cart->discount_total ?? 0;
    $grandTotal   = $subtotal + $shippingCost - $discount + ($pricesIncludeTax ? 0 : $calculatedTaxTotal);

    /* ─── الحدود ─── */
    $minOrderAmount = (float) ($store['min_order_amount'] ?? 0);
    $maxOrderAmount = !empty($store['max_order_amount']) ? (float) $store['max_order_amount'] : null;
    $isBelowMin     = $minOrderAmount > 0 && $subtotal < $minOrderAmount;
    $isAboveMax     = $maxOrderAmount && $subtotal > $maxOrderAmount;

    /* ─── COD Eligibility ─── */
    $customerCity = null;
    if (!empty($codAllowedCities) && !empty($selectedAddressId)) {
        $selectedAddress = $addresses->firstWhere('id', $selectedAddressId);
        $customerCity = $selectedAddress->city ?? null;
    }
    $codAvailableInCity = empty($codAllowedCities) || !$customerCity || in_array($customerCity, $codAllowedCities);
    $codAmountValid = (!$codMinAmount || $grandTotal >= $codMinAmount)
                   && (!$codMaxAmount || $grandTotal <= $codMaxAmount);
    $codCanBeUsed = $codEnabled && $codAmountValid && $codAvailableInCity;

    /* ─── العنوان المحدد ─── */
    $selectedAddress = null;
    if (!empty($selectedAddressId) && isset($addresses)) {
        $selectedAddress = $addresses->firstWhere('id', $selectedAddressId);
    }

    $addressHasCoordinates = $selectedAddress
        && $selectedAddress->latitude
        && $selectedAddress->longitude
        && (float) $selectedAddress->latitude != 0
        && (float) $selectedAddress->longitude != 0;

    /* ─── Blocking (تم إزالة شرط غياب الإحداثيات) ─── */
    $checkoutBlockedReason = null;
    if (!$selectedAddress) {
        $checkoutBlockedReason = 'يجب اختيار عنوان الشحن';
    } elseif ($isBelowMin) {
        $checkoutBlockedReason = 'الحد الأدنى للطلب لم يتحقق';
    } elseif ($isAboveMax) {
        $checkoutBlockedReason = 'قيمة الطلب تتجاوز الحد الأقصى';
    }

    /* ─── البوابات ─── */
    $activeGateways = $activeGateways ?? \App\Models\PaymentGateway::active()
        ->whereIn('code', ['moyasar', 'hyperpay', 'tap', 'paytabs'])
        ->orderBy('position')
        ->get();

    $moyasarGateway = $activeGateways->firstWhere('code', 'moyasar');
    $paymentMode = $moyasarGateway
        ? app(\App\Services\PaymentService::class)->getPaymentMode($moyasarGateway)
        : 'live';

    $testCards = $paymentMode === 'simulation' ? [
        ['label' => 'دفع ناجح',       'color' => 'emerald', 'icon' => 'check-circle',       'card_number' => '4111111111111111', 'holder' => 'Test Success',      'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'رفض من البنك',   'color' => 'red',     'icon' => 'times-circle',       'card_number' => '4000000000000002', 'holder' => 'Test Declined',     'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'رصيد غير كافٍ',  'color' => 'amber',   'icon' => 'exclamation-triangle','card_number' => '4000000000000010', 'holder' => 'Test Insufficient', 'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'تحقق 3D Secure', 'color' => 'blue',    'icon' => 'shield-halved',      'card_number' => '4000000000003220', 'holder' => 'Test 3DS',          'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'بطاقة منتهية',   'color' => 'slate',   'icon' => 'calendar-xmark',     'card_number' => '4000000000000028', 'holder' => 'Test Expired',      'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'CVC خاطئ',       'color' => 'violet',  'icon' => 'lock',               'card_number' => '4000000000000044', 'holder' => 'Test CVC',          'expiry' => '12/30', 'cvv' => '123'],
    ] : [];

    $cardGatewayCodes = $activeGateways->pluck('code')->toArray();

    /* ─── المحفظة ─── */
    $customerWallet = auth()->user()->wallet;
    $walletBalance  = $customerWallet?->available_balance ?? 0;
@endphp

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8"
         x-data="checkoutForm(
            {{ json_encode($cardGatewayCodes) }},
            {{ $codCanBeUsed ? 'true' : 'false' }},
            {{ $codFee }},
            {{ $grandTotal }}
         )"
         x-init="init()">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex items-center gap-3 sm:gap-4">
            <div class="relative shrink-0">
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                            rounded-xl md:rounded-2xl
                            bg-gradient-to-br from-indigo-500 to-purple-600
                            shadow-lg shadow-indigo-500/30
                            flex items-center justify-center">
                    <i class="fas fa-lock text-white text-base sm:text-lg"></i>
                </div>
            </div>

            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">
                    إتمام الطلب
                </h1>
                <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5">
                    <i class="fas fa-shield-halved text-emerald-500 text-[10px]"></i>
                    دفع آمن ومشفّر
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             ERRORS + WARNINGS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-red-50 to-rose-50
                    border border-red-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-red-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <ul class="flex-1 text-xs sm:text-sm font-medium text-red-900 space-y-1">
                    @foreach($errors->all() as $error)
                        <li class="flex items-start gap-2">
                            <span class="w-1 h-1 rounded-full bg-red-500 mt-1.5 shrink-0"></span>
                            <span>{{ $error }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif

        @if($isBelowMin)
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-orange-50 to-amber-50
                    border border-orange-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-orange-400 to-orange-500
                            shadow-md shadow-orange-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-info text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-orange-900">
                    الحد الأدنى للطلب:
                    <strong class="tabular-nums">{{ number_format($minOrderAmount, 2) }} {{ $currencySymbol }}</strong>
                </p>
            </div>
        </div>
        @endif

        @if($isAboveMax)
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-red-50 to-rose-50
                    border border-red-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-red-900">
                    الحد الأقصى للطلب:
                    <strong class="tabular-nums">{{ number_format($maxOrderAmount, 2) }} {{ $currencySymbol }}</strong>
                </p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             FORM
        ═══════════════════════════════════════════════════════════════ --}}
        <form action="{{ route('orders.store') }}" method="POST" id="checkout-form">
            @csrf

            <input type="hidden" name="shipping_address_id" value="{{ $selectedAddressId ?? '' }}">
            @if(isset($selectedShippingMethods))
                @foreach($selectedShippingMethods as $branchId => $methodId)
                    <input type="hidden" name="shipping_methods[{{ $branchId }}]" value="{{ $methodId }}">
                @endforeach
            @endif

            <div class="space-y-4 sm:space-y-6">

                {{-- ═══════════════════════════════════════════════════════════════
                     1. SHIPPING ADDRESS + MAP PICKER
                ═══════════════════════════════════════════════════════════════ --}}
                @if($selectedAddress)
                <div class="bg-white rounded-2xl md:rounded-3xl shadow-sm border border-slate-200/70 overflow-hidden">

                    {{-- Header --}}
                    <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                                        ring-1 ring-indigo-200/50
                                        flex items-center justify-center shrink-0">
                                <i class="fas fa-map-marked-alt text-indigo-600 text-xs"></i>
                            </div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base truncate">عنوان التسليم</h2>
                        </div>

                        <a href="{{ route('customer.addresses.index') }}"
                           class="inline-flex items-center gap-1.5
                                  min-h-[44px] px-3 -mx-3
                                  text-[11px] sm:text-xs font-bold text-indigo-600 hover:text-indigo-700
                                  transition-colors">
                            <i class="fas fa-edit text-[10px]"></i>
                            <span>تغيير</span>
                        </a>
                    </div>

                    {{-- Warning: Missing Coordinates --}}
                    @if(!$addressHasCoordinates)
                    <div class="m-4 p-3.5 sm:p-4
                                bg-gradient-to-l from-amber-50 to-yellow-50
                                border border-amber-200/60 rounded-xl">
                        <div class="flex items-start gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500
                                        shadow-md shadow-amber-500/30
                                        flex items-center justify-center shrink-0">
                                <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0 text-[11px] sm:text-xs text-amber-900">
                                <p class="font-bold mb-0.5">الموقع غير محدد على العنوان</p>
                                <p class="leading-relaxed">
                                    حدّد موقع التسليم على الخريطة أدناه بدقة قبل إتمام الطلب
                                </p>
                            </div>
                        </div>
                    </div>
                    @endif

             

                    {{-- Address Details --}}
                    <div class="p-4 sm:p-5 bg-gradient-to-l from-slate-50 to-white border-t border-slate-100">
                        <div class="flex items-start gap-3 sm:gap-4">
                            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl
                                        bg-gradient-to-br from-indigo-50 to-indigo-100
                                        ring-1 ring-indigo-200/50
                                        flex items-center justify-center shrink-0">
                                <i class="fas fa-home text-indigo-600 text-base sm:text-lg"></i>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-start gap-2 flex-wrap">
                                    <p class="font-bold text-slate-900 text-sm sm:text-base">
                                        {{ $selectedAddress->full_name }}
                                    </p>
                                    @if($selectedAddress->is_default_shipping)
                                    <span class="inline-flex items-center gap-1
                                                 px-2 py-0.5
                                                 bg-indigo-100 text-indigo-700
                                                 text-[10px] font-bold rounded-full">
                                        <i class="fas fa-star text-[8px]"></i>
                                        افتراضي
                                    </span>
                                    @endif
                                </div>

                                <p class="text-[11px] sm:text-xs text-slate-500 mt-1" dir="ltr">
                                    <i class="fas fa-phone text-[10px]"></i>
                                    {{ $selectedAddress->phone }}
                                </p>

                                <p class="text-xs sm:text-sm text-slate-700 mt-2 leading-relaxed">
                                    <i class="fas fa-map-marker-alt text-indigo-500 text-[11px]"></i>
                                    {{ $selectedAddress->city }}
                                    @if($selectedAddress->district) · {{ $selectedAddress->district }} @endif
                                    @if($selectedAddress->street) · {{ $selectedAddress->street }} @endif
                                </p>

                                @if($selectedAddress->additional_directions)
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-2 italic leading-relaxed">
                                    <i class="fas fa-info-circle text-slate-400"></i>
                                    {{ $selectedAddress->additional_directions }}
                                </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @else
                {{-- No Address --}}
                <div class="relative overflow-hidden rounded-2xl
                            bg-gradient-to-l from-red-50 to-rose-50
                            border-2 border-red-200 p-4 sm:p-5">
            <div class="relative flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-map-marker-alt text-white"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-red-900 text-xs sm:text-sm mb-1">
                        لا يوجد عنوان شحن
                    </p>
                    <p class="text-[11px] sm:text-xs text-red-700 leading-relaxed mb-3">
                        يرجى إضافة عنوان أولاً لإتمام الطلب.
                    </p>
                    <a href="{{ route('customer.addresses.create') }}"
                       class="inline-flex items-center gap-2
                              min-h-[44px] px-4
                              bg-gradient-to-l from-red-600 to-rose-600
                              hover:from-red-700 hover:to-rose-700
                              text-white text-xs sm:text-sm font-bold
                              rounded-xl
                              shadow-md shadow-red-500/30
                              hover:-translate-y-0.5
                              transition-all duration-300">
                        <i class="fas fa-plus text-[11px]"></i>
                        <span>إضافة عنوان جديد</span>
                    </a>
                </div>
            </div>
                </div>
                @endif

                {{-- ═══════════════════════════════════════════════════════════════
                     2. ORDER SUMMARY
                ═══════════════════════════════════════════════════════════════ --}}
                <div class="bg-white rounded-2xl md:rounded-3xl shadow-sm border border-slate-200/70
                            p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-receipt text-white text-xs"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            ملخص الطلب
                        </h2>
                    </div>

                    <div class="space-y-3 text-xs sm:text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">المجموع الفرعي</span>
                            <span class="font-semibold text-slate-900 tabular-nums">
                                {{ number_format($subtotal, 2) }}
                                <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
                            </span>
                        </div>

                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">الشحن</span>
                            <span class="font-semibold tabular-nums">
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
                                {{ number_format($calculatedTaxTotal, 2) }}
                                <span class="text-[10px] text-slate-500 font-normal">{{ $currencySymbol }}</span>
                            </span>
                        </div>
                        @endif

                        @if($discount > 0)
                        <div class="flex justify-between items-center
                                    p-2.5
                                    bg-emerald-50/70
                                    border border-emerald-200/60
                                    rounded-lg">
                            <span class="text-emerald-800 font-medium inline-flex items-center gap-1.5">
                                <i class="fas fa-tag text-[10px]"></i>
                                الخصم
                            </span>
                            <span class="font-bold text-emerald-700 tabular-nums">
                                -{{ number_format($discount, 2) }}
                                <span class="text-[10px] font-normal">{{ $currencySymbol }}</span>
                            </span>
                        </div>
                        @endif

                        @if($codCanBeUsed && $codFee > 0)
                        <div class="flex justify-between items-center
                                    p-2.5
                                    bg-amber-50/70
                                    border border-amber-200/60
                                    rounded-lg"
                             x-show="paymentMethod === 'cash_on_delivery'"
                             x-transition>
                            <span class="text-amber-800 font-medium inline-flex items-center gap-1.5">
                                <i class="fas fa-hand-holding-usd text-[10px]"></i>
                                رسوم الدفع عند الاستلام
                            </span>
                            <span class="font-bold text-amber-700 tabular-nums">
                                +{{ number_format($codFee, 2) }}
                                <span class="text-[10px] font-normal">{{ $currencySymbol }}</span>
                            </span>
                        </div>
                        @endif

                        <div class="pt-4 border-t-2 border-dashed border-slate-200">
                            <div class="flex justify-between items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm sm:text-base text-slate-900">الإجمالي</span>
                                <span class="font-black text-xl sm:text-2xl md:text-3xl
                                             text-indigo-600 tabular-nums tracking-tight">
                                    <span x-show="paymentMethod !== 'cash_on_delivery' || {{ $codFee }} === 0">
                                        {{ number_format($grandTotal, 2) }}
                                    </span>
                                    <span x-show="paymentMethod === 'cash_on_delivery' && {{ $codFee }} > 0"
                                          x-cloak
                                          x-text="formatNumber(displayTotal)"></span>
                                    <span class="text-xs sm:text-sm font-bold text-slate-500">{{ $currencySymbol }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ═══════════════════════════════════════════════════════════════
                     3. PAYMENT METHOD
                ═══════════════════════════════════════════════════════════════ --}}
                <div class="bg-white rounded-2xl md:rounded-3xl shadow-sm border border-slate-200/70
                            p-4 sm:p-5 md:p-6">
                    <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-credit-card text-white text-xs"></i>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                                طريقة الدفع
                            </h2>
                            <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5">
                                اختر طريقة الدفع المناسبة
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                        {{-- COD --}}
                        @if($codCanBeUsed)
                        <label class="cursor-pointer">
                            <input type="radio"
                                   name="payment_method"
                                   value="cash_on_delivery"
                                   x-model="paymentMethod"
                                   @change="onPaymentChange"
                                   class="peer sr-only">

                            <div class="group p-4 border-2 border-slate-200 rounded-xl
                                        transition-all duration-200
                                        peer-checked:border-amber-500 peer-checked:bg-amber-50/70
                                        peer-checked:shadow-md peer-checked:shadow-amber-500/10
                                        hover:border-amber-300 hover:bg-amber-50/30">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-xl
                                                bg-gradient-to-br from-amber-500 to-orange-600
                                                shadow-md shadow-amber-500/30
                                                flex items-center justify-center shrink-0
                                                group-hover:scale-105 transition-transform duration-300">
                                        <i class="fas fa-money-bill-wave text-white"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-slate-900 text-xs sm:text-sm">
                                            الدفع عند الاستلام
                                        </p>
                                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                            @if($codFee > 0)
                                                + {{ number_format($codFee, 2) }} {{ $currencySymbol }} رسوم
                                            @else
                                                بدون رسوم إضافية
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </label>
                        @endif

                        {{-- Card Gateways --}}
                        @foreach($activeGateways as $gateway)
                        @php
                            $mode = app(\App\Services\PaymentService::class)->getPaymentMode($gateway);
                            $modeLabel = match($mode) {
                                'simulation' => '🧪 اختبار',
                                'sandbox'    => '🧪 تجريبي',
                                'live'       => '🚀 حقيقي',
                                default      => '',
                            };
                        @endphp

                        <label class="cursor-pointer">
                            <input type="radio"
                                   name="payment_method"
                                   value="{{ $gateway->code }}"
                                   x-model="paymentMethod"
                                   @change="onPaymentChange"
                                   class="peer sr-only">

                            <div class="group p-4 border-2 border-slate-200 rounded-xl
                                        transition-all duration-200
                                        peer-checked:border-indigo-500 peer-checked:bg-indigo-50/70
                                        peer-checked:shadow-md peer-checked:shadow-indigo-500/10
                                        hover:border-indigo-300 hover:bg-indigo-50/30
                                        relative">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-xl
                                                bg-gradient-to-br from-indigo-500 to-purple-600
                                                shadow-md shadow-indigo-500/30
                                                flex items-center justify-center shrink-0
                                                group-hover:scale-105 transition-transform duration-300">
                                        <i class="fas fa-credit-card text-white"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                            {{ $gateway->display_name ?? $gateway->name }}
                                        </p>
                                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                                            مدى / فيزا / ماستركارد
                                        </p>
                                    </div>

                                    @if($modeLabel)
                                    <span class="shrink-0 text-[9px] font-bold
                                                {{ $mode === 'live' ? 'text-blue-600' : 'text-amber-600' }}">
                                        {{ $modeLabel }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </label>
                        @endforeach

                        {{-- Wallet --}}
                        <label class="cursor-pointer {{ $walletBalance >= $grandTotal ? '' : 'opacity-60' }}">
                            <input type="radio"
                                   name="payment_method"
                                   value="wallet"
                                   x-model="paymentMethod"
                                   @change="onPaymentChange"
                                   class="peer sr-only"
                                   {{ $walletBalance >= $grandTotal ? '' : 'disabled' }}>

                            <div class="group p-4 border-2 border-slate-200 rounded-xl
                                        transition-all duration-200
                                        peer-checked:border-emerald-500 peer-checked:bg-emerald-50/70
                                        peer-checked:shadow-md peer-checked:shadow-emerald-500/10
                                        {{ $walletBalance >= $grandTotal ? 'hover:border-emerald-300 hover:bg-emerald-50/30' : 'cursor-not-allowed' }}">
                                <div class="flex items-center gap-3">
                                    <div class="w-11 h-11 rounded-xl
                                                bg-gradient-to-br from-emerald-500 to-teal-600
                                                shadow-md shadow-emerald-500/30
                                                flex items-center justify-center shrink-0
                                                {{ $walletBalance >= $grandTotal ? 'group-hover:scale-105' : '' }}
                                                transition-transform duration-300">
                                        <i class="fas fa-wallet text-white"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-slate-900 text-xs sm:text-sm">
                                            المحفظة الإلكترونية
                                        </p>
                                        <p class="text-[10px] sm:text-[11px] mt-0.5
                                                  {{ $walletBalance >= $grandTotal ? 'text-emerald-700' : 'text-red-600' }}">
                                            @if($walletBalance >= $grandTotal)
                                                الرصيد: <span class="tabular-nums">{{ number_format($walletBalance, 2) }}</span> {{ $currencySymbol }}
                                            @else
                                                رصيد غير كافٍ (<span class="tabular-nums">{{ number_format($walletBalance, 2) }}</span>)
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>

                    {{-- COD Warnings --}}
                    @if($codEnabled && !$codCanBeUsed)
                        @if(!$codAmountValid)
                        <div class="mt-3 p-3
                                    bg-gradient-to-l from-amber-50 to-yellow-50
                                    border border-amber-200/60 rounded-xl">
                            <div class="flex items-start gap-2.5">
                                <i class="fas fa-info-circle text-amber-500 mt-0.5 shrink-0"></i>
                                <div class="min-w-0 text-[11px] sm:text-xs text-amber-900">
                                    <p class="font-bold mb-0.5">الدفع عند الاستلام غير متاح لهذا الطلب</p>
                                    <p class="leading-relaxed">
                                        القيمة المتاحة:
                                        @if($codMinAmount) من {{ number_format($codMinAmount, 2) }} @endif
                                        @if($codMinAmount && $codMaxAmount) إلى @endif
                                        @if($codMaxAmount) {{ number_format($codMaxAmount, 2) }} @endif
                                        {{ $currencySymbol }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        @elseif(!$codAvailableInCity)
                        <div class="mt-3 p-3
                                    bg-gradient-to-l from-amber-50 to-yellow-50
                                    border border-amber-200/60 rounded-xl
                                    flex items-center gap-2.5">
                            <i class="fas fa-map-marker-alt text-amber-500 shrink-0"></i>
                            <span class="text-[11px] sm:text-xs font-medium text-amber-900">
                                الدفع عند الاستلام غير متاح في مدينة
                                <strong>{{ $customerCity }}</strong>
                            </span>
                        </div>
                        @endif
                    @endif

                    {{-- Test Cards --}}
                    @if(!empty($testCards))
                    <div id="test_cards_section" class="mt-4 hidden">
                        <div class="relative overflow-hidden rounded-2xl
                                    bg-gradient-to-br from-amber-50 via-orange-50 to-amber-50
                                    border-2 border-dashed border-amber-300 p-4">
                            <div class="absolute -top-8 -end-8 w-32 h-32 bg-amber-200/30 rounded-full blur-2xl"></div>
                            <div class="relative">
                                <div class="flex items-center gap-2.5 mb-3">
                                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500
                                                shadow-md shadow-amber-500/30
                                                flex items-center justify-center shrink-0">
                                        <i class="fas fa-flask text-white text-sm"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-amber-900 text-xs sm:text-sm">اختبار سريع للدفع</h3>
                                        <p class="text-[10px] text-amber-700">اضغط لتعبئة بيانات البطاقة تلقائيًا</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                                    @foreach($testCards as $card)
                                    <button type="button"
                                            class="test-card-btn group
                                                   flex flex-col items-start gap-1.5
                                                   p-2.5
                                                   min-h-[52px]
                                                   bg-white rounded-lg
                                                   border-2 border-{{ $card['color'] }}-200
                                                   hover:border-{{ $card['color'] }}-500 hover:shadow-md
                                                   active:scale-95
                                                   transition-all duration-200 text-start"
                                            data-card-number="{{ $card['card_number'] }}"
                                            data-holder="{{ $card['holder'] }}"
                                            data-expiry="{{ $card['expiry'] }}"
                                            data-cvv="{{ $card['cvv'] }}">

                                        <div class="flex items-center gap-1.5 w-full">
                                            <div class="w-6 h-6 rounded-md bg-{{ $card['color'] }}-100
                                                        flex items-center justify-center shrink-0">
                                                <i class="fas fa-{{ $card['icon'] }} text-{{ $card['color'] }}-600 text-[10px]"></i>
                                            </div>
                                            <span class="text-[10px] sm:text-[11px] font-bold text-slate-800 leading-tight truncate">
                                                {{ $card['label'] }}
                                            </span>
                                        </div>

                                        <span class="text-[9px] font-mono text-slate-400 truncate w-full" dir="ltr">
                                            •••• {{ substr($card['card_number'], -4) }}
                                        </span>
                                    </button>
                                    @endforeach
                                </div>

                                <p class="text-[10px] text-amber-700 mt-3 flex items-start gap-1.5">
                                    <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                                    <span>محاكاة فقط — لا تُخصم أي مبالغ حقيقية.</span>
                                </p>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- Card Fields --}}
                    <div id="card_fields" class="mt-4 hidden">
                        <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-200/70">
                            <div class="flex items-center gap-2 mb-4">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                            shadow-sm shadow-indigo-500/30
                                            flex items-center justify-center shrink-0">
                                    <i class="fas fa-lock text-white text-xs"></i>
                                </div>
                                <h3 class="font-bold text-slate-900 text-xs sm:text-sm">بيانات البطاقة</h3>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label for="card_holder_name"
                                           class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                                        اسم حامل البطاقة <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text"
                                           name="card_holder_name"
                                           id="card_holder_name"
                                           placeholder="Ahmed Mohammed"
                                           autocomplete="cc-name"
                                           class="w-full px-3 sm:px-4 py-3
                                                  min-h-[44px]
                                                  text-xs sm:text-sm
                                                  border border-slate-200 rounded-xl
                                                  bg-white
                                                  focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                                  transition-all duration-200"
                                           dir="ltr">
                                </div>

                                <div>
                                    <label for="card_number"
                                           class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                                        رقم البطاقة <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text"
                                           name="card_number"
                                           id="card_number"
                                           placeholder="0000 0000 0000 0000"
                                           maxlength="19"
                                           autocomplete="cc-number"
                                           inputmode="numeric"
                                           class="w-full px-3 sm:px-4 py-3
                                                  min-h-[44px]
                                                  text-xs sm:text-sm font-mono
                                                  border border-slate-200 rounded-xl
                                                  bg-white
                                                  focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                                  transition-all duration-200"
                                           dir="ltr">
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="card_expiry"
                                               class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                                            تاريخ الانتهاء <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text"
                                               name="card_expiry"
                                               id="card_expiry"
                                               placeholder="MM/YY"
                                               maxlength="5"
                                               autocomplete="cc-exp"
                                               inputmode="numeric"
                                               class="w-full px-3 sm:px-4 py-3
                                                      min-h-[44px]
                                                      text-xs sm:text-sm font-mono text-center
                                                      border border-slate-200 rounded-xl
                                                      bg-white
                                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                                      transition-all duration-200"
                                               dir="ltr">
                                    </div>

                                    <div>
                                        <label for="card_cvv"
                                               class="block text-[11px] sm:text-xs font-semibold text-slate-700 mb-1.5">
                                            CVV <span class="text-red-500">*</span>
                                        </label>
                                        <input type="password"
                                               name="card_cvv"
                                               id="card_cvv"
                                               placeholder="123"
                                               maxlength="4"
                                               autocomplete="cc-csc"
                                               inputmode="numeric"
                                               class="w-full px-3 sm:px-4 py-3
                                                      min-h-[44px]
                                                      text-xs sm:text-sm font-mono text-center
                                                      border border-slate-200 rounded-xl
                                                      bg-white
                                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                                      transition-all duration-200"
                                               dir="ltr">
                                    </div>
                                </div>

                                <input type="hidden" name="expiry_month" id="expiry_month">
                                <input type="hidden" name="expiry_year"  id="expiry_year">
                                <input type="hidden" name="cvc"          id="cvc_hidden">

                                <p class="text-[10px] sm:text-xs text-slate-500 flex items-center gap-1.5 pt-1">
                                    <i class="fas fa-shield-halved text-emerald-500"></i>
                                    بياناتك مشفّرة وآمنة بمعايير PCI-DSS
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ═══════════════════════════════════════════════════════════════
                     4. SUBMIT
                ═══════════════════════════════════════════════════════════════ --}}
                @if($checkoutBlockedReason)
                    <button type="button" disabled
                            class="w-full
                                   py-4
                                   min-h-[56px]
                                   bg-slate-200 text-slate-500
                                   font-bold text-sm
                                   rounded-2xl
                                   cursor-not-allowed
                                   flex flex-col items-center justify-center gap-0.5"
                            title="{{ $checkoutBlockedReason }}">
                        <span class="inline-flex items-center gap-2">
                            <i class="fas fa-ban text-xs"></i>
                            لا يمكن إتمام الطلب
                        </span>
                        <span class="text-[10px] font-normal opacity-80">
                            ({{ $checkoutBlockedReason }})
                        </span>
                    </button>
                @else
                    <button type="submit"
                            class="group relative w-full
                                   py-4
                                   min-h-[56px]
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white
                                   font-bold text-sm
                                   rounded-2xl
                                   shadow-lg shadow-indigo-500/30
                                   hover:shadow-xl hover:shadow-indigo-500/40
                                   hover:-translate-y-0.5
                                   flex items-center justify-center gap-2.5
                                   transition-all duration-300
                                   overflow-hidden">
                        <div class="absolute inset-0 bg-white/0 group-hover:bg-white/10 transition-colors duration-300"></div>
                        <i class="fas fa-lock text-xs relative"></i>
                        <span class="relative">متابعة للدفع</span>
                        <span class="text-xs font-normal opacity-90 relative"
                              x-show="paymentMethod === 'cash_on_delivery' && {{ $codFee }} > 0"
                              x-cloak>
                            — <span x-text="formatNumber(displayTotal)"></span> {{ $currencySymbol }}
                        </span>
                        <i class="fas fa-arrow-left text-xs relative
                                  group-hover:-translate-x-1 transition-transform duration-300"></i>
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function checkoutForm(cardGateways, codAvailable, codFee, grandTotal) {
    return {
        paymentMethod: codAvailable ? 'cash_on_delivery' : (cardGateways[0] || 'card'),
        codFee: parseFloat(codFee) || 0,
        grandTotal: parseFloat(grandTotal) || 0,
        cardGateways: cardGateways || [],

        get displayTotal() {
            return this.paymentMethod === 'cash_on_delivery'
                ? (this.grandTotal + this.codFee)
                : this.grandTotal;
        },

        get isCardPayment() {
            return this.cardGateways.includes(this.paymentMethod);
        },

        init() {
            this.$nextTick(() => this.updateForm());
        },

        onPaymentChange() {
            this.$nextTick(() => this.updateForm());
        },

        updateForm() {
            const cardFields       = document.getElementById('card_fields');
            const testCardsSection = document.getElementById('test_cards_section');
            const cardNumber       = document.getElementById('card_number');
            const cardExpiry       = document.getElementById('card_expiry');
            const cardCvv          = document.getElementById('card_cvv');
            const cardHolder       = document.getElementById('card_holder_name');

            if (this.isCardPayment) {
                cardFields?.classList.remove('hidden');
                testCardsSection?.classList.remove('hidden');
                [cardNumber, cardExpiry, cardCvv, cardHolder].forEach(el => {
                    if (el) el.required = true;
                });
            } else {
                cardFields?.classList.add('hidden');
                testCardsSection?.classList.add('hidden');
                [cardNumber, cardExpiry, cardCvv, cardHolder].forEach(el => {
                    if (el) el.required = false;
                });
            }
        },

        formatNumber(num) {
            return new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(num || 0);
        },
    };
}

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('checkout-form');

    // Test Card Auto-Fill
    document.querySelectorAll('.test-card-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cardNum = this.dataset.cardNumber;
            const holder  = this.dataset.holder;
            const expiry  = this.dataset.expiry;
            const cvv     = this.dataset.cvv;

            const cardHolder = document.getElementById('card_holder_name');
            const cardNumber = document.getElementById('card_number');
            const cardExpiry = document.getElementById('card_expiry');
            const cardCvv    = document.getElementById('card_cvv');

            if (cardHolder) cardHolder.value = holder;
            if (cardNumber) cardNumber.value = cardNum.replace(/(\d{4})(?=\d)/g, '$1 ');
            if (cardExpiry) cardExpiry.value = expiry;
            if (cardCvv)    cardCvv.value    = cvv;

            [cardHolder, cardNumber, cardExpiry, cardCvv].forEach(function (el) {
                if (!el) return;
                el.classList.add('ring-2', 'ring-emerald-400', 'bg-emerald-50');
                setTimeout(function () {
                    el.classList.remove('ring-2', 'ring-emerald-400', 'bg-emerald-50');
                }, 1000);
            });

            showToast('✅ تم تعبئة بيانات البطاقة', 'success');
        });
    });

    // Card Number Formatting
    const cardNumber = document.getElementById('card_number');
    cardNumber?.addEventListener('input', function () {
        let value = this.value.replace(/\D/g, '').substring(0, 16);
        value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
        this.value = value;
    });

    // Expiry Formatting
    const cardExpiry = document.getElementById('card_expiry');
    cardExpiry?.addEventListener('input', function () {
        let value = this.value.replace(/\D/g, '').substring(0, 4);
        if (value.length > 2) {
            value = value.substring(0, 2) + '/' + value.substring(2, 4);
        }
        this.value = value;

        const parts = value.split('/');
        if (parts.length === 2) {
            document.getElementById('expiry_month').value = parts[0];
            document.getElementById('expiry_year').value  = '20' + parts[1];
        }
    });

    // CVV Formatting
    const cardCvv = document.getElementById('card_cvv');
    cardCvv?.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').substring(0, 4);
        document.getElementById('cvc_hidden').value = this.value;
    });

    // Submit Validation
    form?.addEventListener('submit', function (e) {
        const selectedMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
        const cardGateways = @json($cardGatewayCodes);
        const isCard = cardGateways.includes(selectedMethod);

        if (isCard) {
            const cardNumber = document.getElementById('card_number')?.value.trim();
            const cardExpiry = document.getElementById('card_expiry')?.value.trim();
            const cardCvv    = document.getElementById('card_cvv')?.value.trim();
            const cardHolder = document.getElementById('card_holder_name')?.value.trim();

            if (!cardNumber || !cardExpiry || !cardCvv || !cardHolder) {
                e.preventDefault();
                showToast('يرجى إكمال بيانات البطاقة', 'error');
                return false;
            }

            const expParts = cardExpiry.split('/');
            if (expParts.length === 2) {
                document.getElementById('expiry_month').value = expParts[0];
                document.getElementById('expiry_year').value  = '20' + expParts[1];
            }
            document.getElementById('cvc_hidden').value = cardCvv;
        }
    });

    // Toast
    function showToast(message, type = 'info') {
        const colors = {
            success: 'from-emerald-600 to-teal-600',
            error:   'from-red-600 to-rose-600',
            info:    'from-indigo-600 to-purple-600',
        };

        const toast = document.createElement('div');
        toast.className = `fixed bottom-6 start-1/2 -translate-x-1/2 z-50
                           px-5 py-3 rounded-xl shadow-lg
                           text-white text-sm font-bold
                           bg-gradient-to-l ${colors[type] || colors.info}
                           transition-all duration-300`;
        toast.textContent = message;
        toast.style.opacity = '0';
        toast.style.transform = 'translate(-50%, 20px)';

        document.body.appendChild(toast);

        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translate(-50%, 0)';
        });

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translate(-50%, 20px)';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }
});
</script>
@endpush