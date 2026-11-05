{{-- resources/views/checkout/success.blade.php --}}
@extends('layouts.app')
@section('title', 'تم الدفع بنجاح')

@php
    $general = $appSettings['general'] ?? [];

    $currencyCode = $general['default_currency'] ?? ($defaultCurrency ?? 'SAR');
    $currencySymbol = match($currencyCode) {
        'SAR' => 'ر.س',
        'USD' => '$',
        'AED' => 'د.إ',
        'EGP' => 'ج.م',
        default => 'ر.س',
    };

    $paymentMethodLabels = [
        'cash_on_delivery' => 'الدفع عند الاستلام',
        'wallet'           => 'المحفظة الإلكترونية',
        'card'             => 'بطاقة ائتمانية',
        'moyasar'          => 'بطاقة (Moyasar)',
        'hyperpay'         => 'بطاقة (HyperPay)',
        'tap'              => 'بطاقة (Tap)',
        'paytabs'          => 'بطاقة (PayTabs)',
    ];

    $paymentLabel = $paymentMethodLabels[$transaction->payment_method ?? '']
                 ?? 'طريقة دفع';
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-3xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-6 sm:py-8 md:py-10 lg:py-12
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HERO — Success Animation
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900
                    shadow-xl shadow-emerald-950/10
                    p-6 sm:p-8 md:p-10 lg:p-12"
             x-data="{ show: false }"
             x-init="setTimeout(() => show = true, 100)">

            {{-- Decorative orbs --}}
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-teal-500/15 rounded-full blur-3xl"></div>
            <div class="absolute top-1/2 start-1/2 w-96 h-96 bg-cyan-500/5 rounded-full blur-3xl"></div>

            {{-- Dotted pattern --}}
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative text-center">
                {{-- Success Icon --}}
                <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 mx-auto mb-5 sm:mb-6">
                    {{-- Pulse Rings --}}
                    <div class="absolute inset-0 rounded-full bg-emerald-400/30 animate-ping"
                         style="animation-duration: 2s"></div>
                    <div class="absolute inset-0 rounded-full bg-emerald-400/20 animate-ping"
                         style="animation-duration: 2s; animation-delay: 0.5s"></div>

                    {{-- Glow --}}
                    <div class="absolute inset-0 rounded-full bg-emerald-400 blur-2xl opacity-60"></div>

                    {{-- Main Circle --}}
                    <div class="relative w-full h-full rounded-full
                                bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-2xl shadow-emerald-500/50
                                ring-4 ring-white/20
                                flex items-center justify-center
                                transition-all duration-700"
                         :class="show ? 'scale-100 opacity-100' : 'scale-0 opacity-0'">
                        <i class="fas fa-check text-white text-3xl sm:text-4xl md:text-5xl"></i>
                    </div>
                </div>

                {{-- Title --}}
                <h1 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl
                           font-bold text-white tracking-tight mb-2 sm:mb-3">
                    🎉 تم الدفع بنجاح
                </h1>

                <p class="text-slate-300 text-xs sm:text-sm md:text-base max-w-md mx-auto leading-relaxed">
                    شكراً لك! تم استلام طلبك وسيتم معالجته قريباً
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. ORDER INFO
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl shadow-sm border border-slate-200/70 overflow-hidden">

            {{-- Header --}}
            <div class="relative overflow-hidden
                        bg-gradient-to-l from-emerald-50 via-teal-50 to-emerald-50
                        border-b border-emerald-100
                        p-4 sm:p-5">
                <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-center justify-between gap-3">

                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="w-11 h-11 sm:w-12 sm:h-12
                                    rounded-xl
                                    bg-gradient-to-br from-emerald-500 to-teal-600
                                    shadow-md shadow-emerald-500/30
                                    flex items-center justify-center shrink-0
                                    ring-1 ring-white/50">
                            <i class="fas fa-receipt text-white text-sm sm:text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] sm:text-xs font-semibold text-emerald-800 uppercase tracking-wider">
                                رقم الطلب
                            </p>
                            <p class="font-bold text-slate-900 text-sm sm:text-base md:text-lg
                                      font-mono tabular-nums tracking-tight truncate">
                                {{ $order->order_number }}
                            </p>
                        </div>
                    </div>

                    <span class="shrink-0 inline-flex items-center gap-1.5
                                 px-2.5 sm:px-3 py-1
                                 bg-gradient-to-br from-emerald-500 to-teal-600
                                 text-white text-[10px] sm:text-xs font-bold
                                 rounded-full
                                 shadow-md shadow-emerald-500/30">
                        <i class="fas fa-check text-[9px]"></i>
                        <span>مدفوع</span>
                    </span>
                </div>
            </div>

            {{-- Body --}}
            <div class="p-4 sm:p-5 md:p-6 space-y-3 sm:space-y-4">

                {{-- Payment Summary (2 cols) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {{-- Payment Method --}}
                    <div class="group bg-slate-50/80 hover:bg-slate-50 rounded-xl
                                border border-slate-200/70
                                p-3 sm:p-4
                                transition-colors duration-200">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                        shadow-sm shadow-indigo-500/30
                                        flex items-center justify-center shrink-0">
                                <i class="fas fa-credit-card text-white text-[10px]"></i>
                            </div>
                            <p class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                طريقة الدفع
                            </p>
                        </div>
                        <p class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                            {{ $paymentLabel }}
                        </p>
                    </div>

                    {{-- Amount --}}
                    <div class="group bg-gradient-to-br from-indigo-50/70 to-white
                                rounded-xl
                                border border-indigo-200/60
                                p-3 sm:p-4
                                transition-colors duration-200">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                        shadow-sm shadow-indigo-500/30
                                        flex items-center justify-center shrink-0">
                                <i class="fas fa-coins text-white text-[10px]"></i>
                            </div>
                            <p class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                المبلغ المدفوع
                            </p>
                        </div>
                        <p class="font-bold text-indigo-700 tabular-nums tracking-tight
                                  text-base sm:text-lg md:text-xl">
                            {{ number_format($order->grand_total, 2) }}
                            <span class="text-[10px] sm:text-xs text-slate-500 font-normal">{{ $currencySymbol }}</span>
                        </p>
                    </div>
                </div>

                {{-- Transaction ID --}}
                @if($transaction && $transaction->gateway_transaction_id)
                <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-3 sm:p-4">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-slate-100 to-slate-200
                                    ring-1 ring-slate-300/50
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-hashtag text-slate-600 text-[10px]"></i>
                        </div>
                        <p class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            رقم المعاملة
                        </p>
                    </div>
                    <p class="font-mono text-xs sm:text-sm text-slate-900 truncate" dir="ltr">
                        {{ $transaction->gateway_transaction_id }}
                    </p>
                </div>
                @endif

                {{-- Card Info --}}
                @if($transaction && $transaction->card_last_four)
                <div class="bg-slate-50/80 rounded-xl border border-slate-200/70 p-3 sm:p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                            shadow-sm shadow-violet-500/30
                                            flex items-center justify-center shrink-0">
                                    <i class="fas fa-credit-card text-white text-[10px]"></i>
                                </div>
                                <p class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                    البطاقة المستخدمة
                                </p>
                            </div>
                            <p class="font-mono text-xs sm:text-sm text-slate-900 tabular-nums" dir="ltr">
                                •••• •••• •••• {{ $transaction->card_last_four }}
                            </p>
                        </div>
                        @if($transaction->card_brand)
                        <span class="shrink-0 px-2.5 sm:px-3 py-1
                                     bg-white border border-slate-200
                                     rounded-full text-[10px] sm:text-xs font-bold text-slate-700 uppercase">
                            {{ $transaction->card_brand }}
                        </span>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Date --}}
                <div class="flex items-center gap-2 text-[11px] sm:text-xs text-slate-500
                            pt-3 border-t border-slate-100">
                    <i class="far fa-clock text-slate-400"></i>
                    <span class="tabular-nums">
                        {{ now()->locale('ar')->translatedFormat('l، j F Y - H:i') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             3. NEXT STEPS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50
                    border border-indigo-100
                    p-4 sm:p-5 md:p-6">
            <div class="absolute -top-12 -end-12 w-48 h-48 bg-indigo-200/30 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-12 -start-12 w-48 h-48 bg-purple-200/30 rounded-full blur-3xl"></div>

            <div class="relative">
                <div class="flex items-center gap-2.5 mb-4 sm:mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-route text-white text-xs"></i>
                    </div>
                    <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 tracking-tight">
                        الخطوات التالية
                    </h2>
                </div>

                <div class="space-y-3 sm:space-y-3.5">

                    {{-- Step 1: Done --}}
                    <div class="flex items-start gap-3">
                        <div class="relative shrink-0">
                            <div class="absolute inset-0 rounded-xl bg-emerald-400 blur-md opacity-40"></div>
                            <div class="relative w-9 h-9 sm:w-10 sm:h-10
                                        rounded-xl
                                        bg-gradient-to-br from-emerald-500 to-teal-600
                                        shadow-md shadow-emerald-500/30
                                        ring-1 ring-white/50
                                        flex items-center justify-center">
                                <i class="fas fa-check text-white text-xs sm:text-sm"></i>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1 pt-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm tracking-tight">
                                تم تأكيد الدفع
                            </p>
                            <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5 leading-relaxed">
                                تم استلام المبلغ بنجاح
                            </p>
                        </div>
                    </div>

                    {{-- Step 2 --}}
                    <div class="flex items-start gap-3">
                        <div class="relative shrink-0">
                            <div class="w-9 h-9 sm:w-10 sm:h-10
                                        rounded-xl
                                        bg-white border-2 border-indigo-200
                                        shadow-sm
                                        flex items-center justify-center">
                                <i class="fas fa-box text-indigo-600 text-xs sm:text-sm"></i>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1 pt-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm tracking-tight">
                                سيتم تجهيز طلبك
                            </p>
                            <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5 leading-relaxed">
                                سيتواصل معك الفرع لتأكيد التفاصيل
                            </p>
                        </div>
                    </div>

                    {{-- Step 3 --}}
                    <div class="flex items-start gap-3">
                        <div class="relative shrink-0">
                            <div class="w-9 h-9 sm:w-10 sm:h-10
                                        rounded-xl
                                        bg-white border-2 border-indigo-200
                                        shadow-sm
                                        flex items-center justify-center">
                                <i class="fas fa-truck-fast text-indigo-600 text-xs sm:text-sm"></i>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1 pt-1">
                            <p class="font-bold text-slate-900 text-xs sm:text-sm tracking-tight">
                                شحن الطلب
                            </p>
                            <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5 leading-relaxed">
                                سيصلك إشعار عند الشحن مع رقم التتبع
                            </p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             4. ACTIONS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="space-y-3">

            {{-- Primary Action --}}
            <a href="{{ route('orders.show', $order) }}"
               class="group relative w-full
                      py-4
                      min-h-[56px]
                      bg-gradient-to-l from-indigo-600 to-purple-600
                      hover:from-indigo-700 hover:to-purple-700
                      text-white
                      font-bold text-sm sm:text-base
                      rounded-2xl
                      shadow-lg shadow-indigo-500/30
                      hover:shadow-xl hover:shadow-indigo-500/40
                      hover:-translate-y-0.5
                      flex items-center justify-center gap-2.5
                      transition-all duration-300
                      overflow-hidden">
                <div class="absolute inset-0 bg-white/0 group-hover:bg-white/10 transition-colors duration-300"></div>
                <i class="fas fa-eye text-sm relative group-hover:scale-110 transition-transform duration-300"></i>
                <span class="relative">عرض تفاصيل الطلب</span>
                <i class="fas fa-arrow-left text-xs relative
                          group-hover:-translate-x-1 transition-transform duration-300"></i>
            </a>

            {{-- Secondary Actions --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                <a href="{{ route('orders.index') }}"
                   class="group
                          inline-flex items-center justify-center gap-2
                          py-3
                          min-h-[48px]
                          bg-white
                          border-2 border-slate-200 hover:border-indigo-300
                          text-slate-700 hover:text-indigo-600
                          font-semibold text-xs sm:text-sm
                          rounded-xl
                          hover:shadow-md hover:shadow-indigo-500/5
                          hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-list text-xs group-hover:scale-110 transition-transform duration-300"></i>
                    <span>كل طلباتي</span>
                </a>

                <a href="{{ route('products.index') }}"
                   class="group
                          inline-flex items-center justify-center gap-2
                          py-3
                          min-h-[48px]
                          bg-white
                          border-2 border-slate-200 hover:border-emerald-300
                          text-slate-700 hover:text-emerald-600
                          font-semibold text-xs sm:text-sm
                          rounded-xl
                          hover:shadow-md hover:shadow-emerald-500/5
                          hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-shopping-bag text-xs group-hover:scale-110 transition-transform duration-300"></i>
                    <span>متابعة التسوق</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             5. SUPPORT
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-br from-slate-50 to-slate-100
                    border border-slate-200/70
                    p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row items-center gap-3 sm:gap-4 text-center sm:text-start">
                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl
                            bg-gradient-to-br from-indigo-500 to-purple-600
                            shadow-md shadow-indigo-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-headset text-white text-base sm:text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-slate-900 text-xs sm:text-sm tracking-tight">
                        هل تحتاج مساعدة؟
                    </p>
                    <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5">
                        فريق الدعم متاح 24/7 لمساعدتك في أي استفسار
                    </p>
                </div>
                <a href="{{ route('tickets.create') }}"
                   class="group
                          inline-flex items-center justify-center gap-2
                          px-4
                          min-h-[44px]
                          bg-white hover:bg-indigo-50
                          border-2 border-indigo-200 hover:border-indigo-400
                          text-indigo-600 hover:text-indigo-700
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          hover:shadow-md hover:shadow-indigo-500/10
                          hover:-translate-y-0.5
                          transition-all duration-300
                          shrink-0">
                    <i class="fas fa-comments text-xs group-hover:scale-110 transition-transform duration-300"></i>
                    <span>تواصل مع الدعم</span>
                </a>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    /* ═══════════════════════════════════════════════════════════════
       Confetti Effect
    ═══════════════════════════════════════════════════════════════ */
    const colors = ['#10b981', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'];

    function createConfetti() {
        const isMobile = window.innerWidth < 640;
        const count = isMobile ? 30 : 50;

        for (let i = 0; i < count; i++) {
            const confetti = document.createElement('div');
            const size = Math.random() * 8 + 4;
            const color = colors[Math.floor(Math.random() * colors.length)];

            confetti.style.cssText = `
                position: fixed;
                width: ${size}px;
                height: ${size}px;
                background: ${color};
                top: -10px;
                left: ${Math.random() * 100}%;
                opacity: 1;
                transform: rotate(${Math.random() * 360}deg);
                pointer-events: none;
                z-index: 9999;
                border-radius: ${Math.random() > 0.5 ? '50%' : '2px'};
            `;

            document.body.appendChild(confetti);

            const duration = Math.random() * 3000 + 2000;
            const rotation = Math.random() * 720 - 360;

            confetti.animate([
                { transform: 'translateY(0) rotate(0deg)', opacity: 1 },
                { transform: `translateY(${window.innerHeight + 50}px) rotate(${rotation}deg)`, opacity: 0 }
            ], {
                duration: duration,
                easing: 'cubic-bezier(0.25, 0.46, 0.45, 0.94)',
                fill: 'forwards'
            });

            setTimeout(() => confetti.remove(), duration);
        }
    }

    // تشغيل Confetti بعد 300ms
    setTimeout(createConfetti, 300);

    /* ═══════════════════════════════════════════════════════════════
       Analytics Tracking
    ═══════════════════════════════════════════════════════════════ */
    if (window.gtag) {
        gtag('event', 'purchase', {
            transaction_id: '{{ $order->order_number }}',
            value: {{ $order->grand_total }},
            currency: '{{ $currencyCode }}',
        });
    }
});
</script>
@endpush