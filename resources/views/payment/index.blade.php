@extends('layouts.app')

@section('title', 'إتمام الدفع')

@section('content')
@php
    // ═══════════════════════════════════════════════════════════
    // ✅ الإعدادات المشتركة
    // ═══════════════════════════════════════════════════════════
    $general = $generalSettings ?? [];
    $currencyCode = $general['default_currency'] ?? 'SAR';
    $currencySymbol = match($currencyCode) {
        'SAR' => 'ر.س',
        'USD' => '$',
        'AED' => 'د.إ',
        'EGP' => 'ج.م',
        default => 'ر.س',
    };

    // ─── بطاقات الاختبار (فقط في simulation) ───
    $testCards = ($paymentMode ?? 'live') === 'simulation' ? [
        ['label' => 'دفع ناجح',       'color' => 'green',  'icon' => 'check-circle',        'card_number' => '4111111111111111', 'holder' => 'Test Success',      'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'رفض من البنك',   'color' => 'red',    'icon' => 'times-circle',        'card_number' => '4000000000000002', 'holder' => 'Test Declined',     'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'رصيد غير كافٍ',  'color' => 'orange', 'icon' => 'exclamation-triangle','card_number' => '4000000000000010', 'holder' => 'Test Insufficient', 'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'تحقق 3D Secure', 'color' => 'blue',   'icon' => 'shield-alt',          'card_number' => '4000000000003220', 'holder' => 'Test 3DS',          'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'بطاقة منتهية',   'color' => 'gray',   'icon' => 'calendar-times',      'card_number' => '4000000000000028', 'holder' => 'Test Expired',      'expiry' => '12/30', 'cvv' => '123'],
        ['label' => 'CVC خاطئ',       'color' => 'purple', 'icon' => 'lock',                'card_number' => '4000000000000044', 'holder' => 'Test CVC',          'expiry' => '12/30', 'cvv' => '123'],
    ] : [];

    // ─── خيارات الدفع ───
    $paymentOptions = $availablePaymentMethods ?? [];

    // ─── أول بطاقة (لتفعيلها افتراضياً) ───
    $firstCardGateway = null;
    foreach ($paymentOptions as $opt) {
        if (isset($opt['gateway_id']) && $opt['gateway_id']) {
            $firstCardGateway = $opt['code'];
            break;
        }
    }
@endphp

