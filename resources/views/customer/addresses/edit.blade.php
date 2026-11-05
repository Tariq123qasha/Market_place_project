{{-- resources/views/customer/addresses/edit.blade.php --}}
@extends('layouts.app')
@section('title', 'تعديل عنوان')

@php
    $defaultCountry = config('maps.default_country', 'SA');
    $defaultLat     = config('maps.default_center.lat', 24.7136);
    $defaultLng     = config('maps.default_center.lng', 46.6753);
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="space-y-3 sm:space-y-4">

            {{-- Back Link --}}
            <a href="{{ route('customer.addresses.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للعناوين</span>
            </a>

            {{-- Title --}}
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-map-marker-alt text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        تعديل العنوان
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-pen text-slate-400 text-[10px]"></i>
                        <span>قم بتحديث بيانات العنوان والموقع</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. VALIDATION ERRORS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-rose-900 text-xs sm:text-sm mb-1.5">
                        يرجى تصحيح الأخطاء التالية
                    </p>
                    <ul class="space-y-1 text-[11px] sm:text-xs text-rose-800">
                        @foreach($errors->all() as $error)
                        <li class="flex items-start gap-2">
                            <span class="w-1 h-1 rounded-full bg-rose-500 mt-1.5 shrink-0"></span>
                            <span>{{ $error }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             3. FORM
        ═══════════════════════════════════════════════════════════════ --}}
        <form action="{{ route('customer.addresses.update', $address) }}" method="POST" class="space-y-4 sm:space-y-6">
            @csrf
            @method('PUT')

            {{-- ═══ Section 1: Map + Country ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                {{-- Section Header --}}
                <div class="flex items-center gap-2.5 mb-5 sm:mb-6">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-map-marked-alt text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            موقعك على الخريطة
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            عدّل موقعك إذا لزم الأمر
                        </p>
                    </div>
                </div>

                {{-- Country Select --}}
                <div class="mb-4 sm:mb-5">
                    <label for="country_code"
                           class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                        <i class="fas fa-flag text-indigo-500 text-[10px] me-1"></i>
                        الدولة <span class="text-rose-500">*</span>
                    </label>

                    <div class="relative">
                        <select name="country_code"
                                id="country_code"
                                required
                                class="w-full px-3 sm:px-4 py-3
                                       min-h-[48px]
                                       appearance-none
                                       bg-slate-50 hover:bg-slate-100
                                       border-2 border-slate-200
                                       rounded-xl
                                       text-xs sm:text-sm text-slate-800
                                       focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                       outline-none
                                       transition-all duration-200
                                       @error('country_code') border-rose-300 @enderror">
                            @foreach(config('maps.countries', []) as $code => $info)
                            <option value="{{ $code }}"
                                    @selected(old('country_code', $address->country_code ?? $defaultCountry) === $code)>
                                {{ $info['name'] }}
                            </option>
                            @endforeach
                        </select>

                        {{-- Chevron --}}
                        <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                        </div>
                    </div>

                    @error('country_code')
                    <p class="text-rose-500 text-[11px] sm:text-xs mt-1.5 flex items-center gap-1.5">
                        <i class="fas fa-info-circle text-[10px]"></i>
                        <span>{{ $message }}</span>
                    </p>
                    @enderror
                </div>

                {{-- Map Picker --}}
                <x-map-picker
                    :lat="old('latitude', $address->latitude ?? $defaultLat)"
                    :lng="old('longitude', $address->longitude ?? $defaultLng)"
                    country="{{ old('country_code', $address->country_code ?? $defaultCountry) }}"
                    name-country="country_code"
                    city-field="city"
                    district-field="district"
                    street-field="street"
                />
            </div>

            {{-- ═══ Section 2: Address Details ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6 space-y-4 sm:space-y-5">

                {{-- Section Header --}}
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-violet-500 to-purple-600
                                shadow-md shadow-violet-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-address-card text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            تفاصيل العنوان
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            حدّث المعلومات إذا تغيّرت
                        </p>
                    </div>
                </div>

                {{-- Type & Label --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="type" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-tag text-violet-500 text-[10px] me-1"></i>
                            نوع العنوان
                        </label>
                        <div class="relative">
                            <select name="type" id="type"
                                    class="w-full px-3 sm:px-4 py-3
                                           min-h-[48px]
                                           appearance-none
                                           bg-slate-50 hover:bg-slate-100
                                           border-2 border-slate-200
                                           rounded-xl
                                           text-xs sm:text-sm text-slate-800
                                           focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                           outline-none
                                           transition-all duration-200">
                                <option value="home"  @selected(old('type', $address->type) === 'home')>منزل</option>
                                <option value="work"  @selected(old('type', $address->type) === 'work')>عمل</option>
                                <option value="other" @selected(old('type', $address->type) === 'other')>آخر</option>
                            </select>
                            <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="label" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-bookmark text-violet-500 text-[10px] me-1"></i>
                            تسمية <span class="text-slate-400 font-normal">(اختياري)</span>
                        </label>
                        <input type="text" name="label" id="label"
                               value="{{ old('label', $address->label) }}"
                               placeholder="مثال: منزل الرياض"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200">
                    </div>
                </div>

                {{-- Name & Phone --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="full_name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-user text-indigo-500 text-[10px] me-1"></i>
                            الاسم الكامل <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="full_name" id="full_name"
                               value="{{ old('full_name', $address->full_name) }}"
                               required
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200
                                      @error('full_name') border-rose-300 @enderror">
                        @error('full_name')
                        <p class="text-rose-500 text-[11px] sm:text-xs mt-1.5 flex items-center gap-1.5">
                            <i class="fas fa-info-circle text-[10px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-phone text-indigo-500 text-[10px] me-1"></i>
                            رقم الهاتف <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel" name="phone" id="phone"
                               value="{{ old('phone', $address->phone) }}"
                               required dir="ltr"
                               inputmode="tel"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800 text-end tabular-nums
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200
                                      @error('phone') border-rose-300 @enderror">
                        @error('phone')
                        <p class="text-rose-500 text-[11px] sm:text-xs mt-1.5 flex items-center gap-1.5">
                            <i class="fas fa-info-circle text-[10px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>
                </div>

                {{-- Phone Alternate --}}
                <div>
                    <label for="phone_alternate" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                        <i class="fas fa-phone-volume text-indigo-500 text-[10px] me-1"></i>
                        رقم هاتف بديل <span class="text-slate-400 font-normal">(اختياري)</span>
                    </label>
                    <input type="tel" name="phone_alternate" id="phone_alternate"
                           value="{{ old('phone_alternate', $address->phone_alternate) }}"
                           dir="ltr" inputmode="tel"
                           placeholder="+966501234567"
                           class="w-full px-3 sm:px-4 py-3
                                  min-h-[48px]
                                  bg-slate-50 hover:bg-slate-100
                                  border-2 border-slate-200
                                  rounded-xl
                                  text-xs sm:text-sm text-slate-800 text-end tabular-nums
                                  placeholder:text-slate-400
                                  focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                  outline-none
                                  transition-all duration-200">
                </div>

                {{-- City & District --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="city" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-city text-indigo-500 text-[10px] me-1"></i>
                            المدينة <span class="text-rose-500">*</span>
                            <span class="text-[9px] text-slate-400 font-normal block mt-0.5">
                                (تُملأ من الخريطة)
                            </span>
                        </label>
                        <input type="text" name="city" id="city"
                               value="{{ old('city', $address->city) }}"
                               required
                               placeholder="مثال: الرياض"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200
                                      @error('city') border-rose-300 @enderror">
                        @error('city')
                        <p class="text-rose-500 text-[11px] sm:text-xs mt-1.5 flex items-center gap-1.5">
                            <i class="fas fa-info-circle text-[10px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>

                    <div>
                        <label for="district" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-map-pin text-indigo-500 text-[10px] me-1"></i>
                            الحي <span class="text-rose-500">*</span>
                            <span class="text-[9px] text-slate-400 font-normal block mt-0.5">
                                (يُملأ من الخريطة)
                            </span>
                        </label>
                        <input type="text" name="district" id="district"
                               value="{{ old('district', $address->district) }}"
                               required
                               placeholder="مثال: العليا"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200
                                      @error('district') border-rose-300 @enderror">
                        @error('district')
                        <p class="text-rose-500 text-[11px] sm:text-xs mt-1.5 flex items-center gap-1.5">
                            <i class="fas fa-info-circle text-[10px]"></i>
                            <span>{{ $message }}</span>
                        </p>
                        @enderror
                    </div>
                </div>

                {{-- State/Province --}}
                <div>
                    <label for="state_province" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                        <i class="fas fa-map text-indigo-500 text-[10px] me-1"></i>
                        المنطقة / المحافظة
                    </label>
                    <input type="text" name="state_province" id="state_province"
                           value="{{ old('state_province', $address->state_province) }}"
                           placeholder="مثال: منطقة الرياض"
                           class="w-full px-3 sm:px-4 py-3
                                  min-h-[48px]
                                  bg-slate-50 hover:bg-slate-100
                                  border-2 border-slate-200
                                  rounded-xl
                                  text-xs sm:text-sm text-slate-800
                                  placeholder:text-slate-400
                                  focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                  outline-none
                                  transition-all duration-200">
                </div>

                {{-- Street & Building --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="street" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-road text-indigo-500 text-[10px] me-1"></i>
                            الشارع
                        </label>
                        <input type="text" name="street" id="street"
                               value="{{ old('street', $address->street) }}"
                               placeholder="مثال: طريق الملك فهد"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200">
                    </div>

                    <div>
                        <label for="building_number" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-building text-indigo-500 text-[10px] me-1"></i>
                            رقم المبنى
                        </label>
                        <input type="text" name="building_number" id="building_number"
                               value="{{ old('building_number', $address->building_number) }}"
                               placeholder="1234"
                               inputmode="numeric"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800 tabular-nums
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200">
                    </div>
                </div>

                {{-- Apartment & Floor --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="apartment_number" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-door-closed text-indigo-500 text-[10px] me-1"></i>
                            رقم الشقة
                        </label>
                        <input type="text" name="apartment_number" id="apartment_number"
                               value="{{ old('apartment_number', $address->apartment_number) }}"
                               placeholder="12"
                               inputmode="numeric"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800 tabular-nums
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200">
                    </div>

                    <div>
                        <label for="floor_number" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-layer-group text-indigo-500 text-[10px] me-1"></i>
                            الطابق
                        </label>
                        <input type="text" name="floor_number" id="floor_number"
                               value="{{ old('floor_number', $address->floor_number) }}"
                               placeholder="3"
                               inputmode="numeric"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800 tabular-nums
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200">
                    </div>
                </div>

                {{-- Postal & Additional --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="postal_code" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-mail-bulk text-indigo-500 text-[10px] me-1"></i>
                            الرمز البريدي
                        </label>
                        <input type="text" name="postal_code" id="postal_code"
                               value="{{ old('postal_code', $address->postal_code) }}"
                               placeholder="12345"
                               inputmode="numeric"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800 tabular-nums
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200">
                    </div>

                    <div>
                        <label for="additional_directions" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-2">
                            <i class="fas fa-info-circle text-indigo-500 text-[10px] me-1"></i>
                            إرشادات إضافية
                        </label>
                        <input type="text" name="additional_directions" id="additional_directions"
                               value="{{ old('additional_directions', $address->additional_directions) }}"
                               placeholder="مثال: بجوار المسجد"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-xs sm:text-sm text-slate-800
                                      placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none
                                      transition-all duration-200">
                    </div>
                </div>

                {{-- Default Checkbox --}}
                <label class="group flex items-start gap-3
                              p-3.5 sm:p-4
                              bg-gradient-to-l from-indigo-50 via-purple-50 to-indigo-50
                              border-2 border-indigo-200/60 hover:border-indigo-300
                              rounded-xl
                              cursor-pointer
                              transition-all duration-200">

                    <input type="checkbox"
                           name="is_default_shipping"
                           id="is_default_shipping"
                           value="1"
                           @checked(old('is_default_shipping', $address->is_default_shipping))
                           class="peer sr-only">

                    {{-- Custom Checkbox --}}
                    <div class="relative shrink-0 mt-0.5">
                        <div class="w-5 h-5 rounded-md
                                    border-2 border-slate-300
                                    bg-white
                                    flex items-center justify-center
                                    peer-checked:bg-gradient-to-br peer-checked:from-indigo-500 peer-checked:to-purple-600
                                    peer-checked:border-indigo-500
                                    group-hover:border-indigo-400
                                    transition-all duration-200">
                            <i class="fas fa-check text-white text-[10px]
                                      opacity-0 peer-checked:opacity-100
                                      transition-opacity duration-200"></i>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-slate-900 text-xs sm:text-sm">
                            تعيين كعنوان افتراضي للشحن
                        </p>
                        <p class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5">
                            سيُستخدم هذا العنوان تلقائياً عند إتمام الطلبات
                        </p>
                    </div>
                </label>
            </div>

            {{-- ═══ Actions ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6
                        flex flex-col sm:flex-row gap-2 sm:gap-3">

                <button type="submit"
                        class="group flex-1 inline-flex items-center justify-center gap-2
                               min-h-[52px]
                               px-6
                               bg-gradient-to-l from-indigo-600 to-purple-600
                               hover:from-indigo-700 hover:to-purple-700
                               text-white
                               font-bold text-xs sm:text-sm
                               rounded-xl
                               shadow-lg shadow-indigo-500/30
                               hover:shadow-xl hover:shadow-indigo-500/40
                               hover:-translate-y-0.5
                               active:scale-[0.98]
                               transition-all duration-300">
                    <i class="fas fa-save text-xs
                              group-hover:scale-110 transition-transform duration-300"></i>
                    <span>حفظ التعديلات</span>
                </button>

                <a href="{{ route('customer.addresses.index') }}"
                   class="group inline-flex items-center justify-center gap-2
                          min-h-[52px]
                          px-6
                          bg-white hover:bg-slate-50
                          border-2 border-slate-200 hover:border-slate-300
                          text-slate-700
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          active:scale-[0.98]
                          transition-all duration-200">
                    <i class="fas fa-times text-xs
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إلغاء</span>
                </a>
            </div>
        </form>
    </div>
</div>
@endsection