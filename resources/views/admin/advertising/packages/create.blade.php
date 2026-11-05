@extends('layouts.app')

@section('title', isset($package) ? 'تعديل باقة إعلانية' : 'إضافة باقة إعلانية')

@php
    $typeConfig = [
        'featured_products' => ['label' => 'تمييز منتجات', 'icon' => 'fa-box',      'color' => 'indigo'],
        'featured_store'    => ['label' => 'تمييز متجر',   'icon' => 'fa-store',    'color' => 'violet'],
        'banner'            => ['label' => 'بنر إعلاني',   'icon' => 'fa-image',    'color' => 'amber'],
        'search_priority'   => ['label' => 'أولوية بحث',   'icon' => 'fa-search',   'color' => 'cyan'],
    ];

    $placements = [
        'home_hero'      => ['label' => 'الرئيسي',  'icon' => 'fa-home'],
        'home_secondary' => ['label' => 'ثانوي',   'icon' => 'fa-columns'],
        'sidebar'        => ['label' => 'جانبي',   'icon' => 'fa-columns'],
        'footer'         => ['label' => 'أسفل',    'icon' => 'fa-arrow-down'],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-4xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                rounded-2xl bg-white/15 backdrop-blur-sm
                                ring-1 ring-white/20
                                flex items-center justify-center">
                        <i class="fas {{ isset($package) ? 'fa-edit' : 'fa-plus' }} text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                        {{ isset($package) ? 'تعديل: ' . $package->name : 'إضافة باقة إعلانية' }}
                    </h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        حدد نوع الباقة ثم املأ الحقول المناسبة
                    </p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             VALIDATION ERRORS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($errors->any())
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30 flex items-center justify-center shrink-0">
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
             FORM
        ═══════════════════════════════════════════════════════════════ --}}
        <form action="{{ isset($package) ? route('admin.advertising.packages.update', $package) : route('admin.advertising.packages.store') }}"
              method="POST"
              class="space-y-4 sm:space-y-5">
            @csrf
            @if(isset($package)) @method('PUT') @endif

            {{-- ═══ 1. المعلومات الأساسية ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-info-circle text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            المعلومات الأساسية
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            الاسم والوصف
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="name" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-tag text-indigo-500 text-[10px] me-1"></i>
                            اسم الباقة <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name', $package->name ?? '') }}"
                               required
                               placeholder="مثال: باقة السلة الذهبية"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                      outline-none transition-all duration-200
                                      @error('name') border-rose-300 bg-rose-50 @enderror">
                        @error('name')
                        <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-align-right text-indigo-500 text-[10px] me-1"></i>
                            الوصف
                        </label>
                        <textarea id="description"
                                  name="description"
                                  rows="2"
                                  placeholder="وصف مختصر للباقة..."
                                  class="w-full px-3 sm:px-4 py-3
                                         text-xs sm:text-sm
                                         bg-slate-50 hover:bg-slate-100
                                         border-2 border-slate-200
                                         rounded-xl
                                         text-slate-900 placeholder:text-slate-400
                                         focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                         outline-none resize-none transition-all duration-200">{{ old('description', $package->description ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- ═══ 2. النوع والسعر والمدة ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-sliders-h text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            النوع والتسعير
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            النوع والسعر والمدة
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
                    <div>
                        <label for="packageType" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-th text-emerald-500 text-[10px] me-1"></i>
                            النوع <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <select name="type"
                                    id="packageType"
                                    required
                                    onchange="toggleDynamicFields()"
                                    class="w-full px-3 sm:px-4 py-3 pe-10
                                           min-h-[48px]
                                           appearance-none
                                           text-xs sm:text-sm
                                           bg-slate-50 hover:bg-slate-100
                                           border-2 border-slate-200
                                           rounded-xl
                                           text-slate-900
                                           focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                           outline-none transition-all duration-200">
                                <option value="featured_products" {{ (old('type', $package->type ?? '') === 'featured_products') ? 'selected' : '' }}>تمييز منتجات</option>
                                <option value="featured_store"    {{ (old('type', $package->type ?? '') === 'featured_store')    ? 'selected' : '' }}>تمييز متجر</option>
                                <option value="banner"            {{ (old('type', $package->type ?? '') === 'banner')            ? 'selected' : '' }}>بنر إعلاني</option>
                                <option value="search_priority"   {{ (old('type', $package->type ?? '') === 'search_priority')   ? 'selected' : '' }}>أولوية بحث</option>
                            </select>
                            <i class="fas fa-chevron-down absolute end-3 top-1/2 -translate-y-1/2
                                      text-slate-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>

                    <div>
                        <label for="price" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-money-bill text-emerald-500 text-[10px] me-1"></i>
                            السعر (ر.س) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               id="price"
                               name="price"
                               step="0.01"
                               value="{{ old('price', $package->price ?? '') }}"
                               required
                               placeholder="0.00"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm tabular-nums
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                      outline-none transition-all duration-200
                                      @error('price') border-rose-300 bg-rose-50 @enderror">
                        @error('price')
                        <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="duration_days" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-calendar text-emerald-500 text-[10px] me-1"></i>
                            المدة (أيام) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               id="duration_days"
                               name="duration_days"
                               value="{{ old('duration_days', $package->duration_days ?? '') }}"
                               required
                               placeholder="30"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm tabular-nums
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white
                                      outline-none transition-all duration-200
                                      @error('duration_days') border-rose-300 bg-rose-50 @enderror">
                        @error('duration_days')
                        <p class="text-rose-500 text-[10px] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- ═══ 3. الحقول الديناميكية ═══ --}}

            {{-- Feature Products --}}
            <div id="featuredProductsFields" class="dynamic-field" style="display:none;">
                <div class="relative overflow-hidden rounded-2xl
                            bg-gradient-to-l from-indigo-50 via-purple-50 to-indigo-50
                            border border-indigo-200/60
                            p-4 sm:p-5">

                    <div class="absolute -top-8 -end-8 w-24 h-24 bg-indigo-200/30 rounded-full blur-2xl"></div>

                    <div class="relative flex items-start gap-3 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-box text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-indigo-900 text-xs sm:text-sm">إعدادات تمييز المنتجات</h3>
                            <p class="text-[10px] sm:text-[11px] text-indigo-700/90 mt-0.5">حدد الحد الأقصى للمنتجات</p>
                        </div>
                    </div>

                    <label for="max_products_featured" class="block text-[11px] sm:text-xs font-bold text-indigo-900 mb-1.5">
                        <i class="fas fa-hashtag text-indigo-500 text-[10px] me-1"></i>
                        أقصى عدد منتجات
                        <span class="text-indigo-600 font-normal text-[10px]">(اختياري)</span>
                    </label>
                    <input type="number"
                           id="max_products_featured"
                           name="max_products"
                           value="{{ old('max_products', $package->max_products ?? '') }}"
                           placeholder="∞ غير محدود"
                           class="w-full px-3 sm:px-4 py-3
                                  min-h-[48px]
                                  text-xs sm:text-sm tabular-nums
                                  bg-white hover:bg-indigo-50/30
                                  border-2 border-indigo-200
                                  rounded-xl
                                  text-slate-900 placeholder:text-slate-400
                                  focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20
                                  outline-none transition-all duration-200">
                    <p class="text-[10px] text-indigo-700/70 mt-1.5 flex items-center gap-1">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        اتركه فارغاً لجعله غير محدود
                    </p>
                </div>
            </div>

            {{-- Search Priority --}}
            <div id="searchPriorityFields" class="dynamic-field" style="display:none;">
                <div class="relative overflow-hidden rounded-2xl
                            bg-gradient-to-l from-cyan-50 via-blue-50 to-cyan-50
                            border border-cyan-200/60
                            p-4 sm:p-5">

                    <div class="absolute -top-8 -end-8 w-24 h-24 bg-cyan-200/30 rounded-full blur-2xl"></div>

                    <div class="relative flex items-start gap-3 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600
                                    shadow-md shadow-cyan-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-search text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-cyan-900 text-xs sm:text-sm">إعدادات أولوية البحث</h3>
                            <p class="text-[10px] sm:text-[11px] text-cyan-700/90 mt-0.5">الحد الأقصى وقوة التعزيز</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label for="max_products_search" class="block text-[11px] sm:text-xs font-bold text-cyan-900 mb-1.5">
                                <i class="fas fa-hashtag text-cyan-500 text-[10px] me-1"></i>
                                أقصى عدد منتجات
                                <span class="text-cyan-600 font-normal text-[10px]">(اختياري)</span>
                            </label>
                            <input type="number"
                                   id="max_products_search"
                                   name="max_products"
                                   value="{{ old('max_products', $package->max_products ?? '') }}"
                                   placeholder="∞ غير محدود"
                                   class="w-full px-3 sm:px-4 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-white hover:bg-cyan-50/30
                                          border-2 border-cyan-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400
                                          focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20
                                          outline-none transition-all duration-200">
                        </div>

                        <div>
                            <label for="search_boost" class="block text-[11px] sm:text-xs font-bold text-cyan-900 mb-1.5">
                                <i class="fas fa-bolt text-cyan-500 text-[10px] me-1"></i>
                                قوة التعزيز (1-100)
                            </label>
                            <input type="number"
                                   id="search_boost"
                                   name="features[search_boost]"
                                   value="{{ old('features.search_boost', $package->features['search_boost'] ?? 10) }}"
                                   min="1"
                                   max="100"
                                   class="w-full px-3 sm:px-4 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-white hover:bg-cyan-50/30
                                          border-2 border-cyan-200
                                          rounded-xl
                                          text-slate-900
                                          focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/20
                                          outline-none transition-all duration-200">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Banner --}}
            <div id="bannerFields" class="dynamic-field" style="display:none;">
                <div class="relative overflow-hidden rounded-2xl
                            bg-gradient-to-l from-amber-50 via-orange-50 to-amber-50
                            border border-amber-200/60
                            p-4 sm:p-5">

                    <div class="absolute -top-8 -end-8 w-24 h-24 bg-amber-200/30 rounded-full blur-2xl"></div>

                    <div class="relative flex items-start gap-3 mb-4">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-500 to-orange-600
                                    shadow-md shadow-amber-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-image text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-amber-900 text-xs sm:text-sm">إعدادات البنرات</h3>
                            <p class="text-[10px] sm:text-[11px] text-amber-700/90 mt-0.5">العدد والمواضع المسموحة</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="max_banners" class="block text-[11px] sm:text-xs font-bold text-amber-900 mb-1.5">
                                <i class="fas fa-hashtag text-amber-500 text-[10px] me-1"></i>
                                أقصى عدد بانرات
                                <span class="text-amber-600 font-normal text-[10px]">(اختياري)</span>
                            </label>
                            <input type="number"
                                   id="max_banners"
                                   name="max_banners"
                                   value="{{ old('max_banners', $package->max_banners ?? '') }}"
                                   placeholder="∞ غير محدود"
                                   class="w-full px-3 sm:px-4 py-3
                                          min-h-[48px]
                                          text-xs sm:text-sm tabular-nums
                                          bg-white hover:bg-amber-50/30
                                          border-2 border-amber-200
                                          rounded-xl
                                          text-slate-900 placeholder:text-slate-400
                                          focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20
                                          outline-none transition-all duration-200">
                        </div>

                        <div>
                            <label class="block text-[11px] sm:text-xs font-bold text-amber-900 mb-2">
                                <i class="fas fa-map-marker-alt text-amber-500 text-[10px] me-1"></i>
                                المواضع المسموحة للبانر
                            </label>

                            @php
                                $allowedPlacements = old('features.placements', $package->features['placements'] ?? []);
                            @endphp

                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 sm:gap-3">
                                @foreach($placements as $value => $config)
                                <label class="group flex items-center gap-2
                                              p-3
                                              min-h-[52px]
                                              bg-white hover:bg-amber-50/50
                                              border-2 border-amber-200/70 hover:border-amber-300
                                              rounded-xl
                                              cursor-pointer
                                              transition-all duration-200
                                              has-[:checked]:border-amber-500
                                              has-[:checked]:bg-amber-50">

                                    <input type="checkbox"
                                           name="features[placements][]"
                                           value="{{ $value }}"
                                           {{ in_array($value, $allowedPlacements) ? 'checked' : '' }}
                                           class="sr-only">

                                    <div class="w-7 h-7 rounded-lg
                                                bg-slate-100 group-has-[:checked]:bg-gradient-to-br
                                                group-has-[:checked]:from-amber-500 group-has-[:checked]:to-orange-600
                                                group-has-[:checked]:shadow-md group-has-[:checked]:shadow-amber-500/30
                                                flex items-center justify-center shrink-0
                                                transition-all duration-200">
                                        <i class="fas {{ $config['icon'] }} text-[10px] text-slate-500
                                                  group-has-[:checked]:text-white
                                                  transition-colors duration-200"></i>
                                    </div>

                                    <span class="text-[11px] sm:text-xs font-bold text-slate-700
                                                 group-has-[:checked]:text-amber-900
                                                 transition-colors duration-200">
                                        {{ $config['label'] }}
                                    </span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Featured Store --}}
            <div id="featuredStoreFields" class="dynamic-field" style="display:none;">
                <div class="relative overflow-hidden rounded-2xl
                            bg-gradient-to-l from-emerald-50 to-teal-50
                            border border-emerald-200/60
                            p-4 sm:p-5">
                    <div class="absolute -top-8 -end-8 w-24 h-24 bg-emerald-200/30 rounded-full blur-2xl"></div>
                    <div class="relative flex items-start gap-3">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                                    shadow-md shadow-emerald-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-info text-white text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-emerald-900 text-xs sm:text-sm">باقة تمييز المتجر</h3>
                            <p class="text-[10px] sm:text-[11px] text-emerald-700/90 mt-0.5 leading-relaxed">
                                هذه الباقة لا تحتاج إعدادات إضافية — يمكنك الحفظ مباشرة
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ 4. الترتيب والحالة ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">

                <div class="flex items-center gap-2.5 mb-5">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-500 to-purple-600
                                shadow-md shadow-violet-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-toggle-on text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            الترتيب والحالة
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5">
                            موقع الباقة وحالتها
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label for="position" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1.5">
                            <i class="fas fa-sort-numeric-down text-violet-500 text-[10px] me-1"></i>
                            الترتيب
                        </label>
                        <input type="number"
                               id="position"
                               name="position"
                               value="{{ old('position', $package->position ?? 0) }}"
                               placeholder="0"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[48px]
                                      text-xs sm:text-sm tabular-nums
                                      bg-slate-50 hover:bg-slate-100
                                      border-2 border-slate-200
                                      rounded-xl
                                      text-slate-900 placeholder:text-slate-400
                                      focus:border-violet-500 focus:ring-2 focus:ring-violet-500/20 focus:bg-white
                                      outline-none transition-all duration-200">
                        <p class="text-[10px] text-slate-400 mt-1.5 flex items-center gap-1">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            رقم أصغر = يظهر أولاً
                        </p>
                    </div>
<label for="is_active"
       class="group flex items-start gap-3
              p-3.5 sm:p-4
              min-h-[52px]
              bg-gradient-to-l from-emerald-50/50 via-teal-50/30 to-emerald-50/50
              border-2 border-slate-200/70 hover:border-emerald-300
              rounded-xl
              cursor-pointer
              transition-all duration-200
              sm:self-end
              has-[:checked]:border-emerald-500
              has-[:checked]:bg-emerald-50/70
              has-[:checked]:shadow-md
              has-[:checked]:shadow-emerald-500/10">

    <input type="hidden" name="is_active" value="0">

    {{-- ✅ الصندوق: يحتوي على الـ checkbox والـ icon --}}
    <div class="w-5 h-5 rounded-md shrink-0 mt-0.5
                border-2 border-slate-300 bg-white
                flex items-center justify-center
                has-[:checked]:bg-gradient-to-br has-[:checked]:from-emerald-500 has-[:checked]:to-teal-600
                has-[:checked]:border-emerald-500
                has-[:checked]:shadow-md has-[:checked]:shadow-emerald-500/30
                group-hover:border-emerald-400
                transition-all duration-200">

        {{-- الـ checkbox داخل الصندوق — فيصبح شقيقًا لـ <i> --}}
        <input type="checkbox"
               id="is_active"
               name="is_active"
               value="1"
               class="peer sr-only"
               {{ old('is_active', $package->is_active ?? true) ? 'checked' : '' }}>

        {{-- ✅ الآن peer-checked يعمل (شقيق مباشر للـ checkbox) --}}
        <i class="fas fa-check text-white text-[10px]
                  opacity-0 peer-checked:opacity-100
                  transition-opacity duration-200"></i>
    </div>

    <div class="min-w-0 flex-1">
        <p class="font-bold text-slate-900 text-xs sm:text-sm">الباقة نشطة</p>
        <p class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5">
            ستظهر للفروع عند تفعيل الباقة
        </p>
    </div>
</label>
                </div>
            </div>

            {{-- ═══ Submit ═══ --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5
                        flex flex-col sm:flex-row gap-2 sm:gap-3">

                <button type="submit"
                        class="group flex-1 inline-flex items-center justify-center gap-2
                               min-h-[52px] px-6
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
                    <span>{{ isset($package) ? 'تحديث الباقة' : 'حفظ الباقة' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('styles')
<style>
    /* ✅ المظهر المرئي عند التحديد — يعمل بدون Tailwind peers */
    .active-package-checkbox:checked ~ .active-package-visual {
        background: linear-gradient(to bottom right, #10b981, #0d9488);
        border-color: #10b981;
        box-shadow: 0 4px 12px -4px rgba(16, 185, 129, 0.3);
    }
    .active-package-checkbox:checked ~ .active-package-visual i {
        opacity: 1;
    }

    /* ✅ تظليل البطاقة كاملة عند التحديد */
    .active-package-label:has(.active-package-checkbox:checked) {
        border-color: #10b981;
        background-color: rgb(236 253 245 / 0.7);
        box-shadow: 0 4px 12px -4px rgba(16, 185, 129, 0.15);
    }
</style>
@endpush
@push('scripts')

<script>
function toggleDynamicFields() {
    const type = document.getElementById('packageType').value;

    document.querySelectorAll('.dynamic-field').forEach(el => el.style.display = 'none');

    const fieldMap = {
        'featured_products': 'featuredProductsFields',
        'search_priority': 'searchPriorityFields',
        'banner': 'bannerFields',
        'featured_store': 'featuredStoreFields',
    };

    if (fieldMap[type]) {
        document.getElementById(fieldMap[type]).style.display = '';
    }
}

document.addEventListener('DOMContentLoaded', toggleDynamicFields);
</script>
@endpush