<div class="bg-gray-50 min-h-screen py-8"
     x-data="paymentPage(
         '{{ $firstCardGateway ?? ($paymentOptions[0]['code'] ?? 'card') }}',
         {{ json_encode(array_column($paymentOptions, 'code')) }},
         {{ json_encode($cardGatewayCodes ?? []) }}
     )"
     x-init="init()"
     x-cloak>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Header --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="text-center mb-8">
            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600
                        flex items-center justify-center shadow-lg shadow-indigo-500/30">
                <i class="fas fa-lock text-white text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">إتمام الدفع</h1>
            <p class="text-gray-500 text-sm mt-1">
                الطلب #<span class="font-mono font-semibold text-indigo-600">{{ $order->order_number }}</span>
            </p>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Order Summary Card --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-receipt text-indigo-600"></i>
                    ملخص الدفع
                </h2>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-100 text-amber-700
                             rounded-full text-xs font-medium">
                    <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                    بانتظار الدفع
                </span>
            </div>

            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">عدد المنتجات</span>
                    <span class="font-medium text-gray-900">{{ $order->items()->count() ?? 0 }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">العملة</span>
                    <span class="font-medium text-gray-900">{{ $currencyCode }}</span>
                </div>
            </div>

            <hr class="border-gray-100 my-4">

            <div class="flex justify-between items-center">
                <span class="font-bold text-gray-900">الإجمالي المستحق</span>
                <span class="font-bold text-2xl text-indigo-600">
                    {{ number_format($order->grand_total, 2) }}
                    <span class="text-sm font-normal text-gray-500">{{ $currencySymbol }}</span>
                </span>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Errors --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        @if($errors->any())
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                <p class="font-semibold text-red-800 mb-2 flex items-center gap-2">
                    <i class="fas fa-exclamation-circle"></i>
                    يرجى تصحيح الأخطاء:
                </p>
                <ul class="text-sm text-red-700 space-y-1 list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm flex items-center gap-2">
                <i class="fas fa-exclamation-circle"></i>
                {{ session('error') }}
            </div>
        @endif

        @if(session('info'))
            <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl text-blue-700 text-sm flex items-center gap-2">
                <i class="fas fa-info-circle"></i>
                {{ session('info') }}
            </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Payment Form --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <form action="{{ route('payment.process', $order) }}"
              method="POST"
              id="payment-form">
            @csrf

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 1) Payment Method Selection --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 mb-6">
                <h2 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-credit-card text-indigo-600"></i>
                    اختر طريقة الدفع
                </h2>

                @if(empty($paymentOptions))
                    <div class="text-center py-8 bg-red-50 rounded-xl border border-red-200">
                        <i class="fas fa-exclamation-triangle text-red-500 text-3xl mb-3"></i>
                        <p class="text-red-700 font-medium">لا توجد طرق دفع متاحة حالياً</p>
                        <p class="text-sm text-red-600 mt-1">يرجى التواصل مع الدعم</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-3">
                        @foreach($paymentOptions as $option)
                            @php
                                $isDisabled = ($option['code'] === 'wallet' && ($option['disabled'] ?? false));
                            @endphp

                            <label class="cursor-pointer {{ $isDisabled ? 'opacity-60' : '' }}">
                                <input type="radio"
                                       name="payment_method"
                                       value="{{ $option['code'] }}"
                                       x-model="selectedMethod"
                                       @change="onMethodChange"
                                       class="peer sr-only"
                                       {{ $isDisabled ? 'disabled' : '' }}
                                       {{ $loop->first ? 'checked' : '' }}>

                                <div class="p-4 border-2 border-gray-200 rounded-xl transition
                                            {{ !$isDisabled ? 'hover:border-indigo-300' : '' }}
                                            peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:shadow-md">
                                    <div class="flex items-center gap-3">
                                        {{-- Icon --}}
                                        <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0 shadow-sm
                                                    bg-gradient-to-br {{ 
                                                        $option['color'] === 'amber' ? 'from-amber-500 to-orange-600' :
                                                        ($option['color'] === 'emerald' ? 'from-emerald-500 to-teal-600' :
                                                        'from-indigo-500 to-purple-600') 
                                                    }}">
                                            <i class="fas {{ $option['icon'] ?? 'fa-credit-card' }} text-white"></i>
                                        </div>

                                        {{-- Info --}}
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <p class="font-bold text-gray-900 text-sm">
                                                    {{ $option['display_name'] ?? $option['code'] }}
                                                </p>
                                                @if(!empty($option['badge']))
                                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-600
                                                                 rounded-full text-[10px] font-medium">
                                                        {{ $option['badge'] }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if(!empty($option['description']))
                                                <p class="text-xs text-gray-500 mt-0.5">
                                                    {{ $option['description'] }}
                                                </p>
                                            @endif
                                        </div>

                                        {{-- Radio indicator --}}
                                        <div class="w-5 h-5 rounded-full border-2 border-gray-300 flex-shrink-0
                                                    peer-checked:border-indigo-500 peer-checked:bg-indigo-500
                                                    flex items-center justify-center">
                                            <span class="w-2 h-2 rounded-full bg-white opacity-0 peer-checked:opacity-100"></span>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 2) Test Cards Section (Simulation Only) --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            @if(!empty($testCards))
                <div id="test_cards_section" class="hidden mb-6">
                    <div class="bg-gradient-to-br from-amber-50 to-orange-50 border-2 border-dashed border-amber-300 rounded-2xl p-5">
                        {{-- Header --}}
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center shadow-sm">
                                <i class="fas fa-flask text-white"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-amber-900 text-sm">اختبار سريع للدفع</h3>
                                <p class="text-[11px] text-amber-700">اضغط على أي بطاقة لتعبئة البيانات تلقائياً</p>
                            </div>
                        </div>

                        {{-- Grid of Test Cards --}}
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach($testCards as $card)
                                <button type="button"
                                        class="test-card-btn group flex flex-col items-start gap-1.5 p-3
                                               bg-white rounded-xl border-2 border-{{ $card['color'] }}-200
                                               hover:border-{{ $card['color'] }}-500 hover:shadow-md
                                               active:scale-95 transition-all text-right"
                                        data-card-number="{{ $card['card_number'] }}"
                                        data-holder="{{ $card['holder'] }}"
                                        data-expiry="{{ $card['expiry'] }}"
                                        data-cvv="{{ $card['cvv'] }}">

                                    <div class="flex items-center gap-2 w-full">
                                        <div class="w-7 h-7 rounded-lg bg-{{ $card['color'] }}-100
                                                    flex items-center justify-center flex-shrink-0">
                                            <i class="fas fa-{{ $card['icon'] }} text-{{ $card['color'] }}-600 text-xs"></i>
                                        </div>
                                        <span class="text-[11px] font-bold text-gray-800 leading-tight">
                                            {{ $card['label'] }}
                                        </span>
                                    </div>

                                    <span class="text-[9px] font-mono text-gray-400 dir-ltr">
                                        {{ implode(' ', str_split($card['card_number'], 4)) }}
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <p class="text-[10px] text-amber-700 mt-4 flex items-start gap-1.5 leading-relaxed">
                            <i class="fas fa-info-circle mt-0.5 flex-shrink-0"></i>
                            <span>محاكاة فقط — لا تُخصم أي مبالغ حقيقية. تختفي هذه الأزرار عند استخدام مفتاح حقيقي.</span>
                        </p>
                    </div>
                </div>
            @endif

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 3) Card Fields (Dynamic) --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div id="card_fields" class="hidden">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 mb-6">
                    <h2 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <i class="fas fa-lock text-indigo-600"></i>
                        بيانات البطاقة
                    </h2>

                    <div class="space-y-4">
                        {{-- Card Holder --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                اسم حامل البطاقة <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   name="card_holder_name"
                                   id="card_holder_name"
                                   placeholder="مثال: Ahmed Mohammed"
                                   class="w-full px-4 py-3 border border-gray-200 rounded-xl
                                          focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition
                                          @error('card_holder_name') border-red-500 @enderror"
                                   autocomplete="cc-name"
                                   value="{{ old('card_holder_name') }}">
                            @error('card_holder_name')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Card Number --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                رقم البطاقة <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="text"
                                       name="card_number"
                                       id="card_number"
                                       placeholder="0000 0000 0000 0000"
                                       class="w-full px-4 py-3 pl-24 border border-gray-200 rounded-xl
                                              font-mono text-lg tracking-wider
                                              focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition
                                              @error('card_number') border-red-500 @enderror"
                                       maxlength="19"
                                       inputmode="numeric"
                                       autocomplete="cc-number"
                                       value="{{ old('card_number') }}">
                                <div class="absolute left-3 top-1/2 -translate-y-1/2">
                                    <i id="card_brand_icon" class="fas fa-credit-card text-gray-400 text-xl"></i>
                                </div>
                            </div>
                            @error('card_number')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Expiry & CVV --}}
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                    تاريخ الانتهاء <span class="text-red-500">*</span>
                                </label>
                                <input type="text"
                                       id="card_expiry_display"
                                       placeholder="MM/YY"
                                       class="w-full px-4 py-3 border border-gray-200 rounded-xl
                                              text-center font-mono text-lg
                                              focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                       maxlength="5"
                                       inputmode="numeric"
                                       autocomplete="cc-exp">
                                <input type="hidden" name="expiry_month" id="expiry_month" value="{{ old('expiry_month') }}">
                                <input type="hidden" name="expiry_year" id="expiry_year" value="{{ old('expiry_year') }}">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                    CVV <span class="text-red-500">*</span>
                                </label>
                                <input type="password"
                                       id="card_cvv_display"
                                       placeholder="•••"
                                       class="w-full px-4 py-3 border border-gray-200 rounded-xl
                                              text-center font-mono text-lg
                                              focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                       maxlength="4"
                                       inputmode="numeric"
                                       autocomplete="cc-csc">
                                <input type="hidden" name="cvc" id="cvc" value="{{ old('cvc') }}">
                            </div>
                        </div>

                        {{-- Security Note --}}
                        <div class="flex items-start gap-2 p-3 bg-green-50 rounded-xl border border-green-100">
                            <i class="fas fa-shield-alt text-green-600 mt-0.5 flex-shrink-0"></i>
                            <p class="text-xs text-green-800 leading-relaxed">
                                بياناتك محمية بأعلى معايير الأمان (PCI-DSS). لا يتم حفظ معلومات بطاقتك على خوادمنا.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 4) Submit Button --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <button type="submit"
                    id="submit-btn"
                    class="w-full py-4 bg-gradient-to-r from-indigo-600 to-purple-600
                           text-white font-bold rounded-2xl
                           hover:from-indigo-700 hover:to-purple-700
                           transition-all duration-300 shadow-lg shadow-indigo-500/30
                           flex items-center justify-center gap-3
                           disabled:opacity-60 disabled:cursor-not-allowed">
                <i class="fas fa-lock"></i>
                <span>ادفع الآن</span>
                <span class="text-lg">•</span>
                <span>{{ number_format($order->grand_total, 2) }} {{ $currencySymbol }}</span>
            </button>

            {{-- Back Link --}}
            <div class="text-center mt-4">
                <a href="{{ route('orders.show', $order) }}"
                   class="text-sm text-gray-500 hover:text-gray-700 transition inline-flex items-center gap-1">
                    <i class="fas fa-arrow-right text-xs"></i>
                    العودة لتفاصيل الطلب
                </a>
            </div>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Alpine Component --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<script>
