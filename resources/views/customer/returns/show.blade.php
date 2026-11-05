@extends('layouts.app')

@section('title', 'تفاصيل طلب الإرجاع — ' . $returnRequest->return_number)

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-6">

        {{-- Flash --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- Hero Header --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative">
                <a href="{{ route('customer.returns.index') }}"
                   class="inline-flex items-center gap-1.5 text-[10px] sm:text-xs text-indigo-200 hover:text-white mb-3 transition-colors">
                    <i class="fas fa-arrow-right rtl:rotate-180 text-[9px]"></i>
                    العودة لطلبات الإرجاع
                </a>

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-3 sm:gap-4 min-w-0 flex-1">
                        <div class="relative shrink-0">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                                <i class="fas fa-undo-alt text-white text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $returnRequest->product->name ?? '—' }}</h1>
                            <div class="flex items-center gap-2 mt-1 text-[10px] sm:text-xs text-indigo-200 flex-wrap">
                                <span class="font-mono bg-white/10 px-2 py-0.5 rounded backdrop-blur-sm">#{{ $returnRequest->return_number }}</span>
                                <span class="opacity-50">•</span>
                                <span>{{ $returnRequest->created_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="shrink-0">
                        @include('customer.returns.partials.status-badge', ['status' => $returnRequest->status])
                    </div>
                </div>
            </div>
        </div>

        {{-- Progress Timeline --}}
        @php
            $progressSteps = [
                'pending_review'    => 1,
                'awaiting_return'   => 2,
                'item_shipped_back' => 3,
                'item_received'     => 4,
                'inspecting'        => 4,
                'approved'          => 5,
                'refunded'          => 6,
                'replaced'          => 6,
                'completed'         => 6,
                'rejected'          => -1,
                'cancelled'         => -1,
                'escalated'         => 5,
            ];
            $currentStep = $progressSteps[$returnRequest->status] ?? 1;
            $isRejectedOrCancelled = in_array($returnRequest->status, ['rejected', 'cancelled']);
            $isTerminal = in_array($returnRequest->status, ['refunded', 'replaced', 'completed']);
        @endphp

        @if(!$isRejectedOrCancelled)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-6">
            <h2 class="text-xs sm:text-sm font-bold text-slate-700 mb-4 sm:mb-5 flex items-center gap-2">
                <i class="fas fa-tasks text-indigo-600 text-xs"></i>
                مراحل الطلب
            </h2>

            {{-- Desktop Timeline --}}
            <div class="hidden md:flex items-start">
                @php
                    $steps = [
                        ['num' => 1, 'label' => 'مراجعة', 'icon' => 'clock'],
                        ['num' => 2, 'label' => 'شحن المنتج', 'icon' => 'truck'],
                        ['num' => 3, 'label' => 'الاستلام', 'icon' => 'inbox'],
                        ['num' => 4, 'label' => 'الفحص', 'icon' => 'search'],
                        ['num' => 5, 'label' => 'المعالجة', 'icon' => 'check'],
                        ['num' => 6, 'label' => 'الإتمام', 'icon' => 'check-circle'],
                    ];
                @endphp
                @foreach($steps as $index => $step)
                    @php
                        $stepNum = $step['num'];
                        $isCompleted = $currentStep > $stepNum;
                        $isCurrent = $currentStep === $stepNum;
                    @endphp
                    <div class="flex-1 flex flex-col items-center relative">
                        @if(!$loop->last)
                            <div class="absolute top-5 start-1/2 w-full h-0.5
                                        @if($isCompleted) bg-emerald-500
                                        @else bg-slate-200
                                        @endif" style="z-index: 0;"></div>
                        @endif
                        <div class="relative z-10 w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold transition-all
                                    @if($isCompleted) bg-emerald-500 text-white shadow-lg shadow-emerald-500/30
                                    @elseif($isCurrent) bg-indigo-500 text-white shadow-lg shadow-indigo-500/30 ring-4 ring-indigo-100
                                    @else bg-slate-200 text-slate-500
                                    @endif">
                            @if($isCompleted)
                                <i class="fas fa-check text-xs"></i>
                            @else
                                <i class="fas text-xs
                                    @switch($step['icon'])
                                        @case('clock') fa-clock @break
                                        @case('truck') fa-truck @break
                                        @case('inbox') fa-inbox @break
                                        @case('search') fa-search @break
                                        @case('check') fa-check @break
                                        @case('check-circle') fa-check-circle @break
                                    @endswitch"></i>
                            @endif
                        </div>
                        <p class="mt-2 text-[10px] sm:text-xs font-bold text-center
                                  @if($isCompleted) text-emerald-600
                                  @elseif($isCurrent) text-indigo-600
                                  @else text-slate-400
                                  @endif">{{ $step['label'] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Mobile Progress --}}
            <div class="md:hidden">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] text-slate-500 font-bold">الخطوة {{ $currentStep }} من 6</span>
                    <span class="text-[10px] font-bold text-indigo-600">{{ $steps[min($currentStep - 1, 5)]['label'] ?? '' }}</span>
                </div>
                <div class="h-2 bg-slate-200 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full transition-all" style="width: {{ ($currentStep / 6) * 100 }}%"></div>
                </div>
            </div>
        </div>
        @endif

        {{-- Main Card --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Type Banner --}}
            @php
                $typeConfig = match($returnRequest->request_type) {
                    'replacement' => [
                        'bg'    => 'bg-gradient-to-l from-violet-50 to-purple-50 border-violet-200/60',
                        'icon'  => '🔄',
                        'text'  => 'text-violet-900',
                        'label' => 'طلب استبدال',
                    ],
                    'refund_only' => [
                        'bg'    => 'bg-gradient-to-l from-amber-50 to-orange-50 border-amber-200/60',
                        'icon'  => '💰',
                        'text'  => 'text-amber-900',
                        'label' => 'استرداد فقط',
                    ],
                    default => [
                        'bg'    => 'bg-gradient-to-l from-cyan-50 to-blue-50 border-cyan-200/60',
                        'icon'  => '📦',
                        'text'  => 'text-cyan-900',
                        'label' => 'إرجاع منتج',
                    ],
                };
            @endphp
            <div class="px-4 sm:px-6 py-3 sm:py-4 {{ $typeConfig['bg'] }} border-b-2">
                <div class="flex items-center gap-2.5">
                    <span class="text-xl sm:text-2xl">{{ $typeConfig['icon'] }}</span>
                    <h2 class="font-bold {{ $typeConfig['text'] }} text-sm sm:text-base">{{ $typeConfig['label'] }}</h2>
                </div>
            </div>

            <div class="p-4 sm:p-6 space-y-5 sm:space-y-6">

                {{-- Product Summary --}}
                <div class="flex items-start gap-3 sm:gap-4 p-3 sm:p-4 bg-slate-50 rounded-xl border border-slate-100">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-white border border-slate-200 overflow-hidden flex-shrink-0">
                        @if($returnRequest->product?->images?->isNotEmpty())
                            <img src="{{ $returnRequest->product->images->first()->medium_url ?? $returnRequest->product->images->first()->original_url }}"
                                 class="w-full h-full object-cover" alt="{{ $returnRequest->product->name }}">
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <i class="fas fa-image text-slate-400 text-2xl"></i>
                            </div>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-bold text-slate-900 text-sm truncate">{{ $returnRequest->product->name ?? '—' }}</h3>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-2 text-xs text-slate-600 font-bold">
                            <span>الكمية: <strong class="tabular-nums">{{ $returnRequest->quantity }}</strong></span>
                            @if($returnRequest->orderItem)
                                <span class="text-slate-300">•</span>
                                <span>السعر: <strong class="tabular-nums">{{ number_format($returnRequest->orderItem->unit_price, 2) }} ر.س</strong></span>
                            @endif
                        </div>
                        <div class="mt-2 flex items-center gap-1.5 text-[10px] sm:text-xs">
                            <span class="text-slate-500">من الفرع:</span>
                            <span class="font-bold text-slate-700">{{ $returnRequest->branch->store->name ?? $returnRequest->branch->user->full_name }}</span>
                        </div>
                    </div>
                </div>

                {{-- Reason + Description --}}
                <div class="space-y-3">
                    <div>
                        <p class="text-[10px] sm:text-xs text-slate-500 font-bold mb-1">سبب الإرجاع</p>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs sm:text-sm font-bold text-slate-900">{{ $returnRequest->reason->reason_ar ?? '—' }}</span>
                            @if($returnRequest->reason?->category)
                                <span class="inline-block text-[10px] px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full font-bold">{{ $returnRequest->reason->category }}</span>
                            @endif
                        </div>
                    </div>
                    @if($returnRequest->description)
                        <div>
                            <p class="text-[10px] sm:text-xs text-slate-500 font-bold mb-1">وصف المشكلة</p>
                            <div class="bg-slate-50 rounded-xl p-3 sm:p-4 text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $returnRequest->description }}</div>
                        </div>
                    @endif
                </div>

                {{-- Images --}}
                @if($returnRequest->images && is_array($returnRequest->images) && count($returnRequest->images) > 0)
                    <div>
                        <p class="text-[10px] sm:text-xs text-slate-500 font-bold mb-2">صور الإثبات ({{ count($returnRequest->images) }})</p>
                        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 sm:gap-3">
                            @foreach($returnRequest->images as $image)
                                @if(is_string($image))
          @php $src = str_starts_with($image, 'http') ? $image : asset($image); @endphp
                                    <a href="{{ $src }}" target="_blank" class="group relative aspect-square rounded-xl overflow-hidden border-2 border-slate-200 hover:border-indigo-400 transition">
                                        <img src="{{ $src }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform" alt="صورة إثبات">
                                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition flex items-center justify-center">
                                            <i class="fas fa-search text-white opacity-0 group-hover:opacity-100 transition text-lg"></i>
                                        </div>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Refund Details --}}
                @if($returnRequest->request_type !== 'replacement')
                    <div class="border border-slate-200/70 rounded-xl overflow-hidden">
                        <div class="bg-slate-50 px-4 py-2 border-b border-slate-200/70">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-700">تفاصيل الاسترداد</h3>
                        </div>
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <span class="text-slate-600">قيمة المنتج</span>
                                <span class="font-bold tabular-nums">{{ number_format($returnRequest->product_refund ?? 0, 2) }} ر.س</span>
                            </div>
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <span class="text-slate-600">الضريبة</span>
                                <span class="font-bold tabular-nums">{{ number_format($returnRequest->tax_refund ?? 0, 2) }} ر.س</span>
                            </div>
                            @if(($returnRequest->shipping_refund ?? 0) > 0)
                                <div class="flex items-center justify-between text-xs sm:text-sm">
                                    <span class="text-slate-600">الشحن</span>
                                    <span class="font-bold tabular-nums">{{ number_format($returnRequest->shipping_refund, 2) }} ر.س</span>
                                </div>
                            @endif
                            @if(($returnRequest->return_shipping_cost ?? 0) > 0)
                                <div class="flex items-center justify-between text-xs sm:text-sm text-rose-600">
                                    <span>تكلفة شحن الإرجاع ({{ $returnRequest->return_shipping_paid_by === 'customer' ? 'أنت' : ($returnRequest->return_shipping_paid_by === 'branch' ? 'الفرع' : 'المنصة') }})</span>
                                    <span class="font-bold tabular-nums">-{{ number_format($returnRequest->return_shipping_cost, 2) }} ر.س</span>
                                </div>
                            @endif
                            <div class="border-t border-slate-200 pt-3 flex items-center justify-between">
                                <span class="font-bold text-slate-800 text-sm">إجمالي الاسترداد</span>
                                <span class="text-lg font-bold text-emerald-600 tabular-nums">{{ number_format($returnRequest->refund_amount ?? 0, 2) }} ر.س</span>
                            </div>
                            <div class="bg-slate-50 rounded-lg p-3 mt-2">
                                <p class="text-[10px] text-slate-500 font-bold mb-1">طريقة الاسترداد المختارة</p>
                                <p class="text-xs sm:text-sm font-bold text-slate-700">
                                    @switch($returnRequest->refund_method)
                                        @case('original') 💳 نفس طريقة الدفع الأصلية @break
                                        @case('wallet') 👛 رصيد المحفظة الإلكترونية @break
                                        @case('bank_transfer') 🏦 تحويل بنكي @break
                                        @default {{ $returnRequest->refund_method }}
                                    @endswitch
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Replacement Details --}}
                @if($returnRequest->request_type === 'replacement' && $returnRequest->replacementVariant)
                    <div class="border-2 border-violet-200/60 rounded-xl overflow-hidden bg-violet-50/30">
                        <div class="bg-violet-100 px-4 py-2 border-b border-violet-200/60">
                            <h3 class="text-xs sm:text-sm font-bold text-violet-800 flex items-center gap-2">
                                <i class="fas fa-exchange-alt text-xs"></i>
                                المنتج البديل
                            </h3>
                        </div>
                        <div class="p-4">
                            <p class="text-base sm:text-lg font-bold text-violet-900">{{ $returnRequest->replacementVariant->product->name ?? 'غير محدد' }}</p>
                            @if($returnRequest->replacementVariant->optionValues->isNotEmpty())
                                <p class="text-xs sm:text-sm text-violet-700 mt-1">{{ $returnRequest->replacementVariant->optionValues->pluck('value')->implode(' / ') }}</p>
                            @endif
                            <div class="flex items-center gap-2 mt-3 text-xs sm:text-sm text-violet-700">
                                <span>السعر:</span>
                                <span class="font-bold tabular-nums">{{ number_format($returnRequest->replacementVariant->price, 2) }} ر.س</span>
                            </div>

                            @php $priceDiff = (float) ($returnRequest->replacement_price_difference ?? 0); @endphp
                            @if(abs($priceDiff) > 0.01)
                                <div class="mt-4 p-3 rounded-xl border-2 {{ $priceDiff > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200' }}">
                                    <div class="flex items-start gap-2">
                                        @if($priceDiff > 0)
                                            <i class="fas fa-exclamation-triangle text-amber-600 text-lg mt-0.5"></i>
                                            <div class="text-amber-800">
                                                <p class="font-bold text-xs sm:text-sm">يجب دفع فرق السعر</p>
                                                <p class="text-[10px] sm:text-xs mt-0.5">المبلغ: <span class="font-bold tabular-nums">{{ number_format($priceDiff, 2) }} ر.س</span></p>
                                                <p class="text-[10px] mt-1 opacity-80">سيتم التواصل معك لدفع الفرق</p>
                                            </div>
                                        @else
                                            <i class="fas fa-check-circle text-emerald-600 text-lg mt-0.5"></i>
                                            <div class="text-emerald-800">
                                                <p class="font-bold text-xs sm:text-sm">سيُسترد لك فرق السعر</p>
                                                <p class="text-[10px] sm:text-xs mt-0.5">المبلغ: <span class="font-bold tabular-nums">{{ number_format(abs($priceDiff), 2) }} ر.س</span></p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="mt-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-xs sm:text-sm text-emerald-700 font-bold">
                                    <i class="fas fa-check-circle me-1"></i> لا يوجد فرق سعر — استبدال مباشر
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Return Shipping Info --}}
                @if($returnRequest->return_tracking_number)
                    <div class="border border-slate-200/70 rounded-xl overflow-hidden">
                        <div class="bg-slate-50 px-4 py-2 border-b border-slate-200/70">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-700 flex items-center gap-2">
                                <i class="fas fa-truck text-xs"></i>
                                معلومات شحن الإرجاع
                            </h3>
                        </div>
                        <div class="p-4 space-y-2 text-xs sm:text-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">رقم التتبع</span>
                                <span class="font-mono font-bold text-slate-900">{{ $returnRequest->return_tracking_number }}</span>
                            </div>
                            @if($returnRequest->return_carrier)
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-600">شركة الشحن</span>
                                    <span class="font-bold text-slate-900">{{ $returnRequest->return_carrier }}</span>
                                </div>
                            @endif
                            @if($returnRequest->return_label_url)
                                <div class="pt-2">
                                    <a href="{{ $returnRequest->return_label_url }}" target="_blank" class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-700 text-xs sm:text-sm font-bold">
                                        <i class="fas fa-download text-[10px]"></i>
                                        تحميل بوليصة الإرجاع
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- ═══ Action Forms ═══ --}}

                {{-- 1) AWAITING_RETURN — Ship Form --}}
                @if($returnRequest->status === 'awaiting_return')
                    <div x-data="{ showShipForm: false }"
                         class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-50 via-blue-50 to-indigo-50 border-2 border-indigo-300/60 shadow-lg shadow-indigo-500/10">
                        <div class="px-4 sm:px-5 py-3 sm:py-4 bg-gradient-to-l from-indigo-600 to-blue-600 text-white">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/20 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-truck text-sm"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-sm sm:text-base">🚚 يجب شحن المنتج للفرع</h3>
                                    <p class="text-[10px] sm:text-xs text-white/80 mt-0.5">
                                        @if($returnRequest->customer_return_deadline)
                                            الموعد النهائي: <strong>{{ $returnRequest->customer_return_deadline->locale('ar')->translatedFormat('d M Y') }}</strong>
                                        @else
                                            يرجى شحن المنتج في أقرب وقت
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 sm:p-5">
                            <button type="button" @click="showShipForm = !showShipForm"
                                    class="w-full min-h-[48px] py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 shadow-lg shadow-indigo-500/30 active:scale-[0.98]">
                                <i class="fas fa-plus text-xs"></i>
                                <span x-text="showShipForm ? 'إغلاق النموذج' : 'تسجيل شحن المنتج'">تسجيل شحن المنتج</span>
                            </button>
                            <div x-show="showShipForm" x-collapse x-cloak class="mt-5 pt-5 border-t border-indigo-200">
                                <form action="{{ route('customer.returns.ship', $returnRequest) }}" method="POST" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label for="tracking_number" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">رقم التتبع <span class="text-rose-500">*</span></label>
                                        <input type="text" name="tracking_number" id="tracking_number" required
                                               placeholder="أدخل رقم تتبع الشحنة"
                                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                                        <p class="text-[10px] sm:text-xs text-slate-500 mt-1.5">الرقم الذي حصلت عليه من شركة الشحن</p>
                                    </div>
                                    <div>
                                        <label for="carrier" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">شركة الشحن</label>
                                        <input type="text" name="carrier" id="carrier"
                                               placeholder="مثال: سمسا، أرامكس، البريد السعودي..."
                                               class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                                    </div>
                                    <div>
                                        <label for="notes" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">ملاحظات (اختياري)</label>
                                        <textarea name="notes" id="notes" rows="2" placeholder="أي ملاحظات إضافية..."
                                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all resize-none"></textarea>
                                    </div>
                                    <button type="submit"
                                            onclick="return confirm('هل أنت متأكد؟ سيتم إشعار الفرع فوراً.')"
                                            class="w-full min-h-[48px] py-3 bg-gradient-to-l from-emerald-600 to-teal-600 text-white rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/30 active:scale-[0.98]">
                                        <i class="fas fa-check text-xs"></i>
                                        تأكيد الشحن
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 2) REJECTED — Escalate Form --}}
                @if($returnRequest->status === 'rejected')
                    <div x-data="{ showEscalate: false }"
                         class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border-2 border-rose-300/60">
                        <div class="px-4 sm:px-5 py-3 sm:py-4 bg-rose-100/80 border-b-2 border-rose-200/60">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-rose-200 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-times text-rose-600 text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="font-bold text-rose-800 text-sm sm:text-base">تم رفض طلب الإرجاع</h3>
                                    @if($returnRequest->branch_decision_reason)
                                        <p class="text-xs sm:text-sm text-rose-700 mt-1">
                                            <strong>سبب الرفض:</strong> {{ $returnRequest->branch_decision_reason }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="p-4 sm:p-5">
                            <p class="text-xs sm:text-sm text-slate-700 mb-4">إذا كنت تعتقد أن الرفض غير عادل، يمكنك تصعيد الطلب للإدارة لمراجعته.</p>
                            <button type="button" @click="showEscalate = !showEscalate"
                                    class="w-full min-h-[48px] py-3 bg-orange-600 hover:bg-orange-700 text-white rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 active:scale-[0.98]">
                                <i class="fas fa-exclamation-triangle text-xs"></i>
                                <span x-text="showEscalate ? 'إغلاق' : 'تصعيد الطلب للإدارة'">تصعيد الطلب للإدارة</span>
                            </button>
                            <div x-show="showEscalate" x-collapse x-cloak class="mt-5 pt-5 border-t border-rose-200">
                                <form action="{{ route('customer.returns.escalate', $returnRequest) }}" method="POST" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label for="escalation_reason" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">سبب التصعيد <span class="text-rose-500">*</span></label>
                                        <textarea name="reason" id="escalation_reason" required rows="4"
                                                  placeholder="اشرح بالتفصيل لماذا تعتقد أن الطلب يجب قبوله..."
                                                  class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 placeholder:text-slate-400 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 focus:bg-white outline-none transition-all resize-none"
                                                  minlength="20"></textarea>
                                        <p class="text-[10px] sm:text-xs text-slate-500 mt-1">20 حرفاً على الأقل</p>
                                    </div>
                                    <button type="submit"
                                            onclick="return confirm('هل أنت متأكد؟ سيتم تصعيد الطلب للإدارة.')"
                                            class="w-full min-h-[48px] py-3 bg-orange-600 hover:bg-orange-700 text-white rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 active:scale-[0.98]">
                                        <i class="fas fa-arrow-up text-xs"></i>
                                        تأكيد التصعيد
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 3) ESCALATED --}}
                @if($returnRequest->status === 'escalated')
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-orange-50 to-amber-50 border-2 border-orange-300/60 p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-100 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-arrow-up text-orange-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-orange-800 text-sm sm:text-base">تم تصعيد الطلب للإدارة</h3>
                                <p class="text-xs sm:text-sm text-orange-700 mt-1">فريق الإدارة يراجع طلبك الآن. سيتم إشعارك بالقرار في أقرب وقت.</p>
                                @if($returnRequest->escalated_reason)
                                    <p class="text-[10px] sm:text-xs text-orange-600 mt-2">
                                        <strong>سبب التصعيد:</strong> {{ $returnRequest->escalated_reason }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 4) INSPECTING --}}
                @if(in_array($returnRequest->status, ['item_received', 'inspecting']))
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-cyan-50 to-blue-50 border-2 border-cyan-300/60 p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-cyan-100 flex items-center justify-center flex-shrink-0 animate-pulse">
                                <i class="fas fa-search text-cyan-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-cyan-800 text-sm sm:text-base">المنتج قيد الفحص</h3>
                                <p class="text-xs sm:text-sm text-cyan-700 mt-1">الفرع يفحص المنتج المُرجَع. سيتم إشعارك بالقرار فوراً.</p>
                                <div class="flex items-center gap-2 mt-3 text-[10px] sm:text-xs text-cyan-600 font-bold">
                                    <span class="w-2 h-2 rounded-full bg-cyan-500 animate-pulse"></span>
                                    عادةً ما يستغرق الفحص 24-48 ساعة
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 5) REFUNDED --}}
                @if($returnRequest->status === 'refunded')
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border-2 border-emerald-300/60 p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-check-circle text-emerald-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-emerald-800 text-sm sm:text-base">💰 تم استرداد المبلغ بنجاح</h3>
                                <p class="text-xs sm:text-sm text-emerald-700 mt-1">
                                    تم استرداد <strong class="tabular-nums">{{ number_format($returnRequest->refund_amount, 2) }} ر.س</strong>
                                    @switch($returnRequest->refund_method)
                                        @case('wallet') في محفظتك الإلكترونية @break
                                        @case('original') على نفس طريقة الدفع (قد يستغرق 3-5 أيام عمل) @break
                                        @case('bank_transfer') عبر تحويل بنكي (قد يستغرق 3-5 أيام عمل) @break
                                    @endswitch
                                </p>
                                @if($returnRequest->refunded_at)
                                    <p class="text-[10px] sm:text-xs text-emerald-600 mt-2">تاريخ الاسترداد: {{ $returnRequest->refunded_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 6) REPLACED --}}
                @if($returnRequest->status === 'replaced')
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-violet-50 to-pink-50 border-2 border-violet-300/60 p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-exchange-alt text-violet-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-violet-800 text-sm sm:text-base">🔄 تم استبدال المنتج</h3>
                                <p class="text-xs sm:text-sm text-violet-700 mt-1">
                                    تم استبدال المنتج بـ <strong>{{ $returnRequest->replacementVariant->product->name ?? 'المنتج البديل' }}</strong>
                                </p>
                                @if($returnRequest->completed_at)
                                    <p class="text-[10px] sm:text-xs text-violet-600 mt-2">تاريخ الإتمام: {{ $returnRequest->completed_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Danger Zone — Cancel --}}
        @if(in_array($returnRequest->status, ['pending_review', 'awaiting_return']))
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5" x-data="{ showCancel: false }">
                <button type="button" @click="showCancel = !showCancel"
                        class="text-xs sm:text-sm text-rose-600 hover:text-rose-700 font-bold flex items-center gap-2 min-h-[44px]">
                    <i class="fas fa-times-circle text-xs"></i>
                    <span x-text="showCancel ? 'إلغاء' : 'هل تريد إلغاء طلب الإرجاع؟'">هل تريد إلغاء طلب الإرجاع؟</span>
                </button>
                <div x-show="showCancel" x-collapse x-cloak class="mt-4 pt-4 border-t border-slate-100">
                    <p class="text-xs sm:text-sm text-slate-600 mb-4">سيتم إلغاء طلب الإرجاع ولا يمكن التراجع عن هذا الإجراء.</p>
                    <form action="{{ route('customer.returns.cancel', $returnRequest) }}" method="POST">
                        @csrf
                        <button type="submit"
                                onclick="return confirm('هل أنت متأكد من إلغاء طلب الإرجاع؟')"
                                class="min-h-[48px] px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs sm:text-sm font-bold active:scale-[0.98] transition-all">
                            نعم، إلغاء الطلب
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 💰 Settlement Summary — للاستبدال المكتمل --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        @if($returnRequest->request_type === 'replacement'
            && $returnRequest->status === 'replaced'
            && $returnRequest->replacementVariant)

            @php
                $priceDiff = (float) ($returnRequest->replacement_price_difference ?? 0);
                $originalPrice = (float) $returnRequest->orderItem->unit_price;
                $replacementPrice = (float) $returnRequest->replacementVariant->price;
                $quantity = (int) $returnRequest->quantity;
                $commissionRate = (float) ($returnRequest->subOrder->commission_rate ?? 0);

                $originalCommission = round($originalPrice * $quantity * ($commissionRate / 100), 2);
                $replacementCommission = round($replacementPrice * $quantity * ($commissionRate / 100), 2);
                $commissionDiff = round($originalCommission - $replacementCommission, 2);

                $isCodSameMethod = $returnRequest->order->payment_method === 'cash_on_delivery'
                    && in_array($returnRequest->refund_method ?? 'original', ['original', 'same', null, '']);
            @endphp

            <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-violet-50 via-pink-50 to-violet-50 border-2 border-violet-200/60 shadow-sm overflow-hidden">

                {{-- Header --}}
                <div class="px-4 sm:px-6 py-3 sm:py-4 bg-gradient-to-l from-violet-600 to-pink-600 text-white">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                            <i class="fas fa-calculator text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-sm sm:text-base">💼 التسوية المالية للاستبدال</h3>
                            <p class="text-[10px] sm:text-xs text-white/80 mt-0.5">ملخص تفاصيل الفروق المالية</p>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6 space-y-4">
                    {{-- Price Comparison --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-white rounded-xl p-4 border border-slate-200">
                            <p class="text-[10px] sm:text-xs text-slate-500 font-bold mb-1">المنتج الأصلي</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $returnRequest->product->name }}</p>
                            <p class="text-base sm:text-lg font-bold text-slate-900 tabular-nums mt-2">{{ number_format($originalPrice, 2) }} ر.س</p>
                            <p class="text-[10px] text-slate-500 mt-1">× {{ $quantity }}</p>
                        </div>
                        <div class="bg-white rounded-xl p-4 border border-slate-200 flex flex-col justify-center items-center">
                            <i class="fas fa-exchange-alt text-violet-400 text-2xl"></i>
                            <p class="text-[10px] text-slate-500 mt-1 font-bold">استبدال</p>
                        </div>
                        <div class="bg-white rounded-xl p-4 border-2 border-violet-300">
                            <p class="text-[10px] sm:text-xs text-violet-600 font-bold mb-1">المنتج البديل</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $returnRequest->replacementVariant->product->name }}</p>
                            <p class="text-base sm:text-lg font-bold text-violet-600 tabular-nums mt-2">{{ number_format($replacementPrice, 2) }} ر.س</p>
                            <p class="text-[10px] text-slate-500 mt-1">× {{ $quantity }}</p>
                        </div>
                    </div>

                    {{-- COD Same Method Notice --}}
                    @if($isCodSameMethod && abs($priceDiff) > 0.01)
                        <div class="p-4 bg-cyan-50 border-2 border-cyan-200 rounded-xl">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-cyan-100 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-info text-cyan-600 text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-bold text-cyan-900 text-xs sm:text-sm">ℹ️ هذا طلب دفع عند الاستلام (COD) بنفس طريقة الاسترداد</p>
                                    <p class="text-xs sm:text-sm text-cyan-700 mt-1">
                                        <strong>لا يوجد فرق سعر مطلوب دفعه</strong> — لأن الدفع لم يتم عبر النظام بعد.
                                    </p>
                                    <p class="text-[10px] sm:text-xs text-cyan-600 mt-1 font-bold">
                                        (الفرق المحسوب: <span class="tabular-nums">{{ number_format(abs($priceDiff), 2) }}</span> ر.س — لن يُطبَّق)
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Price Difference Settlement --}}
                    <div class="border-t border-violet-200 pt-4">
                        <h4 class="text-xs sm:text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                            <i class="fas fa-coins text-violet-600 text-xs"></i>
                            تسوية فرق السعر
                        </h4>

                        @if(abs($priceDiff) < 0.01)
                            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                                <span class="text-xs sm:text-sm text-slate-600">لا يوجد فرق سعر</span>
                                <span class="text-xs sm:text-sm font-bold text-slate-700">0.00 ر.س</span>
                            </div>
                        @elseif($priceDiff > 0)
                            <div class="flex items-center justify-between p-3 sm:p-4 bg-amber-50 border border-amber-200/60 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                                        <i class="fas fa-wallet text-amber-600 text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-amber-900">دفعت فرق السعر</p>
                                        <p class="text-[10px] text-amber-700 mt-0.5">حُوِّل إلى محفظة الفرع</p>
                                    </div>
                                </div>
                                <div class="text-end shrink-0">
                                    <p class="text-base sm:text-lg font-bold text-amber-600 tabular-nums">-{{ number_format($priceDiff, 2) }}</p>
                                    <p class="text-[10px] text-amber-700">ر.س</p>
                                </div>
                            </div>
                        @else
                            <div class="flex items-center justify-between p-3 sm:p-4 bg-emerald-50 border border-emerald-200/60 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
                                        <i class="fas fa-coins text-emerald-600 text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-emerald-900">استردت فرق السعر</p>
                                        <p class="text-[10px] text-emerald-700 mt-0.5">أُضيف إلى محفظتك</p>
                                    </div>
                                </div>
                                <div class="text-end shrink-0">
                                    <p class="text-base sm:text-lg font-bold text-emerald-600 tabular-nums">+{{ number_format(abs($priceDiff), 2) }}</p>
                                    <p class="text-[10px] text-emerald-700">ر.س</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Commission Adjustment --}}
                    @if(abs($commissionDiff) > 0.01 && $commissionRate > 0)
                        <div class="border-t border-violet-200 pt-4">
                            <h4 class="text-xs sm:text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-receipt text-violet-600 text-xs"></i>
                                تسوية عمولة المنصة
                            </h4>
                            <div class="bg-slate-50 rounded-xl p-4 space-y-2">
                                <div class="flex items-center justify-between text-xs sm:text-sm">
                                    <span class="text-slate-600">عمولة المنتج الأصلي</span>
                                    <span class="font-bold tabular-nums">{{ number_format($originalCommission, 2) }} ر.س</span>
                                </div>
                                <div class="flex items-center justify-between text-xs sm:text-sm">
                                    <span class="text-slate-600">عمولة المنتج البديل</span>
                                    <span class="font-bold tabular-nums">{{ number_format($replacementCommission, 2) }} ر.س</span>
                                </div>
                                <div class="border-t border-slate-200 pt-2 flex items-center justify-between text-xs sm:text-sm">
                                    <span class="font-bold text-slate-700">{{ $commissionDiff > 0 ? 'أُعيد للفرع' : 'دُفع من الفرع' }}</span>
                                    <span class="font-bold tabular-nums {{ $commissionDiff > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $commissionDiff > 0 ? '+' : '' }}{{ number_format(abs($commissionDiff), 2) }} ر.س
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Wallet Transactions --}}
                    @if($walletTransactions->isNotEmpty())
                        <div class="border-t border-violet-200 pt-4">
                            <h4 class="text-xs sm:text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-history text-violet-600 text-xs"></i>
                                الحركات المالية
                            </h4>
                            <div class="space-y-2">
                                @foreach($walletTransactions as $tx)
                                    @php
                                        $isCustomer = $tx->wallet->user_id === auth()->id();
                                        $isCredit = $tx->amount > 0;
                                    @endphp
                                    <div class="flex items-center justify-between p-3 rounded-xl
                                                {{ $isCustomer
                                                    ? ($isCredit ? 'bg-emerald-50 border border-emerald-200/60' : 'bg-amber-50 border border-amber-200/60')
                                                    : 'bg-slate-50 border border-slate-200/60' }}">
                                        <div class="flex items-center gap-2 min-w-0 flex-1">
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0
                                                        {{ $isCredit ? 'bg-emerald-100' : 'bg-amber-100' }}">
                                                <i class="fas {{ $isCredit ? 'fa-arrow-down text-emerald-600' : 'fa-arrow-up text-amber-600' }} text-xs"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs sm:text-sm text-slate-700 font-bold truncate">{{ $tx->description }}</p>
                                                <p class="text-[10px] text-slate-500 mt-0.5">
                                                    {{ $isCustomer ? 'محفظتك' : 'محفظة الطرف الآخر' }}
                                                    • {{ $tx->created_at->locale('ar')->diffForHumans() }}
                                                </p>
                                            </div>
                                        </div>
                                        <p class="text-xs sm:text-sm font-bold tabular-nums whitespace-nowrap
                                                  {{ $isCredit ? 'text-emerald-600' : 'text-amber-600' }}">
                                            {{ $isCredit ? '+' : '' }}{{ number_format($tx->amount, 2) }} ر.س
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Final Summary --}}
                    <div class="bg-gradient-to-l from-violet-100 to-pink-100 rounded-xl p-4 border border-violet-200/60 mt-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[10px] text-violet-700 font-bold">النتيجة النهائية</p>
                                <p class="text-xs sm:text-sm font-bold text-violet-900 mt-1">
                                    @if(abs($priceDiff) < 0.01)
                                        <i class="fas fa-check-circle me-1"></i> استبدال مباشر بدون أي دفع
                                    @elseif($priceDiff > 0)
                                        <i class="fas fa-check-circle me-1"></i> تم استبدال المنتج — دفعت {{ number_format($priceDiff, 2) }} ر.س
                                    @else
                                        <i class="fas fa-check-circle me-1"></i> تم استبدال المنتج — استردت {{ number_format(abs($priceDiff), 2) }} ر.س
                                    @endif
                                </p>
                            </div>
                            <i class="fas fa-check-circle text-violet-400 text-3xl sm:text-4xl shrink-0"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Activity Timeline --}}
        @if($returnRequest->activities && $returnRequest->activities->count() > 0)
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-slate-200/70 bg-gradient-to-l from-slate-50 via-white to-slate-50">
                    <h2 class="font-bold text-slate-800 text-sm sm:text-base flex items-center gap-2">
                        <i class="fas fa-clock text-slate-500 text-xs"></i>
                        سجل النشاط
                    </h2>
                </div>
                <div class="p-4 sm:p-6">
                    <div class="relative">
                        <div class="absolute top-2 bottom-2 start-4 w-0.5 bg-slate-200"></div>
                        <div class="space-y-4 sm:space-y-5">
                            @foreach($returnRequest->activities->sortByDesc('created_at') as $activity)
                                @php
                                    $config = match($activity->action) {
                                        'created'          => ['icon' => 'fa-plus', 'color' => 'text-blue-600', 'bg' => 'bg-blue-100', 'label' => 'إنشاء الطلب'],
                                        'branch_approved'  => ['icon' => 'fa-check-circle', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'label' => 'موافقة الفرع'],
                                        'branch_rejected'  => ['icon' => 'fa-times-circle', 'color' => 'text-rose-600', 'bg' => 'bg-rose-100', 'label' => 'رفض الفرع'],
                                        'customer_shipped' => ['icon' => 'fa-truck', 'color' => 'text-indigo-600', 'bg' => 'bg-indigo-100', 'label' => 'شحن المنتج'],
                                        'branch_received'  => ['icon' => 'fa-inbox', 'color' => 'text-violet-600', 'bg' => 'bg-violet-100', 'label' => 'استلام الفرع'],
                                        'inspection_failed'=> ['icon' => 'fa-exclamation-triangle', 'color' => 'text-rose-600', 'bg' => 'bg-rose-100', 'label' => 'فشل الفحص'],
                                        'refunded'         => ['icon' => 'fa-coins', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'label' => 'تم الاسترداد'],
                                        'replaced'         => ['icon' => 'fa-exchange-alt', 'color' => 'text-violet-600', 'bg' => 'bg-violet-100', 'label' => 'تم الاستبدال'],
                                        'cancelled'        => ['icon' => 'fa-times', 'color' => 'text-slate-600', 'bg' => 'bg-slate-100', 'label' => 'إلغاء الطلب'],
                                        'escalated'        => ['icon' => 'fa-arrow-up', 'color' => 'text-orange-600', 'bg' => 'bg-orange-100', 'label' => 'تصعيد للمشرف'],
                                        'admin_approved'   => ['icon' => 'fa-check', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'label' => 'موافقة المشرف'],
                                        'admin_rejected'   => ['icon' => 'fa-times', 'color' => 'text-rose-600', 'bg' => 'bg-rose-100', 'label' => 'رفض المشرف'],
                                        'auto_cancelled'   => ['icon' => 'fa-clock', 'color' => 'text-slate-500', 'bg' => 'bg-slate-100', 'label' => 'إلغاء تلقائي'],
                                        default            => ['icon' => 'fa-info', 'color' => 'text-slate-600', 'bg' => 'bg-slate-100', 'label' => $activity->action],
                                    };
                                @endphp
                                <div class="relative flex items-start gap-3 sm:gap-4">
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full {{ $config['bg'] }} flex items-center justify-center flex-shrink-0 z-10 border-4 border-white shadow-sm">
                                        <i class="fas {{ $config['icon'] }} {{ $config['color'] }} text-xs"></i>
                                    </div>
                                    <div class="flex-1 bg-slate-50 rounded-xl p-3 border border-slate-100 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="font-bold text-xs sm:text-sm text-slate-800">{{ $config['label'] }}</span>
                                            <span class="text-[10px] sm:text-xs text-slate-400">{{ $activity->created_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</span>
                                        </div>
                                        @if($activity->comment)
                                            <p class="text-xs sm:text-sm text-slate-600 mt-1">{{ $activity->comment }}</p>
                                        @endif
                                        @if($activity->user)
                                            <p class="text-[10px] sm:text-xs text-slate-500 mt-1">بواسطة: {{ $activity->user->full_name ?? 'النظام' }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection