@extends('layouts.app')

@section('title', 'طلب إرجاع — ' . $orderItem->product_name)

@section('content')
@php
    $isCod = ($order->payment_method === 'cash_on_delivery');

    $initialForm = [
        'reasonId'              => old('return_reason_id', ''),
        'description'           => old('description', ''),
        'quantity'              => (int) old('quantity', 1),
        'requestType'           => old('request_type', 'return'),
        'refundMethod'          => old('refund_method', $isCod ? 'wallet' : 'original'),
        'replacementVariantId'  => old('replacement_variant_id', ''),
        'maxDays'               => 15,
        'requiresImages'        => false,
        'imagesCount'           => 0,
    ];
@endphp

<div class="bg-slate-50/70 min-h-screen"
     x-data="returnForm({{ json_encode($initialForm) }}, {{ $isCod ? 'true' : 'false' }}, '{{ $order->payment_method ?? '' }}', {{ (float) $orderItem->unit_price }})"
     x-init="init()"
     x-cloak>

    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Hero --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative">
                {{-- Back link --}}
                <a href="{{ route('customer.returns.index') }}"
                   class="inline-flex items-center gap-1.5 text-[10px] sm:text-xs text-indigo-200 hover:text-white mb-3 sm:mb-4 transition-colors">
                    <i class="fas fa-arrow-right rtl:rotate-180 text-[9px]"></i>
                    العودة لطلبات الإرجاع
                </a>

                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-undo-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">طلب إرجاع</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 truncate">
                            <span class="font-bold text-white">{{ $orderItem->product_name }}</span>
                            <span class="mx-1.5 opacity-50">•</span>
                            <span class="font-mono">#{{ $order->order_number }}</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Progress Stepper --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 p-4 sm:p-5 shadow-sm">
            <div class="flex items-center justify-between">
                {{-- Step 1 --}}
                <div class="flex flex-col items-center flex-1">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-300 shadow-md"
                         :class="form.reasonId ? 'bg-emerald-500 text-white shadow-emerald-500/30' : 'bg-slate-100 text-slate-400 shadow-transparent'">
                        <template x-if="form.reasonId">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                        </template>
                        <template x-if="!form.reasonId">
                            <span>1</span>
                        </template>
                    </div>
                    <span class="text-[10px] sm:text-xs mt-2 text-center font-bold"
                          :class="form.reasonId ? 'text-emerald-600' : 'text-slate-500'">
                        السبب
                    </span>
                </div>

                <div class="flex-1 h-1 mx-1.5 sm:mx-2 rounded-full transition-all duration-300"
                     :class="form.reasonId ? 'bg-emerald-500' : 'bg-slate-200'"></div>

                {{-- Step 2 --}}
                <div class="flex flex-col items-center flex-1">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-300 shadow-md"
                         :class="form.description.length >= 50 ? 'bg-emerald-500 text-white shadow-emerald-500/30' : 'bg-slate-100 text-slate-400 shadow-transparent'">
                        <template x-if="form.description.length >= 50">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                        </template>
                        <template x-if="form.description.length < 50">
                            <span>2</span>
                        </template>
                    </div>
                    <span class="text-[10px] sm:text-xs mt-2 text-center font-bold"
                          :class="form.description.length >= 50 ? 'text-emerald-600' : 'text-slate-500'">
                        التفاصيل
                    </span>
                </div>

                <div class="flex-1 h-1 mx-1.5 sm:mx-2 rounded-full transition-all duration-300"
                     :class="form.description.length >= 50 ? 'bg-emerald-500' : 'bg-slate-200'"></div>

                {{-- Step 3 --}}
                <div class="flex flex-col items-center flex-1">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-300 shadow-md"
                         :class="isFormValid ? 'bg-emerald-500 text-white shadow-emerald-500/30' : 'bg-slate-100 text-slate-400 shadow-transparent'">
                        <template x-if="isFormValid">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>
                        </template>
                        <template x-if="!isFormValid">
                            <span>3</span>
                        </template>
                    </div>
                    <span class="text-[10px] sm:text-xs mt-2 text-center font-bold"
                          :class="isFormValid ? 'text-emerald-600' : 'text-slate-500'">
                        الإجراء
                    </span>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Product Summary --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 p-4 sm:p-5 shadow-sm flex items-center gap-3 sm:gap-4">
            @if($orderItem->product_image)
                <img src="{{ $orderItem->product_image }}"
                     alt="{{ $orderItem->product_name }}"
                     class="w-16 h-16 sm:w-20 sm:h-20 object-cover rounded-xl border border-slate-200/70 shrink-0">
            @else
                <div class="w-16 h-16 sm:w-20 sm:h-20 bg-gradient-to-br from-slate-100 to-slate-200 rounded-xl flex items-center justify-center shrink-0">
                    <i class="fas fa-image text-slate-400 text-2xl"></i>
                </div>
            @endif

            <div class="flex-1 min-w-0">
                <h3 class="font-bold text-slate-900 text-sm sm:text-base truncate">{{ $orderItem->product_name }}</h3>
                <div class="flex items-center gap-2 sm:gap-3 mt-1 text-[10px] sm:text-sm flex-wrap">
                    <span class="text-slate-600">الكمية: <span class="font-bold tabular-nums">{{ $orderItem->quantity }}</span></span>
                    <span class="text-slate-300">•</span>
                    <span class="font-bold text-slate-900 tabular-nums">{{ number_format($orderItem->unit_price, 2) }} ر.س</span>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- COD Notice --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div x-show="isCod"
             x-transition
             class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-cyan-50 to-blue-50 border border-cyan-200/60 p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 shadow-md shadow-cyan-500/30 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-info text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-cyan-900 text-xs sm:text-sm">تنبيه: طلبك من نوع "الدفع عند الاستلام"</p>
                    <ul class="text-cyan-700 mt-1.5 space-y-1 text-[10px] sm:text-xs">
                        <li>• <strong>"نفس طريقة الدفع":</strong> لن يتم تحويل أي مبلغ — يُسجَّل الإرجاع فقط.</li>
                        <li>• <strong>"رصيد المحفظة" أو "تحويل بنكي":</strong> يُسترد المبلغ بشكل فعلي.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- Form --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <form x-ref="returnForm"
              action="{{ route('customer.returns.store', [$order, $orderItem]) }}"
              method="POST"
              enctype="multipart/form-data"
              class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 p-4 sm:p-6 space-y-5 sm:space-y-6 shadow-sm">
            @csrf

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 1) Reason --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div>
                <label for="return_reason_id" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">
                    سبب الإرجاع <span class="text-rose-500">*</span>
                </label>
                <select name="return_reason_id"
                        id="return_reason_id"
                        x-model="form.reasonId"
                        @change="onReasonChange"
                        class="w-full min-h-[48px] border-2 rounded-xl px-4 py-3 text-sm bg-slate-50 text-slate-900 transition-all outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white
                               {{ $errors->has('return_reason_id') ? 'border-rose-300' : 'border-slate-200' }}"
                        required>
                    <option value="">— اختر سبباً —</option>
                    @foreach($reasons as $reason)
                        <option value="{{ $reason->id }}"
                                data-requires-images="{{ $reason->requires_images ? 'true' : 'false' }}"
                                data-max-days="{{ $reason->max_days_from_delivery ?? 15 }}">
                            {{ $reason->reason_ar }}
                        </option>
                    @endforeach
                </select>

                <div class="flex items-center justify-between mt-1.5">
                    <p class="text-[10px] sm:text-xs text-slate-500">
                        فترة الإرجاع المسموحة:
                        <span class="font-bold text-slate-700 tabular-nums" x-text="form.maxDays">15</span> يوماً من التسليم
                    </p>
                    <span x-show="form.reasonId" class="text-[10px] sm:text-xs text-emerald-600 font-bold inline-flex items-center gap-1">
                        <i class="fas fa-check-circle text-[9px]"></i>
                        تم الاختيار
                    </span>
                </div>
                @error('return_reason_id')
                    <p class="text-rose-500 text-xs mt-1.5 flex items-center gap-1">
                        <i class="fas fa-exclamation-circle text-[10px]"></i>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 2) Description --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div>
                <label for="description" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">
                    وصف المشكلة <span class="text-rose-500">*</span>
                    <span class="text-[10px] text-slate-500 font-medium">(50 حرفاً على الأقل)</span>
                </label>
                <textarea name="description"
                          id="description"
                          rows="4"
                          x-model="form.description"
                          class="w-full border-2 rounded-xl px-4 py-3 text-sm bg-slate-50 text-slate-900 placeholder:text-slate-400 transition-all outline-none resize-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white
                                 {{ $errors->has('description') ? 'border-rose-300' : 'border-slate-200' }}"
                          placeholder="اشرح المشكلة بالتفصيل، مثل: متى ظهرت؟ هل هناك عيوب ظاهرة؟ هل جرّبت حلاً؟"
                          required>{{ old('description') }}</textarea>

                <div class="flex items-center justify-between mt-1.5">
                    <p class="text-[10px] sm:text-xs transition-colors"
                       :class="form.description.length >= 50 ? 'text-emerald-600 font-bold' : 'text-slate-500'">
                        <span x-text="form.description.length" class="tabular-nums"></span> / 50 حرفاً
                        <span x-show="form.description.length >= 50" class="font-bold">✓</span>
                    </p>
                    <p class="text-[10px] sm:text-xs text-slate-500"
                       x-show="form.description.length > 0 && form.description.length < 50"
                       x-text="'يتبقى ' + (50 - form.description.length) + ' حرفاً'"></p>
                </div>
                @error('description')
                    <p class="text-rose-500 text-xs mt-1.5 flex items-center gap-1">
                        <i class="fas fa-exclamation-circle text-[10px]"></i>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 3) Quantity & Type --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div>
                    <label for="quantity" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">
                        الكمية المطلوب إرجاعها
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="form.quantity = Math.max(1, form.quantity - 1)"
                                :disabled="form.quantity <= 1"
                                class="w-11 h-11 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center transition font-bold text-slate-700 shrink-0"
                                aria-label="تقليل الكمية">
                            <i class="fas fa-minus text-xs"></i>
                        </button>

                        <input type="number"
                               name="quantity"
                               id="quantity"
                               x-model.number="form.quantity"
                               min="1"
                               max="{{ $orderItem->quantity }}"
                               dir="ltr"
                               class="flex-1 min-h-[48px] text-center border-2 border-slate-200 rounded-xl px-4 py-3 bg-slate-50 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none font-bold text-base sm:text-lg tabular-nums transition-all">

                        <button type="button"
                                @click="form.quantity = Math.min({{ $orderItem->quantity }}, form.quantity + 1)"
                                :disabled="form.quantity >= {{ $orderItem->quantity }}"
                                class="w-11 h-11 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center transition font-bold text-slate-700 shrink-0"
                                aria-label="زيادة الكمية">
                            <i class="fas fa-plus text-xs"></i>
                        </button>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-500 mt-1.5">
                        الحد الأقصى المتاح: <strong class="tabular-nums">{{ $orderItem->quantity }}</strong>
                    </p>
                </div>

                <div>
                    <label for="request_type" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">
                        نوع الطلب
                    </label>
                    <select name="request_type"
                            id="request_type"
                            x-model="form.requestType"
                            @change="onRequestTypeChange"
                            class="w-full min-h-[48px] border-2 border-slate-200 rounded-xl px-4 py-3 bg-slate-50 text-sm text-slate-900 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 focus:bg-white outline-none transition-all">
                        <option value="return">↩️ إرجاع واسترداد</option>
                        <option value="replacement" {{ $availableReplacements->isEmpty() ? 'disabled' : '' }}>
                            🔄 استبدال بمنتج آخر
                            @if($availableReplacements->isEmpty())
                                (غير متاح)
                            @endif
                        </option>
                        <option value="refund_only">💰 استرداد فقط</option>
                    </select>
                    <p class="text-[10px] sm:text-xs text-slate-500 mt-1.5 leading-relaxed">
                        <span x-show="form.requestType === 'return'">سيُسترد المبلغ بعد استلام المنتج</span>
                        <span x-show="form.requestType === 'replacement'">سيُستبدل بمنتج آخر من نفس الفرع</span>
                        <span x-show="form.requestType === 'refund_only'">سيُسترد المبلغ بدون إرجاع المنتج</span>
                    </p>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════ --}}
            {{-- 3.1) Replacement Selection --}}
            {{-- ═══════════════════════════════════════════════════════════ --}}
            <div x-show="form.requestType === 'replacement'"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-violet-50 to-purple-50 border-2 border-violet-200/60 p-4 sm:p-5 space-y-4 sm:space-y-5">

                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 shadow-md shadow-violet-500/30 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-exchange-alt text-white text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm sm:text-base">اختر المنتج البديل</h3>
                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                            سيُرسَل المنتج البديل بعد استلام المنتج الأصلي وفحصه.
                        </p>
                    </div>
                </div>

                <div>
                    <label for="replacement_variant_id" class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">
                        المنتج البديل <span class="text-rose-500">*</span>
                    </label>
                    <select name="replacement_variant_id"
                            id="replacement_variant_id"
                            x-model="form.replacementVariantId"
                            :required="form.requestType === 'replacement'"
                            :disabled="availableReplacements.length === 0"
                            class="w-full min-h-[48px] border-2 border-slate-200 rounded-xl px-4 py-3 bg-white text-sm text-slate-900 focus:border-violet-400 focus:ring-4 focus:ring-violet-500/10 outline-none transition-all disabled:opacity-60 disabled:cursor-not-allowed">
                        <option value="">— اختر البديل —</option>
                        @forelse($availableReplacements as $replacement)
                            <option value="{{ $replacement->id }}"
                                    data-price="{{ $replacement->price }}"
                                    data-name="{{ $replacement->product->name }}"
                                    data-available="{{ $replacement->quantity }}">
                                {{ $replacement->product->name }}
                                @if($replacement->optionValues->isNotEmpty())
                                    — {{ $replacement->optionValues->pluck('value')->implode(' / ') }}
                                @endif
                                ({{ number_format($replacement->price, 2) }} ر.س)
                            </option>
                        @empty
                            <option value="" disabled>لا توجد منتجات بديلة متاحة</option>
                        @endforelse
                    </select>

                    @if($availableReplacements->isEmpty())
                        <div class="mt-3 flex items-start gap-2 text-xs sm:text-sm text-amber-700 bg-amber-50 p-3 rounded-xl border border-amber-200/60">
                            <i class="fas fa-exclamation-triangle flex-shrink-0 mt-0.5 text-amber-500"></i>
                            <div>
                                <p class="font-bold">لا توجد منتجات بديلة متاحة حالياً</p>
                                <p class="text-[10px] sm:text-xs mt-1">من فضلك اختر "إرجاع واسترداد" بدلاً من الاستبدال.</p>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Price Difference Alerts --}}
                <div x-show="form.replacementVariantId && priceDifference !== 0"
                     x-transition
                     :class="priceDifference > 0
                        ? 'bg-amber-100 border-amber-300 text-amber-900'
                        : 'bg-emerald-100 border-emerald-300 text-emerald-900'"
                     class="rounded-xl p-3 sm:p-4 border-2">
                    <div class="flex items-start gap-3">
                        <template x-if="priceDifference > 0">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-exclamation-triangle text-lg flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="font-bold text-sm">يجب دفع فرق السعر</p>
                                    <p class="text-xs sm:text-sm mt-0.5">
                                        المنتج البديل أغلى بـ <span class="font-bold tabular-nums" x-text="priceDifference.toFixed(2)"></span> ر.س
                                    </p>
                                    <p class="text-[10px] sm:text-xs mt-1 opacity-80">سيُخصَم من محفظتك بعد الموافقة.</p>
                                </div>
                            </div>
                        </template>
                        <template x-if="priceDifference < 0">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-check-circle text-lg flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="font-bold text-sm">سيُسترد لك فرق السعر</p>
                                    <p class="text-xs sm:text-sm mt-0.5">
                                        المنتج البديل أرخص بـ <span class="font-bold tabular-nums" x-text="Math.abs(priceDifference).toFixed(2)"></span> ر.س
                                    </p>
                                    <p class="text-[10px] sm:text-xs mt-1 opacity-80">سيُضاف إلى محفظتك بعد الموافقة.</p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Same Price --}}
                <div x-show="form.replacementVariantId && priceDifference === 0"
                     class="bg-emerald-50 border border-emerald-200/60 rounded-xl p-3 flex items-center gap-2 text-xs sm:text-sm text-emerald-800">
                    <i class="fas fa-check-circle"></i>
                    <span class="font-bold">✅ لا يوجد فرق سعر — استبدال مباشر</span>
                </div>

                {{-- COD Notice --}}
                <div x-show="isCod && form.replacementVariantId && priceDifference !== 0"
                     class="bg-cyan-50 border border-cyan-200/60 rounded-xl p-3 flex items-start gap-2">
                    <i class="fas fa-info-circle text-cyan-600 flex-shrink-0 mt-0.5 text-sm"></i>
                    <p class="text-[10px] sm:text-xs text-cyan-700 leading-relaxed">
                        <strong>ملاحظة:</strong> طلبك دفع عند الاستلام — لن يتم تحويل فرق السعر فعلياً،
                        لكن سيُسجَّل في النظام وسيتم تسوية عمولة المنصة تلقائياً.
                    </p>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 4) Refund Method --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div x-show="form.requestType !== 'replacement'"
                 x-transition
                 class="space-y-3">
                <label class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">
                    طريقة استرداد المبلغ <span class="text-rose-500">*</span>
                </label>

                <div class="space-y-2">

                    {{-- Option 1: Original --}}
                    <label class="flex items-start gap-3 p-3 sm:p-4 border-2 rounded-xl cursor-pointer transition-all min-h-[56px]"
                           :class="form.refundMethod === 'original'
                                   ? 'border-indigo-400 bg-indigo-50/50 shadow-sm'
                                   : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="refund_method" value="original"
                               x-model="form.refundMethod"
                               class="mt-1 w-4 h-4 text-indigo-600 accent-indigo-600 focus:ring-indigo-500">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-900 text-xs sm:text-sm">نفس طريقة الدفع</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full"
                                      :class="originalMethodInfo.badgeClass">
                                    <span x-text="originalMethodInfo.icon"></span>
                                    <span x-text="originalMethodInfo.label"></span>
                                </span>
                            </div>
                            <p class="text-[10px] sm:text-xs text-slate-600 mt-1" x-text="originalMethodInfo.hint"></p>

                            <div x-show="isCod"
                                 class="mt-2 flex items-start gap-2 text-[10px] sm:text-xs text-amber-700 bg-amber-50 p-2 rounded-lg">
                                <i class="fas fa-exclamation-triangle flex-shrink-0 mt-0.5"></i>
                                <span><strong>تنبيه:</strong> لن يتم تحويل أي مبلغ — سيُسجَّل الإرجاع فقط.</span>
                            </div>
                        </div>
                    </label>

                    {{-- Option 2: Wallet --}}
                    <label class="flex items-start gap-3 p-3 sm:p-4 border-2 rounded-xl cursor-pointer transition-all min-h-[56px]"
                           :class="form.refundMethod === 'wallet'
                                   ? 'border-emerald-400 bg-emerald-50/50 shadow-sm'
                                   : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="refund_method" value="wallet"
                               x-model="form.refundMethod"
                               class="mt-1 w-4 h-4 text-emerald-600 accent-emerald-600 focus:ring-emerald-500">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-900 text-xs sm:text-sm">رصيد المحفظة</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-emerald-100 text-emerald-700">
                                    ⚡ فوري
                                </span>
                            </div>
                            <p class="text-[10px] sm:text-xs text-slate-600 mt-1">يُضاف المبلغ لمحفظتك مباشرةً بعد الموافقة.</p>
                        </div>
                    </label>

                    {{-- Option 3: Bank --}}
                    <label class="flex items-start gap-3 p-3 sm:p-4 border-2 rounded-xl cursor-pointer transition-all min-h-[56px]"
                           :class="form.refundMethod === 'bank_transfer'
                                   ? 'border-slate-400 bg-slate-50 shadow-sm'
                                   : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="refund_method" value="bank_transfer"
                               x-model="form.refundMethod"
                               class="mt-1 w-4 h-4 text-slate-600 accent-slate-600 focus:ring-slate-500">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-slate-900 text-xs sm:text-sm">تحويل بنكي</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] sm:text-xs font-bold rounded-full bg-slate-100 text-slate-700">
                                    ⏱ 3-5 أيام
                                </span>
                            </div>
                            <p class="text-[10px] sm:text-xs text-slate-600 mt-1">تحويل بعد المراجعة الإدارية.</p>
                        </div>
                    </label>

                </div>

                @error('refund_method')
                    <p class="text-rose-500 text-xs mt-2 flex items-center gap-1">
                        <i class="fas fa-exclamation-circle text-[10px]"></i>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 5) Images (Conditional) --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div x-show="form.requiresImages"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-3">
                <label class="block text-xs sm:text-sm font-bold mb-2 text-slate-700">
                    صور الإثبات
                    <span class="text-rose-500 text-[10px]">* مطلوبة لهذا السبب</span>
                </label>

                <label class="block cursor-pointer">
                    <input type="file"
                           name="images[]"
                           multiple
                           accept="image/jpeg,image/png,image/webp"
                           @change="onImagesChange"
                           class="sr-only">

                    <div class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center hover:border-indigo-400 hover:bg-indigo-50/30 transition-all">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center">
                            <i class="fas fa-cloud-upload-alt text-white"></i>
                        </div>
                        <p class="text-xs sm:text-sm font-bold text-slate-700 mb-1">
                            اضغط لاختيار الصور
                        </p>
                        <p class="text-[10px] sm:text-xs text-slate-500">
                            JPG، PNG، WebP — الحد الأقصى 5 صور، 5MB لكل صورة
                        </p>
                    </div>
                </label>

                <p class="text-[10px] sm:text-xs text-slate-500 text-center font-bold tabular-nums">
                    <span x-text="form.imagesCount"></span> / 5 صور
                </p>
            </div>

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 6) Validation Errors --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div x-show="showErrors && validationErrors.length > 0"
                 x-transition
                 x-ref="errorBox"
                 class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
                <div class="relative flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs sm:text-sm font-bold text-rose-900 mb-2">يرجى إكمال البيانات التالية:</p>
                        <ul class="text-[10px] sm:text-sm text-rose-700 space-y-1 list-disc list-inside">
                            <template x-for="error in validationErrors" :key="error">
                                <li x-text="error"></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 7) Action Summary --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div x-show="showSummary"
                 x-transition
                 class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-indigo-50 to-purple-50 border border-indigo-200/60 p-4">
                <div class="relative flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-file-alt text-white text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs sm:text-sm font-bold text-slate-900 mb-1">ملخص الإجراء</h4>
                        <p class="text-[10px] sm:text-sm text-slate-700 leading-relaxed" x-text="summaryText"></p>
                    </div>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════ --}}
            {{-- 8) Submit --}}
            {{-- ═══════════════════════════════════════════════════════ --}}
            <div class="flex flex-col-reverse sm:flex-row gap-3 pt-3 border-t border-slate-100">
                <a href="{{ route('customer.returns.index') }}"
                   class="flex-1 inline-flex items-center justify-center min-h-[52px] py-3.5 border-2 border-slate-200 rounded-xl text-slate-700 bg-white hover:bg-slate-50 transition-all font-bold text-sm active:scale-[0.98]">
                    إلغاء
                </a>

                <button type="button"
                        @click="submitForm"
                        :disabled="submitting"
                        class="flex-1 inline-flex items-center justify-center gap-2 min-h-[52px] py-3.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 disabled:opacity-60 disabled:cursor-not-allowed transition-all font-bold text-sm active:scale-[0.98]">
                    <template x-if="submitting">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                    </template>
                    <template x-if="!submitting">
                        <i class="fas fa-check text-xs"></i>
                    </template>
                    <span x-text="submitting ? 'جارٍ التقديم...' : 'تقديم الطلب'">تقديم الطلب</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function returnForm(initialForm, isCod, originalPaymentMethod, originalUnitPrice) {
    return {
        submitting: false,
        showErrors: false,
        isCod: isCod,
        originalPaymentMethod: originalPaymentMethod || '',
        originalUnitPrice: parseFloat(originalUnitPrice) || 0,
        availableReplacements: @json($availableReplacements->map(fn($r) => ['id' => $r->id, 'price' => (float) $r->price])),

        form: initialForm || {
            reasonId: '',
            description: '',
            quantity: 1,
            requestType: 'return',
            refundMethod: 'original',
            replacementVariantId: '',
            maxDays: 15,
            requiresImages: false,
            imagesCount: 0,
        },

        init() {
            if (this.form.reasonId) {
                this.$nextTick(() => {
                    this.updateReasonMeta(this.form.reasonId);
                });
            }
        },

        get originalMethodInfo() {
            const map = {
                'cash_on_delivery': {
                    label: 'الدفع عند الاستلام', icon: '💵',
                    badgeClass: 'bg-amber-100 text-amber-700',
                    hint: 'سيُسجَّل الإرجاع في النظام بدون تحويل مالي.',
                },
                'card': {
                    label: 'بطاقة بنكية', icon: '💳',
                    badgeClass: 'bg-blue-100 text-blue-700',
                    hint: 'استرداد على البطاقة (3-5 أيام).',
                },
                'moyasar': {
                    label: 'بطاقة (Moyasar)', icon: '💳',
                    badgeClass: 'bg-blue-100 text-blue-700',
                    hint: 'استرداد على البطاقة (3-5 أيام).',
                },
                'hyperpay': {
                    label: 'بطاقة (HyperPay)', icon: '💳',
                    badgeClass: 'bg-blue-100 text-blue-700',
                    hint: 'استرداد على البطاقة (3-5 أيام).',
                },
                'tap': {
                    label: 'بطاقة (Tap)', icon: '💳',
                    badgeClass: 'bg-blue-100 text-blue-700',
                    hint: 'استرداد على البطاقة (3-5 أيام).',
                },
                'paytabs': {
                    label: 'بطاقة (PayTabs)', icon: '💳',
                    badgeClass: 'bg-blue-100 text-blue-700',
                    hint: 'استرداد على البطاقة (3-5 أيام).',
                },
                'wallet': {
                    label: 'المحفظة الإلكترونية', icon: '👛',
                    badgeClass: 'bg-emerald-100 text-emerald-700',
                    hint: 'يُضاف المبلغ إلى محفظتك مباشرةً.',
                },
            };
            return map[this.originalPaymentMethod] || {
                label: 'طريقة الدفع الأصلية', icon: '💰',
                badgeClass: 'bg-slate-100 text-slate-700',
                hint: 'سيُسترد المبلغ بنفس الطريقة الأصلية.',
            };
        },

        get priceDifference() {
            if (!this.form.replacementVariantId) return 0;
            const replacement = this.availableReplacements.find(
                r => r.id == this.form.replacementVariantId
            );
            if (!replacement) return 0;
            return (replacement.price - this.originalUnitPrice) * this.form.quantity;
        },

        get validationErrors() {
            const errors = [];
            if (!this.form.reasonId) {
                errors.push('يجب اختيار سبب الإرجاع');
            }
            if (this.form.description.length < 50) {
                errors.push(`الوصف يجب أن يكون 50 حرفاً على الأقل (الحالي: ${this.form.description.length})`);
            }
            if (this.form.quantity < 1) {
                errors.push('الكمية يجب أن تكون 1 على الأقل');
            }
            if (this.form.requiresImages && this.form.imagesCount === 0) {
                errors.push('يجب رفع صور الإثبات لهذا السبب');
            }
            if (this.form.requestType === 'replacement') {
                if (!this.form.replacementVariantId) {
                    errors.push('يجب اختيار المنتج البديل');
                }
                if (this.availableReplacements.length === 0) {
                    errors.push('لا توجد منتجات بديلة متاحة — يرجى اختيار "إرجاع واسترداد"');
                }
            }
            if (this.form.requestType !== 'replacement' && !this.form.refundMethod) {
                errors.push('يجب اختيار طريقة الاسترداد');
            }
            return errors;
        },

        get isFormValid() {
            return this.validationErrors.length === 0;
        },

        get showSummary() {
            const hasReason = !!this.form.reasonId;
            const hasMethod = this.form.requestType === 'replacement'
                ? !!this.form.replacementVariantId
                : !!this.form.refundMethod;
            return hasReason && hasMethod;
        },

        get summaryText() {
            if (!this.showSummary) return '';

            if (this.form.requestType === 'replacement') {
                const replacement = this.availableReplacements.find(
                    r => r.id == this.form.replacementVariantId
                );
                if (!replacement) return '🔄 سيتم استبدال المنتج بالمنتج المختار.';
                const diff = this.priceDifference;
                if (diff > 0) {
                    if (this.isCod) {
                        return `🔄 سيتم الاستبدال، وسيُسجَّل فرق السعر (${diff.toFixed(2)} ر.س) في النظام. لن يتم تحويل مبلغ فعلياً (دفع عند الاستلام).`;
                    }
                    return `🔄 سيتم استبدال المنتج، ويجب دفع فرق السعر (${diff.toFixed(2)} ر.س). سيُخصَم من محفظتك.`;
                } else if (diff < 0) {
                    if (this.isCod) {
                        return `🔄 سيتم الاستبدال، وسيُسجَّل فرق السعر (${Math.abs(diff).toFixed(2)} ر.س) في النظام.`;
                    }
                    return `🔄 سيتم استبدال المنتج، وسيُسترد لك فرق السعر (${Math.abs(diff).toFixed(2)} ر.س) في محفظتك.`;
                }
                return '🔄 سيتم استبدال المنتج بدون أي فرق سعر.';
            }

            const texts = {
                'original': this.isCod
                    ? '⏭️ لن يتم تحويل أي مبلغ (دفع عند الاستلام). سيُسجَّل الإرجاع في النظام فقط.'
                    : `💳 سيُسترد المبلغ على ${this.originalMethodInfo.label} خلال 3-5 أيام عمل.`,
                'wallet': '👛 سيُضاف المبلغ إلى محفظتك مباشرةً بعد موافقة الفرع.',
                'bank_transfer': '🏦 سيُحوَّل المبلغ إلى حسابك البنكي بعد المراجعة الإدارية.',
            };

            return texts[this.form.refundMethod] || '';
        },

        onReasonChange(event) {
            const opt = event.target.selectedOptions[0];
            if (!opt) return;
            this.form.maxDays = parseInt(opt.dataset.maxDays) || 15;
            this.form.requiresImages = opt.dataset.requiresImages === 'true';
        },

        updateReasonMeta(reasonId) {
            const opt = document.querySelector(`#return_reason_id option[value="${reasonId}"]`);
            if (!opt) return;
            this.form.maxDays = parseInt(opt.dataset.maxDays) || 15;
            this.form.requiresImages = opt.dataset.requiresImages === 'true';
        },

        onRequestTypeChange() {
            if (this.form.requestType !== 'replacement') {
                this.form.replacementVariantId = '';
            }
        },

        onImagesChange(event) {
            const files = event.target.files;
            if (files.length > 5) {
                alert('يمكنك رفع حتى 5 صور فقط.');
                event.target.value = '';
                this.form.imagesCount = 0;
                return;
            }
            for (const f of files) {
                if (f.size > 5 * 1024 * 1024) {
                    alert(`الصورة "${f.name}" أكبر من 5 ميجابايت.`);
                    event.target.value = '';
                    this.form.imagesCount = 0;
                    return;
                }
            }
            this.form.imagesCount = files.length;
        },

        submitForm() {
            if (this.submitting) return;
            this.showErrors = true;

            if (!this.isFormValid) {
                this.$nextTick(() => {
                    const errorBox = this.$refs.errorBox;
                    if (errorBox) {
                        errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
                return;
            }

            let confirmMsg = 'هل أنت متأكد من تقديم الطلب؟';

            if (this.form.requestType === 'replacement') {
                const diff = this.priceDifference;
                if (diff > 0) {
                    if (this.isCod) {
                        confirmMsg = `⚠️ سيتم الاستبدال مع فرق سعر (${diff.toFixed(2)} ر.س).\n\nسيُسجَّل في النظام لكن لن يتم تحويل مبلغ (دفع عند الاستلام).\n\nهل أنت متأكد؟`;
                    } else {
                        confirmMsg = `⚠️ سيتم الاستبدال مع فرق سعر يجب دفعه (${diff.toFixed(2)} ر.س).\n\nسيُخصَم من محفظتك.\n\nهل أنت متأكد؟`;
                    }
                } else if (diff < 0) {
                    confirmMsg = `🔄 سيتم الاستبدال، وسيُسترد لك ${Math.abs(diff).toFixed(2)} ر.س.\n\nهل أنت متأكد؟`;
                } else {
                    confirmMsg = '🔄 سيتم الاستبدال بدون فرق سعر.\n\nهل أنت متأكد؟';
                }
            } else {
                const msgs = {
                    'original': this.isCod
                        ? '⚠️ تنبيه: لن يتم تحويل أي مبلغ (دفع عند الاستلام).\nسيُسجَّل الإرجاع في النظام فقط.\n\nهل أنت متأكد؟'
                        : `سيُسترد المبلغ على ${this.originalMethodInfo.label} خلال 3-5 أيام.\n\nهل أنت متأكد؟`,
                    'wallet': 'سيُضاف المبلغ إلى محفظتك مباشرة.\n\nهل أنت متأكد؟',
                    'bank_transfer': 'سيُحوَّل المبلغ إلى حسابك البنكي خلال 3-5 أيام.\n\nهل أنت متأكد؟',
                };
                confirmMsg = msgs[this.form.refundMethod] || confirmMsg;
            }

            if (!confirm(confirmMsg)) return;
            this.submitting = true;
            this.$refs.returnForm.submit();
        },
    };
}
</script>

<style>
    [x-cloak] { display: none !important; }
</style>
@endsection