function paymentPage(defaultMethod, allMethods, cardGatewayCodes) {
    return {
        selectedMethod: defaultMethod,
        allMethods: allMethods || [],
        cardGatewayCodes: cardGatewayCodes || [],

        get isCardSelected() {
            return this.cardGatewayCodes.includes(this.selectedMethod);
        },

        init() {
            this.$nextTick(() => {
                this.updateUI();
            });
        },

        onMethodChange() {
            this.$nextTick(() => {
                this.updateUI();
            });
        },

        updateUI() {
            const cardFields = document.getElementById('card_fields');
            const testCardsSection = document.getElementById('test_cards_section');
            const cardNumber = document.getElementById('card_number');
            const cardExpiry = document.getElementById('card_expiry_display');
            const cardCvv = document.getElementById('card_cvv_display');
            const cardHolder = document.getElementById('card_holder_name');

            if (this.isCardSelected) {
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
    };
}
</script>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- Global Handlers --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('payment-form');
    const submitBtn = document.getElementById('submit-btn');

    // ═══════════════════════════════════════════════════════════
    // ✅ 1) Test Card Auto-Fill
    // ═══════════════════════════════════════════════════════════
    document.querySelectorAll('.test-card-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cardNum = this.dataset.cardNumber;
            const holder = this.dataset.holder;
            const expiry = this.dataset.expiry;
            const cvv = this.dataset.cvv;

            const cardHolder = document.getElementById('card_holder_name');
            const cardNumber = document.getElementById('card_number');
            const cardExpiry = document.getElementById('card_expiry_display');
            const cardCvv = document.getElementById('card_cvv_display');

            if (cardHolder) cardHolder.value = holder;
            if (cardNumber) cardNumber.value = cardNum.replace(/(\d{4})(?=\d)/g, '$1 ');
            if (cardExpiry) cardExpiry.value = expiry;
            if (cardCvv) cardCvv.value = cvv;

            // ═══ Update hidden fields ═══
            const expParts = expiry.split('/');
            if (expParts.length === 2) {
                document.getElementById('expiry_month').value = expParts[0];
                document.getElementById('expiry_year').value = '20' + expParts[1];
            }
            document.getElementById('cvc').value = cvv;

            // ═══ Update brand icon ═══
            updateCardBrand(cardNum);

            // ═══ Visual feedback ═══
            [cardHolder, cardNumber, cardExpiry, cardCvv].forEach(function (el) {
                if (!el) return;
                el.classList.add('ring-2', 'ring-green-400', 'bg-green-50');
                setTimeout(function () {
                    el.classList.remove('ring-2', 'ring-green-400', 'bg-green-50');
                }, 1200);
            });

            showToast('✅ تم تعبئة بيانات البطاقة: ' + holder, 'success');
        });
    });

    // ═══════════════════════════════════════════════════════════
    // ✅ 2) Card Number Formatting + Brand Detection
    // ═══════════════════════════════════════════════════════════
    const cardNumber = document.getElementById('card_number');
    cardNumber?.addEventListener('input', function () {
        let value = this.value.replace(/\D/g, '');
        value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
        this.value = value;
        updateCardBrand(value);
    });

    function updateCardBrand(number) {
        const cleanNumber = number.replace(/\D/g, '');
        const icon = document.getElementById('card_brand_icon');
        if (!icon) return;

        let brand = 'fa-credit-card';
        let color = 'text-gray-400';

        if (/^4/.test(cleanNumber)) {
            brand = 'fa-cc-visa';
            color = 'text-blue-600';
        } else if (/^5[1-5]/.test(cleanNumber) || /^2[2-7]/.test(cleanNumber)) {
            brand = 'fa-cc-mastercard';
            color = 'text-red-600';
        } else if (/^3[47]/.test(cleanNumber)) {
            brand = 'fa-cc-amex';
            color = 'text-blue-500';
        }

        icon.className = `fab ${brand} ${color} text-2xl`;
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ 3) Expiry Formatting → Hidden Fields
    // ═══════════════════════════════════════════════════════════
    const cardExpiry = document.getElementById('card_expiry_display');
    cardExpiry?.addEventListener('input', function () {
        let value = this.value.replace(/\D/g, '');
        if (value.length > 2) {
            value = value.substring(0, 2) + '/' + value.substring(2, 4);
        }
        this.value = value;

        // Update hidden fields
        const parts = value.split('/');
        if (parts.length === 2 && parts[0].length === 2 && parts[1].length === 2) {
            document.getElementById('expiry_month').value = parts[0];
            document.getElementById('expiry_year').value = '20' + parts[1];
        }
    });

    // ═══════════════════════════════════════════════════════════
    // ✅ 4) CVV Formatting → Hidden Field
    // ═══════════════════════════════════════════════════════════
    const cardCvv = document.getElementById('card_cvv_display');
    cardCvv?.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '');
        document.getElementById('cvc').value = this.value;
    });

    // ═══════════════════════════════════════════════════════════
    // ✅ 5) Submit Validation + Loading State
    // ═══════════════════════════════════════════════════════════
    form?.addEventListener('submit', function (e) {
        const selected = document.querySelector('input[name="payment_method"]:checked')?.value;
        const cardGateways = @json($cardGatewayCodes ?? []);

        if (cardGateways.includes(selected)) {
            const cardHolder = document.getElementById('card_holder_name')?.value.trim();
            const cardNumber = document.getElementById('card_number')?.value.trim();
            const cardExpiry = document.getElementById('card_expiry_display')?.value.trim();
            const cardCvv = document.getElementById('card_cvv_display')?.value.trim();

            const errors = [];
            if (!cardHolder) errors.push('اسم حامل البطاقة');
            if (!cardNumber) errors.push('رقم البطاقة');
            if (!cardExpiry) errors.push('تاريخ الانتهاء');
            if (!cardCvv) errors.push('CVV');

            if (errors.length > 0) {
                e.preventDefault();
                showToast('يرجى إكمال: ' + errors.join(' - '), 'error');
                return false;
            }

            // ═══ Ensure hidden fields are filled ═══
            const expParts = cardExpiry.split('/');
            if (expParts.length === 2) {
                document.getElementById('expiry_month').value = expParts[0];
                document.getElementById('expiry_year').value = '20' + expParts[1];
            }
            document.getElementById('cvc').value = cardCvv;

            // ═══ Disable button (prevent double submit) ═══
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>جارٍ المعالجة...</span>
                `;
            }
        }
    });

    // ═══════════════════════════════════════════════════════════
    // ✅ 6) Toast Helper
    // ═══════════════════════════════════════════════════════════
    function showToast(message, type = 'info') {
        const colors = {
            success: 'bg-green-600',
            error: 'bg-red-600',
            info: 'bg-indigo-600',
        };

        const toast = document.createElement('div');
        toast.className = `fixed bottom-6 left-1/2 -translate-x-1/2 z-50
                           px-5 py-3 rounded-xl shadow-lg text-white text-sm font-medium
                           ${colors[type] || colors.info}
                           transition-all duration-300 max-w-md text-center`;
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
        }, 3000);
    }
});
</script>

<style>
    [x-cloak] { display: none !important; }
    .dir-ltr { direction: ltr; }
</style>
@endsection