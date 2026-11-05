@extends('layouts.app')
@section('title', 'خطط الاشتراك')
@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-crown text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">خطط الاشتراك</h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>اختر الخطة المناسبة لمتجرك</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Flash --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-check text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p></div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3"><div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0"><i class="fas fa-times text-white text-sm"></i></div><p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p></div>
        </div>
        @endif

        {{-- Current Subscription --}}
        @if($currentSubscription)
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-indigo-500 via-purple-600 to-violet-700 shadow-xl shadow-indigo-500/30 p-5 sm:p-6 text-white">
            <div class="absolute -top-16 -end-16 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
            <div class="relative">
                <div class="flex items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white/20 backdrop-blur-sm ring-1 ring-white/30 rounded-full text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
                        <span>اشتراكك الحالي</span>
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold mb-2">{{ $currentSubscription->plan->name }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                    <div class="bg-white/10 backdrop-blur-sm ring-1 ring-white/20 rounded-xl p-3">
                        <p class="text-[10px] text-indigo-200 font-bold mb-0.5">ينتهي في</p>
                        <p class="font-bold tabular-nums">{{ $currentSubscription->ends_at->format('Y-m-d') }}</p>
                    </div>
                    @if($currentSubscription->plan->price > 0)
                    <div class="bg-white/10 backdrop-blur-sm ring-1 ring-white/20 rounded-xl p-3">
                        <p class="text-[10px] text-indigo-200 font-bold mb-0.5">الدفع التالي</p>
                        <p class="font-bold tabular-nums">{{ $currentSubscription->next_payment_at?->format('Y-m-d') ?? '—' }}</p>
                    </div>
                    @endif
                </div>
                <form action="{{ route('branch.subscriptions.cancel') }}" method="POST">
                    @csrf
                    <button type="submit" onclick="return confirm('هل أنت متأكد من إلغاء الاشتراك؟')"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all">
                        <i class="fas fa-times-circle text-xs"></i>
                        <span>إلغاء الاشتراك</span>
                    </button>
                </form>
            </div>
        </div>
        @endif

        {{-- Plans Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            @foreach($plans as $plan)
            @php
                $isCurrentPlan = $currentSubscription && $currentSubscription->plan_id === $plan->id;
                $cycleLabel = $plan->billing_cycle === 'monthly' ? 'شهرياً' : ($plan->billing_cycle === 'quarterly' ? 'ربع سنوي' : 'سنوي');
            @endphp

            <div @class([
                'group bg-white rounded-2xl md:rounded-3xl border-2 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col',
                'border-indigo-500 ring-2 ring-indigo-200/60' => $isCurrentPlan,
                'border-slate-200/70 hover:border-indigo-300' => !$isCurrentPlan,
            ])>

                @if($isCurrentPlan)
                <div class="bg-gradient-to-l from-indigo-600 to-purple-600 text-white text-[10px] font-bold px-3 py-1.5 text-center">
                    <i class="fas fa-star text-[9px]"></i>
                    خطتك الحالية
                </div>
                @endif

                <div class="p-4 sm:p-5 flex-1 flex flex-col">
                    {{-- Icon + Name --}}
                    <div class="flex items-center gap-2.5 mb-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-crown text-white text-sm"></i>
                        </div>
                        <h3 class="font-bold text-slate-900 text-base truncate">{{ $plan->name }}</h3>
                    </div>

                    {{-- Price --}}
                    <div class="bg-gradient-to-br from-indigo-50 to-purple-50 border border-indigo-200/60 rounded-xl p-3 mb-3 text-center">
                        <p class="text-2xl sm:text-3xl font-bold text-indigo-600 tabular-nums leading-none">
                            {{ number_format($plan->price, 2) }}
                        </p>
                        <p class="text-[10px] text-slate-500 font-bold mt-1">ر.س / {{ $cycleLabel }}</p>
                    </div>

                    {{-- Features --}}
                    <div class="space-y-2 mb-4 flex-1">
                        @if($plan->commission_discount)
                        <div class="flex items-center gap-1.5 text-xs text-emerald-700 font-bold">
                            <i class="fas fa-percentage text-[10px]"></i>
                            <span>خصم على العمولة: {{ $plan->commission_discount }}%</span>
                        </div>
                        @endif

                        @if($plan->max_products)
                        <div class="flex items-center gap-1.5 text-xs text-slate-700 font-bold">
                            <i class="fas fa-box text-[10px] text-slate-400"></i>
                            <span>أقصى منتجات: <span class="tabular-nums">{{ $plan->max_products }}</span></span>
                        </div>
                        @else
                        <div class="flex items-center gap-1.5 text-xs text-emerald-700 font-bold">
                            <i class="fas fa-infinity text-[10px]"></i>
                            <span>منتجات غير محدودة</span>
                        </div>
                        @endif

                        @if($plan->features)
                        <div class="pt-3 border-t border-slate-100">
                            <p class="text-[10px] text-slate-500 font-bold mb-1.5">الميزات:</p>
                            <ul class="space-y-1">
                                @foreach(json_decode($plan->features) as $feature)
                                <li class="flex items-start gap-1.5 text-[11px] text-slate-600">
                                    <i class="fas fa-check text-emerald-500 text-[9px] mt-0.5 shrink-0"></i>
                                    <span>{{ $feature }}</span>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>

                    {{-- CTA --}}
                    @if($isCurrentPlan)
                    <span class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2.5 bg-emerald-100 text-emerald-700 font-bold text-xs sm:text-sm rounded-xl">
                        <i class="fas fa-check-circle text-xs"></i>
                        <span>خطتك الحالية</span>
                    </span>
                    @else
                    <form action="{{ route('branch.subscriptions.subscribe', $plan) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-500/30 active:scale-95 transition-all">
                            <i class="fas fa-shopping-cart text-xs"></i>
                            <span>اشترك الآن</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection