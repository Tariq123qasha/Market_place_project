@extends('layouts.app')

@section('title', 'تفاصيل طلب الإرجاع — ' . $returnRequest->return_number)

@section('content')
<div class="bg-slate-50/70 min-h-screen" x-data="{ showInspectionForm: false }">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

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

        {{-- ═══ Hero ═══ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-undo-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $returnRequest->product->name ?? '—' }}</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-1 flex items-center gap-2 flex-wrap">
                            <span class="font-mono bg-white/10 px-2 py-0.5 rounded font-bold">{{ $returnRequest->return_number }}</span>
                            <span class="w-1 h-1 rounded-full bg-indigo-400"></span>
                            <span class="tabular-nums">{{ $returnRequest->created_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    @include('branch.returns.partials.status-badge', ['status' => $returnRequest->status])
                    <a href="{{ route('branch.returns.index') }}"
                       class="group inline-flex items-center gap-2 min-h-[44px] px-4 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 font-bold text-xs sm:text-sm rounded-xl backdrop-blur-sm transition-all">
                        <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                        <span>العودة</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ═══ Main Card ═══ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Type Banner --}}
            @php
                $typeConfig = match($returnRequest->request_type) {
                    'replacement' => [
                        'bg' => 'bg-gradient-to-l from-violet-50 via-purple-50 to-fuchsia-50 border-purple-200',
                        'icon_bg' => 'bg-purple-100',
                        'icon_color' => 'text-purple-600',
                        'text' => 'text-purple-900',
                        'icon_class' => 'fas fa-exchange-alt',
                        'label' => 'طلب استبدال',
                        'desc' => 'العميل يطلب استبدال المنتج بمنتج آخر',
                    ],
                    'refund_only' => [
                        'bg' => 'bg-gradient-to-l from-amber-50 via-orange-50 to-yellow-50 border-orange-200',
                        'icon_bg' => 'bg-orange-100',
                        'icon_color' => 'text-orange-600',
                        'text' => 'text-orange-900',
                        'icon_class' => 'fas fa-coins',
                        'label' => 'استرداد فقط',
                        'desc' => 'العميل يطلب استرداد المبلغ دون إرجاع المنتج',
                    ],
                    default => [
                        'bg' => 'bg-gradient-to-l from-sky-50 via-blue-50 to-indigo-50 border-sky-200',
                        'icon_bg' => 'bg-sky-100',
                        'icon_color' => 'text-sky-600',
                        'text' => 'text-sky-900',
                        'icon_class' => 'fas fa-box-open',
                        'label' => 'إرجاع منتج',
                        'desc' => 'العميل يطلب إرجاع المنتج واسترداد المبلغ',
                    ],
                };
            @endphp

            <div class="px-4 sm:px-5 py-3.5 {{ $typeConfig['bg'] }} border-b-2">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl {{ $typeConfig['icon_bg'] }} flex items-center justify-center shrink-0">
                        <i class="{{ $typeConfig['icon_class'] }} {{ $typeConfig['icon_color'] }}"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold {{ $typeConfig['text'] }} text-sm sm:text-base">{{ $typeConfig['label'] }}</h2>
                        <p class="text-[11px] {{ $typeConfig['text'] }} opacity-80 mt-0.5">{{ $typeConfig['desc'] }}</p>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 md:p-6 space-y-4 sm:space-y-6">

                {{-- Customer + Order --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-4">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shrink-0">
                                <i class="fas fa-user text-white text-[10px]"></i>
                            </div>
                            <p class="text-[10px] text-slate-500 font-bold">العميل</p>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-sm shrink-0">
                                {{ mb_substr($returnRequest->customer->user->first_name ?? '?', 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $returnRequest->customer->user->full_name ?? '—' }}</p>
                                @if($returnRequest->customer->user->email ?? null)
                                <p class="text-[10px] text-slate-500 truncate mt-0.5" dir="ltr">{{ $returnRequest->customer->user->email }}</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-4">
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center shrink-0">
                                <i class="fas fa-file-invoice text-white text-[10px]"></i>
                            </div>
                            <p class="text-[10px] text-slate-500 font-bold">رقم الطلب الأصلي</p>
                        </div>
                        <a href="{{ route('branch.orders.show', $returnRequest->subOrder) }}"
                           class="inline-flex items-center gap-1.5 font-mono text-sm font-bold text-indigo-600 hover:text-indigo-700 bg-white border border-indigo-200/60 hover:border-indigo-300 px-2.5 py-1.5 rounded-lg transition-all">
                            <i class="fas fa-external-link-alt text-[9px]"></i>
                            <span>{{ $returnRequest->subOrder->sub_order_number }}</span>
                        </a>
                    </div>
                </div>

                {{-- Product + Reason --}}
                <div class="border border-slate-200/70 rounded-xl overflow-hidden">
                    <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200/70 flex items-center gap-2">
                        <i class="fas fa-box text-slate-500 text-xs"></i>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-700">تفاصيل المنتج والطلب</h3>
                    </div>
                    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold mb-1">المنتج</p>
                            <p class="text-sm font-bold text-slate-900">{{ $returnRequest->product->name ?? '—' }}</p>
                            @if($returnRequest->orderItem && $returnRequest->orderItem->variant_details)
                            <p class="text-[10px] text-slate-500 mt-1 leading-relaxed">
                                @foreach($returnRequest->orderItem->variant_details as $k => $v)
                                    {{ $k }}: {{ $v }}@if(!$loop->last) • @endif
                                @endforeach
                            </p>
                            @endif
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold mb-1">الكمية المُرجَعة</p>
                            <p class="text-sm font-bold text-slate-900 tabular-nums">{{ $returnRequest->quantity }} <span class="text-slate-400 font-normal">/ {{ $returnRequest->orderItem->quantity ?? '—' }}</span></p>
                        </div>
                        <div>
                            <p class="text-[10px] text-slate-500 font-bold mb-1">سعر الوحدة</p>
                            <p class="text-sm font-bold text-slate-900 tabular-nums">{{ number_format($returnRequest->orderItem->unit_price ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></p>
                        </div>
                    </div>

                    <div class="border-t border-slate-200/70 p-4">
                        <p class="text-[10px] text-slate-500 font-bold mb-1">سبب الإرجاع</p>
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-sm font-bold text-slate-900">{{ $returnRequest->reason->reason_ar ?? '—' }}</p>
                            @if($returnRequest->reason?->category)
                            <span class="inline-flex items-center px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] font-bold rounded-full">{{ $returnRequest->reason->category }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Description --}}
                @if($returnRequest->description)
                <div>
                    <h3 class="text-sm font-bold text-slate-700 mb-2 flex items-center gap-2">
                        <i class="fas fa-align-right text-slate-400 text-xs"></i>
                        <span>وصف المشكلة من العميل</span>
                    </h3>
                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-4 text-sm text-slate-700 leading-relaxed">{{ $returnRequest->description }}</div>
                </div>
                @endif

                {{-- Images --}}
                @if($returnRequest->images && is_array($returnRequest->images) && count($returnRequest->images) > 0)
                <div>
                    <h3 class="text-sm font-bold text-slate-700 mb-2 flex items-center gap-2">
                        <i class="fas fa-images text-slate-400 text-xs"></i>
                        <span>صور الإثبات</span>
                        <span class="text-[10px] text-slate-500 font-normal bg-slate-100 px-1.5 py-0.5 rounded-full">({{ count($returnRequest->images) }})</span>
                    </h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 sm:gap-3">
                        @foreach($returnRequest->images as $image)
                            @if(is_string($image))
                                @php $src = str_starts_with($image, 'http') ? $image : asset($image); @endphp
                                <a href="{{ $src }}" target="_blank"
                                   class="group relative aspect-square rounded-xl overflow-hidden border-2 border-slate-200/70 hover:border-indigo-400 transition-all">
                                    <img src="{{ $src }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform" alt="صورة إثبات" decoding="async" onerror="this.onerror=null;this.style.display='none';">
                                    <div class="absolute inset-0 bg-slate-900/0 group-hover:bg-slate-900/20 transition-colors flex items-center justify-center">
                                        <i class="fas fa-search-plus text-white text-lg opacity-0 group-hover:opacity-100 transition"></i>
                                    </div>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Refund Info --}}
                @if($returnRequest->request_type !== 'replacement')
                <div class="border border-emerald-200/70 rounded-xl overflow-hidden bg-emerald-50/30">
                    <div class="bg-emerald-100/50 px-4 py-2.5 border-b border-emerald-200/70 flex items-center gap-2">
                        <i class="fas fa-coins text-emerald-600 text-xs"></i>
                        <h3 class="text-xs sm:text-sm font-bold text-emerald-900">تفاصيل الاسترداد المالي</h3>
                    </div>
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-600 font-bold">قيمة المنتج</span>
                            <span class="font-bold tabular-nums">{{ number_format($returnRequest->product_refund ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-600 font-bold">الضريبة</span>
                            <span class="font-bold tabular-nums">{{ number_format($returnRequest->tax_refund ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                        </div>
                        @if(($returnRequest->shipping_refund ?? 0) > 0)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-600 font-bold">الشحن</span>
                            <span class="font-bold tabular-nums">{{ number_format($returnRequest->shipping_refund, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                        </div>
                        @endif

                        @if(($returnRequest->return_shipping_cost ?? 0) > 0)
                        <div class="flex items-center justify-between text-sm text-rose-600">
                            <span class="font-bold">تكلفة شحن الإرجاع ({{ $returnRequest->return_shipping_paid_by }})</span>
                            <span class="font-bold tabular-nums">-{{ number_format($returnRequest->return_shipping_cost, 2) }} ر.س</span>
                        </div>
                        @endif

                        <div class="border-t border-emerald-200/70 pt-3 flex items-center justify-between">
                            <span class="font-bold text-slate-800 text-sm">إجمالي الاسترداد</span>
                            <span class="text-lg font-bold text-emerald-600 tabular-nums">{{ number_format($returnRequest->refund_amount ?? 0, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                        </div>

                        <div class="bg-white border border-emerald-200/60 rounded-lg p-3 mt-3">
                            <p class="text-[10px] text-slate-500 font-bold mb-1">طريقة الاسترداد</p>
                            <p class="text-sm font-bold text-slate-700 flex items-center gap-1.5">
                                @switch($returnRequest->refund_method)
                                    @case('original') <i class="fas fa-credit-card text-sky-500 text-xs"></i> نفس طريقة الدفع الأصلية @break
                                    @case('wallet') <i class="fas fa-wallet text-emerald-500 text-xs"></i> رصيد المحفظة الإلكترونية @break
                                    @case('bank_transfer') <i class="fas fa-university text-violet-500 text-xs"></i> تحويل بنكي @break
                                    @default {{ $returnRequest->refund_method }}
                                @endswitch
                            </p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Replacement Info --}}
                @if($returnRequest->request_type === 'replacement')
                <div class="border-2 border-purple-200/70 rounded-xl overflow-hidden bg-gradient-to-br from-purple-50 to-fuchsia-50/50">
                    <div class="bg-purple-100 px-4 py-2.5 border-b border-purple-200 flex items-center gap-2">
                        <i class="fas fa-exchange-alt text-purple-600 text-xs"></i>
                        <h3 class="text-xs sm:text-sm font-bold text-purple-900">تفاصيل الاستبدال</h3>
                    </div>
                    <div class="p-4">
                        <p class="text-[10px] text-purple-600 font-bold mb-1">المنتج البديل المختار</p>
                        <p class="text-base sm:text-lg font-bold text-purple-900">{{ $returnRequest->replacementVariant->product->name ?? 'غير محدد' }}</p>
                        @if($returnRequest->replacementVariant?->optionValues->isNotEmpty())
                        <p class="text-sm text-purple-700 mt-1 font-bold">{{ $returnRequest->replacementVariant->optionValues->pluck('value')->implode(' / ') }}</p>
                        @endif
                        @if($returnRequest->replacementVariant)
                        <div class="mt-3 inline-flex items-center gap-2 text-sm bg-white border border-purple-200/60 rounded-lg px-3 py-1.5">
                            <span class="text-slate-500 font-bold">السعر:</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ number_format($returnRequest->replacementVariant->price, 2) }} <span class="text-[10px] text-slate-500 font-normal">ر.س</span></span>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Return Shipping --}}
                @if($returnRequest->return_tracking_number || $returnRequest->return_carrier)
                <div class="border border-slate-200/70 rounded-xl overflow-hidden">
                    <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200/70 flex items-center gap-2">
                        <i class="fas fa-truck text-slate-500 text-xs"></i>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-700">معلومات شحن الإرجاع</h3>
                    </div>
                    <div class="p-4 space-y-2">
                        @if($returnRequest->return_tracking_number)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-600 font-bold">رقم التتبع</span>
                            <span class="font-mono font-bold text-slate-900 bg-slate-100 px-2 py-0.5 rounded" dir="ltr">{{ $returnRequest->return_tracking_number }}</span>
                        </div>
                        @endif
                        @if($returnRequest->return_carrier)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-600 font-bold">شركة الشحن</span>
                            <span class="font-bold text-slate-900">{{ $returnRequest->return_carrier }}</span>
                        </div>
                        @endif
                        @if($returnRequest->return_label_url)
                        <div class="pt-2">
                            <a href="{{ $returnRequest->return_label_url }}" target="_blank" class="inline-flex items-center gap-1.5 min-h-[36px] px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs rounded-lg transition">
                                <i class="fas fa-download text-[10px]"></i>
                                <span>تحميل بوليصة الإرجاع</span>
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Settlement Summary ═══ --}}
                @if($returnRequest->request_type === 'replacement'
                    && $returnRequest->status === 'replaced'
                    && $returnRequest->replacementVariant)

                    @php
                        $priceDiff        = (float) ($returnRequest->replacement_price_difference ?? 0);
                        $originalPrice    = (float) $returnRequest->orderItem->unit_price;
                        $replacementPrice = (float) $returnRequest->replacementVariant->price;
                        $quantity         = (int) $returnRequest->quantity;
                        $commissionRate   = (float) ($returnRequest->subOrder->commission_rate ?? 0);

                        $originalCommission    = round($originalPrice    * $quantity * ($commissionRate / 100), 2);
                        $replacementCommission = round($replacementPrice * $quantity * ($commissionRate / 100), 2);
                        $commissionDiff        = round($originalCommission - $replacementCommission, 2);

                        $paymentMethod = $returnRequest->order->payment_method ?? null;
                        $refundMethod  = $returnRequest->refund_method ?? 'original';

                        $isCodSameMethod = $paymentMethod === 'cash_on_delivery'
                            && in_array($refundMethod, ['original', 'same', null, ''], true);

                        $isSkipped = $returnRequest->price_difference_action === 'skipped_cod_same_method';
                    @endphp

                    <div class="relative overflow-hidden bg-gradient-to-br from-violet-50 via-purple-50 to-pink-50 rounded-2xl border-2 border-purple-200/70 shadow-sm">

                        <div class="relative p-4 sm:p-5 bg-gradient-to-l from-purple-600 via-violet-600 to-pink-600 text-white">
                            <div class="absolute -top-12 -end-12 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
                            <div class="relative flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center shrink-0">
                                    <i class="fas fa-coins text-white"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-sm sm:text-base">التسوية المالية للاستبدال</h3>
                                    <p class="text-[11px] text-white/80 mt-0.5">تفاصيل الفروق المالية المطبَّقة</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 sm:p-5 space-y-4">

                            {{-- Products Comparison --}}
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-center">
                                <div class="bg-white rounded-xl p-4 border border-slate-200/70">
                                    <p class="text-[10px] text-slate-500 font-bold mb-1">المنتج المرتجع</p>
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $returnRequest->product->name }}</p>
                                    <p class="text-lg font-bold text-slate-900 tabular-nums mt-2">{{ number_format($originalPrice, 2) }}</p>
                                    <p class="text-[10px] text-slate-500 tabular-nums">× {{ $quantity }} = {{ number_format($originalPrice * $quantity, 2) }} ر.س</p>
                                </div>

                                <div class="flex items-center justify-center">
                                    <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center">
                                        <i class="fas fa-exchange-alt text-purple-600"></i>
                                    </div>
                                </div>

                                <div class="bg-white rounded-xl p-4 border-2 border-purple-300/70">
                                    <p class="text-[10px] text-purple-600 font-bold mb-1">البديل</p>
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $returnRequest->replacementVariant->product->name }}</p>
                                    <p class="text-lg font-bold text-purple-600 tabular-nums mt-2">{{ number_format($replacementPrice, 2) }}</p>
                                    <p class="text-[10px] text-slate-500 tabular-nums">× {{ $quantity }} = {{ number_format($replacementPrice * $quantity, 2) }} ر.س</p>
                                </div>
                            </div>

                            {{-- Price Difference --}}
                            <div class="border-t border-purple-200/70 pt-4">
                                <h4 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fas fa-money-bill-wave text-emerald-500 text-xs"></i> تسوية فرق السعر</h4>

                                @if($isSkipped || $isCodSameMethod)
                                    <div class="flex items-center justify-between gap-3 p-4 bg-slate-50 border border-slate-200/70 rounded-xl">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center shrink-0"><i class="fas fa-check text-slate-500 text-sm"></i></div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-slate-700">لا يوجد دفع مطلوب</p>
                                                <p class="text-[10px] text-slate-500 mt-0.5">دفع عند الاستلام (COD) — الدفع لم يمر بالنظام</p>
                                            </div>
                                        </div>
                                        <p class="text-sm font-bold text-slate-500 tabular-nums shrink-0">0.00 ر.س</p>
                                    </div>

                                    @if(abs($priceDiff) > 0.01)
                                    <div class="mt-3 p-3 bg-sky-50 border border-sky-200/60 rounded-xl flex items-start gap-2">
                                        <i class="fas fa-info-circle text-sky-600 text-[10px] mt-0.5 shrink-0"></i>
                                        <p class="text-[11px] text-sky-800 leading-relaxed">
                                            <strong>الفرق المُحسوب:</strong> {{ number_format(abs($priceDiff), 2) }} ر.س — <span class="font-bold">لن يُطبَّق</span> لأن الدفع عند الاستلام.
                                        </p>
                                    </div>
                                    @endif

                                @elseif(abs($priceDiff) < 0.01)
                                    <div class="flex items-center justify-between gap-3 p-3.5 bg-slate-50 border border-slate-200/70 rounded-xl">
                                        <span class="text-sm text-slate-600 font-bold">لا يوجد فرق سعر</span>
                                        <span class="text-sm font-bold text-slate-700 tabular-nums">0.00 ر.س</span>
                                    </div>

                                @elseif($priceDiff > 0)
                                    <div class="flex items-center justify-between gap-3 p-4 bg-emerald-50 border border-emerald-200/70 rounded-xl">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center shrink-0"><i class="fas fa-arrow-down text-emerald-600 text-sm"></i></div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-emerald-900">استلمت فرق السعر من العميل</p>
                                                <p class="text-[10px] text-emerald-700 mt-0.5">أُضيف إلى محفظتك</p>
                                            </div>
                                        </div>
                                        <p class="text-base font-bold text-emerald-600 tabular-nums shrink-0">+{{ number_format($priceDiff, 2) }} ر.س</p>
                                    </div>

                                @else
                                    <div class="flex items-center justify-between gap-3 p-4 bg-amber-50 border border-amber-200/70 rounded-xl">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center shrink-0"><i class="fas fa-arrow-up text-amber-600 text-sm"></i></div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-amber-900">دفعت فرق السعر للعميل</p>
                                                <p class="text-[10px] text-amber-700 mt-0.5">خُصم من محفظتك</p>
                                            </div>
                                        </div>
                                        <p class="text-base font-bold text-amber-600 tabular-nums shrink-0">-{{ number_format(abs($priceDiff), 2) }} ر.س</p>
                                    </div>
                                @endif
                            </div>

                            {{-- Commission Difference --}}
                            @if(abs($commissionDiff) > 0.01 && $commissionRate > 0)
                            <div class="border-t border-purple-200/70 pt-4">
                                <h4 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fas fa-briefcase text-violet-500 text-xs"></i> تسوية عمولة المنصة</h4>

                                <div class="bg-white/70 border border-slate-200/60 rounded-xl p-3.5 space-y-2 mb-3">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="text-slate-600 font-bold">عمولة المنتج الأصلي ({{ $commissionRate }}%)</span>
                                        <span class="font-bold tabular-nums">{{ number_format($originalCommission, 2) }} ر.س</span>
                                    </div>
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="text-slate-600 font-bold">عمولة البديل ({{ $commissionRate }}%)</span>
                                        <span class="font-bold tabular-nums">{{ number_format($replacementCommission, 2) }} ر.س</span>
                                    </div>
                                </div>

                                @if($commissionDiff > 0)
                                <div class="flex items-center justify-between gap-3 p-4 bg-emerald-50 border border-emerald-200/70 rounded-xl">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center shrink-0"><i class="fas fa-check-circle text-emerald-600 text-sm"></i></div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-emerald-900">استردت فرق العمولة</p>
                                            <p class="text-[10px] text-emerald-700 mt-0.5">أعادته المنصة إلى محفظتك</p>
                                        </div>
                                    </div>
                                    <p class="text-base font-bold text-emerald-600 tabular-nums shrink-0">+{{ number_format($commissionDiff, 2) }} ر.س</p>
                                </div>
                                @else
                                <div class="flex items-center justify-between gap-3 p-4 bg-rose-50 border border-rose-200/70 rounded-xl">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center shrink-0"><i class="fas fa-arrow-up text-rose-600 text-sm"></i></div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-rose-900">دفعت فرق العمولة</p>
                                            <p class="text-[10px] text-rose-700 mt-0.5">خصمته المنصة من محفظتك</p>
                                        </div>
                                    </div>
                                    <p class="text-base font-bold text-rose-600 tabular-nums shrink-0">-{{ number_format(abs($commissionDiff), 2) }} ر.س</p>
                                </div>
                                @endif
                            </div>
                            @endif

                            {{-- Wallet Transactions --}}
                            @if(isset($walletTransactions) && $walletTransactions->isNotEmpty())
                            <div class="border-t border-purple-200/70 pt-4">
                                <h4 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2"><i class="fas fa-list-ul text-slate-500 text-xs"></i> الحركات المالية</h4>
                                <div class="space-y-2">
                                    @foreach($walletTransactions as $tx)
                                        @php
                                            $isBranch = $tx->wallet->user_id === auth()->id();
                                            $isCredit = $tx->amount > 0;
                                        @endphp
                                        <div class="flex items-center justify-between gap-2 p-3 bg-white rounded-xl border border-slate-200/70">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <div @class(['w-8 h-8 rounded-lg flex items-center justify-center shrink-0', 'bg-emerald-100' => $isCredit, 'bg-rose-100' => !$isCredit])>
                                                    <i @class(['fas text-[10px]', 'fa-arrow-down text-emerald-600' => $isCredit, 'fa-arrow-up text-rose-600' => !$isCredit])></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="text-[11px] sm:text-sm font-bold text-slate-700 truncate">{{ $tx->description }}</p>
                                                    <p class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                                        @if($isBranch)
                                                        <span class="inline-flex items-center gap-1 text-indigo-600 font-bold"><i class="fas fa-user text-[8px]"></i> محفظتك</span>
                                                        @else
                                                        <span>{{ $tx->wallet->user->full_name ?? 'طرف آخر' }}</span>
                                                        @endif
                                                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                                        <span>{{ $tx->created_at->locale('ar')->diffForHumans() }}</span>
                                                    </p>
                                                </div>
                                            </div>
                                            <p @class(['text-xs sm:text-sm font-bold tabular-nums shrink-0', 'text-emerald-600' => $isCredit, 'text-rose-600' => !$isCredit])>
                                                {{ $isCredit ? '+' : '' }}{{ number_format($tx->amount, 2) }} ر.س
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Branch Decision --}}
                @if($returnRequest->branch_decision && $returnRequest->branch_decision !== 'pending')
                <div @class([
                    'p-4 rounded-xl border',
                    'bg-emerald-50 border-emerald-200/70' => $returnRequest->branch_decision === 'approved',
                    'bg-rose-50 border-rose-200/70' => $returnRequest->branch_decision !== 'approved',
                ])>
                    <div class="flex items-start gap-3">
                        <div @class([
                            'w-9 h-9 rounded-lg flex items-center justify-center shrink-0',
                            'bg-emerald-100' => $returnRequest->branch_decision === 'approved',
                            'bg-rose-100' => $returnRequest->branch_decision !== 'approved',
                        ])>
                            @if($returnRequest->branch_decision === 'approved')
                            <i class="fas fa-check text-emerald-600 text-sm"></i>
                            @else
                            <i class="fas fa-times text-rose-600 text-sm"></i>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <p @class([
                                'font-bold text-sm',
                                'text-emerald-800' => $returnRequest->branch_decision === 'approved',
                                'text-rose-800' => $returnRequest->branch_decision !== 'approved',
                            ])>{{ $returnRequest->branch_decision === 'approved' ? 'قرار الفرع: موافقة' : 'قرار الفرع: رفض' }}</p>
                            @if($returnRequest->branch_decision_at)
                            <p class="text-[10px] text-slate-500 mt-0.5 tabular-nums">{{ $returnRequest->branch_decision_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</p>
                            @endif
                            @if($returnRequest->branch_decision_reason)
                            <p class="text-sm text-slate-700 mt-2 leading-relaxed"><strong>السبب:</strong> {{ $returnRequest->branch_decision_reason }}</p>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                {{-- Inspection Form --}}
                @include('branch.returns.partials.inspection-form')

                {{-- Actions --}}
                @if(!in_array($returnRequest->status, ['inspecting', 'item_received']))
                    @include('branch.returns.partials.actions')
                @endif
            </div>
        </div>

        {{-- ═══ Timeline ═══ --}}
        @if($returnRequest->activities && $returnRequest->activities->count() > 0)
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700 shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0"><i class="fas fa-history text-white text-[10px]"></i></div>
                <h2 class="font-bold text-slate-900 text-sm sm:text-base">سجل النشاط</h2>
            </div>

            <div class="p-4 sm:p-5">
                <div class="relative">
                    <div class="absolute top-2 bottom-2 end-4 w-0.5 bg-slate-200"></div>
                    <div class="space-y-4">
                        @foreach($returnRequest->activities->sortByDesc('created_at') as $activity)
                            @php
                                $config = match($activity->action) {
                                    'created'           => ['icon' => 'fa-plus', 'color' => 'text-sky-600', 'bg' => 'bg-sky-100', 'label' => 'إنشاء الطلب'],
                                    'branch_approved'   => ['icon' => 'fa-check-circle', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'label' => 'موافقة الفرع'],
                                    'branch_rejected'   => ['icon' => 'fa-times-circle', 'color' => 'text-rose-600', 'bg' => 'bg-rose-100', 'label' => 'رفض الفرع'],
                                    'customer_shipped'  => ['icon' => 'fa-truck', 'color' => 'text-indigo-600', 'bg' => 'bg-indigo-100', 'label' => 'شحن المنتج'],
                                    'branch_received'   => ['icon' => 'fa-box', 'color' => 'text-violet-600', 'bg' => 'bg-violet-100', 'label' => 'استلام الفرع'],
                                    'inspection_failed' => ['icon' => 'fa-exclamation-triangle', 'color' => 'text-rose-600', 'bg' => 'bg-rose-100', 'label' => 'فشل الفحص'],
                                    'refunded'          => ['icon' => 'fa-coins', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'label' => 'تم الاسترداد'],
                                    'replaced'          => ['icon' => 'fa-exchange-alt', 'color' => 'text-violet-600', 'bg' => 'bg-violet-100', 'label' => 'تم الاستبدال'],
                                    'cancelled'         => ['icon' => 'fa-ban', 'color' => 'text-slate-600', 'bg' => 'bg-slate-100', 'label' => 'إلغاء الطلب'],
                                    'escalated'         => ['icon' => 'fa-arrow-up', 'color' => 'text-orange-600', 'bg' => 'bg-orange-100', 'label' => 'تصعيد للمشرف'],
                                    'admin_approved'    => ['icon' => 'fa-check', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-100', 'label' => 'موافقة المشرف'],
                                    'admin_rejected'    => ['icon' => 'fa-times', 'color' => 'text-rose-600', 'bg' => 'bg-rose-100', 'label' => 'رفض المشرف'],
                                    'auto_cancelled'    => ['icon' => 'fa-clock', 'color' => 'text-slate-500', 'bg' => 'bg-slate-100', 'label' => 'إلغاء تلقائي'],
                                    default             => ['icon' => 'fa-circle', 'color' => 'text-slate-600', 'bg' => 'bg-slate-100', 'label' => $activity->action],
                                };
                            @endphp

                            <div class="relative flex items-start gap-3">
                                <div class="w-9 h-9 rounded-full {{ $config['bg'] }} flex items-center justify-center flex-shrink-0 z-10 ring-4 ring-white shadow-sm">
                                    <i class="fas {{ $config['icon'] }} {{ $config['color'] }} text-[10px]"></i>
                                </div>
                                <div class="flex-1 bg-slate-50 border border-slate-200/60 rounded-xl p-3 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap mb-1">
                                        <span class="font-bold text-xs sm:text-sm text-slate-800">{{ $config['label'] }}</span>
                                        <span class="text-[10px] text-slate-400 tabular-nums">{{ $activity->created_at->locale('ar')->translatedFormat('d M Y، h:i A') }}</span>
                                    </div>
                                    @if($activity->comment)
                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $activity->comment }}</p>
                                    @endif
                                    @if($activity->user)
                                    <p class="text-[10px] text-slate-500 mt-1.5 inline-flex items-center gap-1"><i class="fas fa-user-circle text-[9px]"></i> بواسطة: {{ $activity->user->full_name ?? 'النظام' }}</p>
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