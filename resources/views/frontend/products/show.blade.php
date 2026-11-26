{{-- resources/views/products/show.blade.php --}}
@extends('layouts.app')
@section('title', $product->name)
@section('meta_description', $product->short_description ?? Str::limit(strip_tags($product->description), 160))
@section('meta_keywords', $product->meta_keywords ?? '')

@php
    /* ═══════════════════════════════════════════════════════════════
       الإعدادات
    ═══════════════════════════════════════════════════════════════ */
    $general = $appSettings['general'] ?? [];
    $store   = $appSettings['store'] ?? [];
    $tax     = $appSettings['tax'] ?? [];

    $currencyCode   = $general['default_currency'] ?? 'SAR';
    $currencySymbol = match ($currencyCode) {
        'SAR' => 'ر.س',
        'USD' => '$',
        'AED' => 'د.إ',
        'EGP' => 'ج.م',
        default => 'ر.س',
    };

    $taxEnabled       = $tax['tax_enabled'] ?? true;
    $taxName          = $tax['tax_name'] ?? 'ضريبة القيمة المضافة';
    $defaultTaxRate   = (float) ($tax['tax_rate'] ?? 0);
    $pricesIncludeTax = $tax['prices_include_tax'] ?? true;

    $enableWishlist = $store['enable_wishlist'] ?? true;
    $enableCompare  = $store['enable_compare'] ?? true;
    $priceDisplay   = $store['price_display'] ?? 'including_tax';

    /* ═══════════════════════════════════════════════════════════════
       المخزون
    ═══════════════════════════════════════════════════════════════ */
    $activeVariants = $product->relationLoaded('variants')
        ? $product->variants->where('is_active', true)
        : $product->variants()->where('is_active', true)->get();

    $variantsStock = (int) $activeVariants->sum('quantity');

    // كمية المنتج الأساسي بدون متغيرات
    $productQuantity = $product->has_variants
        ? 0
        : (int) ($product->inventory?->sum('quantity') ?? 0);

    $totalStock   = $variantsStock + $productQuantity;
    $isOutOfStock = $totalStock <= 0;

    $variantsJson = $activeVariants->map(function ($v) {
        return [
            'id'            => $v->id,
            'price'         => (float) $v->price,
            'compare_price' => $v->compare_at_price ? (float) $v->compare_at_price : null,
            'quantity'      => (int) $v->quantity,
            'option_values' => $v->optionValues->map(fn($ov) => [
                'id'        => (int) $ov->id,
                'option_id' => (int) $ov->option_id,
                'value'     => $ov->value,
            ])->values()->toArray(),
        ];
    })->values()->toArray();

    $productBaseData = [
        'id'               => $product->id,
        'name'             => $product->name,
        'price'            => (float) $product->price,
        'compare_at_price' => $product->compare_at_price ? (float) $product->compare_at_price : null,
        'tax_rate'         => (float) ($product->tax_rate > 0 ? $product->tax_rate : $defaultTaxRate),
        'has_variants'     => (bool) $product->has_variants,
        'quantity'         => $productQuantity,
    ];

    $secondaryButtonsCount = 1 + ($enableWishlist ? 1 : 0) + ($enableCompare ? 1 : 0);

    $gridClass = match ($secondaryButtonsCount) {
        3 => 'grid-cols-3',
        2 => 'grid-cols-2',
        default => 'grid-cols-1',
    };

    /* ═══════════════════════════════════════════════════════════════
       التبويبات
    ═══════════════════════════════════════════════════════════════ */
    $tabs = [
        'description' => [
            'label'      => 'الوصف',
            'labelShort' => 'الوصف',
            'icon'       => 'fa-align-right',
        ],
        'reviews' => [
            'label'      => 'المراجعات',
            'labelShort' => 'تقييم',
            'icon'       => 'fa-star',
            'count'      => $product->total_reviews ?? 0,
        ],
    ];

    if ($product->attributeValues->isNotEmpty()) {
        $tabs['specs'] = [
            'label'      => 'المواصفات',
            'labelShort' => 'مواصفات',
            'icon'       => 'fa-list',
        ];
    }
@endphp

@push('styles')
<style>
    [x-cloak] {
        display: none !important;
    }

    .btn-shine {
        position: relative;
        overflow: hidden;
    }

    .btn-shine::after {
        content: '';
        position: absolute;
        top: 0;
        inset-inline-start: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(
            90deg,
            transparent,
            rgba(255,255,255,0.4),
            transparent
        );
        transition: inset-inline-start 0.6s ease;
    }

    .btn-shine:hover::after {
        inset-inline-start: 100%;
    }
</style>
@endpush

@section('content')

<div class="bg-slate-50/70 min-h-screen"
     x-data="productPage(
        {{ Illuminate\Support\Js::from($productBaseData) }},
        {{ Illuminate\Support\Js::from($variantsJson) }},
        '{{ $priceDisplay }}',
        {{ $taxEnabled ? 'true' : 'false' }},
        {{ $pricesIncludeTax ? 'true' : 'false' }},
        '{{ $currencySymbol }}',
        'ar-SA'
     )"
     x-init="init()"
     x-cloak>

    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════
             1. BREADCRUMBS
        ═══════════════════════════════════════════════════════════════ --}}

        <nav aria-label="مسار التنقل"
             class="flex items-center gap-1.5 sm:gap-2 text-[10px] sm:text-xs md:text-sm text-slate-500 flex-wrap">

            <a href="{{ route('home') }}"
               class="inline-flex items-center gap-1 hover:text-indigo-600 transition-colors duration-200 shrink-0">
                <i class="fas fa-home text-[9px] sm:text-[10px]"></i>
                <span class="hidden sm:inline">الرئيسية</span>
            </a>

            <i class="fas fa-chevron-left text-[7px] text-slate-300 shrink-0"></i>

            <a href="{{ route('products.index') }}"
               class="hover:text-indigo-600 transition-colors duration-200 shrink-0">
                المنتجات
            </a>

            @if($product->category)
                <i class="fas fa-chevron-left text-[7px] text-slate-300 shrink-0"></i>

                <a href="{{ route('products.index', ['category_id' => $product->category->id]) }}"
                   class="hover:text-indigo-600 transition-colors duration-200 truncate
                          max-w-[90px] sm:max-w-[140px] md:max-w-[200px]">
                    {{ $product->category->name }}
                </a>
            @endif

            <i class="fas fa-chevron-left text-[7px] text-slate-300 shrink-0"></i>

            <span class="text-slate-900 font-semibold truncate
                         max-w-[110px] sm:max-w-[180px] md:max-w-none"
                  aria-current="page">
                {{ $product->name }}
            </span>
        </nav>

        {{-- ═══════════════════════════════════════════════════════════════
             2. PRODUCT GRID
        ═══════════════════════════════════════════════════════════════ --}}

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 md:gap-6">

            {{-- ═══ Gallery ═══ --}}

            <div class="lg:col-span-5 xl:col-span-5">

                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                            p-3 sm:p-4 md:p-5"
                     x-data="{
                        activeIndex: 0,
                        mainUrl: '{{ $product->images->first()->large_url ?? $product->images->first()->original_url ?? '' }}',

                        setActiveImage(idx, url) {
                            this.activeIndex = idx;
                            this.mainUrl = url;
                        }
                     }">

                    @if($product->images->count() > 0)

                        {{-- Main Image --}}

                        <div class="relative
                                    aspect-[4/3] sm:aspect-square
                                    max-w-[320px] sm:max-w-full
                                    mx-auto
                                    bg-slate-100 rounded-xl md:rounded-2xl overflow-hidden
                                    ring-1 ring-slate-200/50">

                            <img :src="mainUrl"
                                 alt="{{ $product->name }}"
                                 class="w-full h-full object-cover
                                        transition-transform duration-500 hover:scale-105">

                            {{-- Featured Badge --}}

                            @if($product->is_featured)
                                <span class="absolute top-2 sm:top-3 end-2 sm:end-3
                                             inline-flex items-center gap-1
                                             px-2 sm:px-2.5 py-0.5 sm:py-1
                                             bg-gradient-to-br from-amber-400 to-orange-500
                                             text-white text-[9px] sm:text-xs font-bold
                                             rounded-full shadow-md shadow-amber-500/30">

                                    <i class="fas fa-star text-[8px] sm:text-[9px]"></i>
                                    <span>مميز</span>

                                </span>
                            @endif

                            {{-- Out of Stock Overlay --}}

                            @if($isOutOfStock)
                                <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-[2px]
                                            flex items-center justify-center">

                                    <span class="inline-flex items-center gap-2
                                                 px-3 sm:px-4 py-1.5 sm:py-2
                                                 bg-gradient-to-br from-rose-600 to-red-600
                                                 text-white text-[11px] sm:text-sm font-bold
                                                 rounded-xl shadow-lg shadow-rose-500/40">

                                        <i class="fas fa-times-circle"></i>
                                        <span>نفد المخزون</span>

                                    </span>
                                </div>
                            @endif

                        </div>

                        {{-- Thumbnails --}}

                        @if($product->images->count() > 1)

                            <div class="mt-3 grid grid-cols-4 sm:grid-cols-5 md:grid-cols-6 gap-1.5 sm:gap-2
                                        max-w-[320px] sm:max-w-full mx-auto">

                                @foreach($product->images as $image)

                                    @php
                                        $thumbUrl = $image->thumbnail_url ?? $image->original_url;
                                        $largeUrl = $image->large_url ?? $image->original_url;
                                    @endphp

                                    <button type="button"
                                            @click="setActiveImage({{ $loop->index }}, '{{ $largeUrl }}')"
                                            :class="activeIndex === {{ $loop->index }}
                                                ? 'border-indigo-500 ring-2 ring-indigo-200 shadow-md shadow-indigo-500/10'
                                                : 'border-slate-200 hover:border-indigo-300'"
                                            class="group relative aspect-square
                                                   rounded-lg md:rounded-xl overflow-hidden
                                                   border-2
                                                   transition-all duration-200
                                                   active:scale-95">

                                        <img src="{{ $thumbUrl }}"
                                             alt="{{ $product->name }} — صورة {{ $loop->iteration }}"
                                             class="w-full h-full object-cover
                                                    group-hover:scale-110
                                                    transition-transform duration-300">

                                    </button>

                                @endforeach

                            </div>

                        @endif

                    @else

                        <div class="aspect-[4/3] sm:aspect-square
                                    max-w-[320px] sm:max-w-full
                                    mx-auto
                                    bg-gradient-to-br from-slate-100 to-slate-200
                                    rounded-xl md:rounded-2xl
                                    flex items-center justify-center
                                    ring-1 ring-slate-200/50">

                            <i class="fas fa-image text-5xl text-slate-400"></i>

                        </div>

                    @endif

                </div>
            </div>

            {{-- ═══ Product Info ═══ --}}

            <div class="lg:col-span-4">

                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                            p-4 sm:p-5 md:p-6 space-y-4">

                    {{-- Product Name --}}

                    <div>
                        <h1 class="text-base sm:text-lg md:text-xl lg:text-2xl
                                   font-bold text-slate-900 tracking-tight leading-snug
                                   line-clamp-3">
                            {{ $product->name }}
                        </h1>
                    </div>

                    {{-- Store Link --}}

                    @if($product->branch && $product->branch->store)

                        <a href="{{ route('chat.start.store', $product->branch) }}"
                           class="group inline-flex items-center gap-2
                                  px-3 py-1.5
                                  bg-indigo-50 hover:bg-indigo-100
                                  border border-indigo-100 hover:border-indigo-200
                                  rounded-full
                                  text-[10px] sm:text-[11px] md:text-xs font-bold text-indigo-700
                                  transition-all duration-200
                                  max-w-full">

                            <i class="fas fa-store text-[10px] shrink-0
                                      group-hover:scale-110 transition-transform duration-300"></i>

                            <span class="truncate">
                                زيارة متجر {{ $product->branch->store->name }}
                            </span>

                            <i class="fas fa-arrow-left text-[9px] shrink-0
                                      group-hover:-translate-x-0.5 transition-transform"></i>

                        </a>

                    @endif

                    {{-- Rating Row --}}

                    <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap text-[10px] sm:text-[11px] md:text-xs">

                        <span class="font-bold text-slate-900 tabular-nums">
                            {{ number_format($product->average_rating ?? 0, 1) }}
                        </span>

                        <div class="flex gap-0.5 shrink-0"
                             role="img"
                             aria-label="التقييم {{ number_format($product->average_rating ?? 0, 1) }} من 5">

                            @for($i = 1; $i <= 5; $i++)
                                <i class="fas fa-star text-[10px] sm:text-xs
                                          {{ $i <= ($product->average_rating ?? 0) ? 'text-amber-400' : 'text-slate-200' }}"></i>
                            @endfor

                        </div>

                        <a href="#reviews"
                           class="text-indigo-600 hover:text-indigo-700 hover:underline font-medium shrink-0">
                            {{ $product->total_reviews ?? 0 }} تقييم
                        </a>

                        <span class="text-slate-300 shrink-0">·</span>

                        <span class="text-slate-500 inline-flex items-center gap-1 shrink-0">
                            <i class="fas fa-shopping-bag text-[9px]"></i>
                            <span class="tabular-nums">{{ $product->sales_count ?? 0 }}</span>
                            عملية شراء
                        </span>

                    </div>

                    <div class="border-t border-slate-100"></div>

                    {{-- Price --}}

                    <div class="space-y-2">

                        <div class="flex items-end gap-2 flex-wrap">

                            <template x-if="displayDiscountPercent">
                                <span class="inline-flex items-center gap-1
                                             px-2 py-0.5
                                             bg-rose-50 border border-rose-100
                                             text-rose-700 text-[10px] sm:text-xs font-bold
                                             rounded-md">

                                    <i class="fas fa-tag text-[9px]"></i>
                                    <span>-</span>
                                    <span x-text="displayDiscountPercent"></span>
                                    <span>%</span>

                                </span>
                            </template>

                            <span class="text-xl sm:text-2xl md:text-3xl lg:text-4xl
                                         font-bold text-slate-900 tabular-nums tracking-tight">

                                <span x-text="formatPrice(displayPrice)"></span>

                                <span class="text-xs sm:text-sm md:text-base text-slate-500 font-medium">
                                    {{ $currencySymbol }}
                                </span>

                            </span>

                        </div>

                        @if($taxEnabled && $defaultTaxRate > 0)

                            <p class="text-[10px] sm:text-[11px] text-slate-500 flex items-center gap-1.5 flex-wrap">

                                <i class="fas fa-receipt text-[9px] text-slate-400"></i>

                                <span>
                                    {{ $taxName }}:
                                    <strong class="tabular-nums">
                                        {{ number_format($defaultTaxRate, 2) }}%
                                    </strong>
                                </span>

                                @if($pricesIncludeTax)

                                    <span class="inline-flex items-center gap-1 text-emerald-700 font-medium">
                                        <i class="fas fa-check text-[8px]"></i>
                                        مضمنة
                                    </span>

                                @else

                                    <span class="text-amber-700 font-medium">
                                        (تُضاف عند الدفع)
                                    </span>

                                @endif

                            </p>

                        @endif

                        <template x-if="displayComparePrice">

                            <div class="flex items-center gap-2 flex-wrap text-[10px] sm:text-[11px]">

                                <span class="text-slate-500">
                                    قبل:
                                    <span class="line-through tabular-nums"
                                          x-text="formatPrice(displayComparePrice) + ' {{ $currencySymbol }}'"></span>
                                </span>

                                <span class="inline-flex items-center gap-1
                                             px-2 py-0.5
                                             bg-emerald-50 border border-emerald-100
                                             text-emerald-700 font-bold
                                             rounded-md">

                                    <i class="fas fa-piggy-bank text-[9px]"></i>
                                    <span>وفّر</span>

                                    <span class="tabular-nums"
                                          x-text="formatPrice(displayComparePrice - displayPrice) + ' {{ $currencySymbol }}'"></span>

                                </span>

                            </div>

                        </template>

                    </div>

                    @if($product->short_description)

                        <div class="border-t border-slate-100 pt-4">

                            <p class="text-[11px] sm:text-xs md:text-sm text-slate-700 leading-relaxed">
                                {{ $product->short_description }}
                            </p>

                        </div>

                    @endif

                    {{-- ═══════════════════════════════════════════════════════
                         Variants
                    ═══════════════════════════════════════════════════════ --}}

                    @if($product->has_variants && $product->options->count() > 0)

                        <div class="border-t border-slate-100 pt-4 space-y-4"
                             x-show="variants.length > 0">

                            @foreach($product->options as $option)

                                @php
                                    $displayType = in_array($option->display_type, ['dropdown', 'radio', 'color', 'image'])
                                        ? $option->display_type
                                        : 'radio';
                                @endphp

                                <div>

                                    <label class="flex items-center gap-2 text-[10px] sm:text-xs font-bold text-slate-700 mb-2 sm:mb-2.5">

                                        <i class="fas fa-palette text-indigo-500 text-[10px] shrink-0"></i>

                                        <span class="truncate">{{ $option->name }}</span>

                                        <span class="text-[8px] px-1.5 py-0.5 bg-slate-100 text-slate-500 rounded">
                                            {{ $displayType }}
                                        </span>

                                        <span x-show="selectedOptions[{{ $option->id }}]"
                                              class="inline-flex items-center gap-1 text-emerald-600 font-bold text-[9px] sm:text-[10px] shrink-0">

                                            <i class="fas fa-check text-[8px]"></i>
                                            <span>مُختار</span>

                                        </span>

                                    </label>

                                    @switch($displayType)

                                        {{-- DROPDOWN --}}

                                        @case('dropdown')

                                            <div class="relative">

                                                <select x-model="selectedOptions[{{ $option->id }}]"
                                                        @change="if ($event.target.value && !isOptionAvailable({{ $option->id }}, $event.target.value)) { selectedOptions[{{ $option->id }}] = ''; selectedOptions = { ...selectedOptions }; }"
                                                        class="w-full px-3 sm:px-4 py-3 min-h-[44px]
                                                               appearance-none text-xs sm:text-sm font-bold
                                                               bg-slate-50 hover:bg-slate-100
                                                               border-2 border-slate-200 rounded-xl
                                                               text-slate-800
                                                               focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:bg-white
                                                               outline-none transition-all duration-200 cursor-pointer">

                                                    <option value="">
                                                        -- اختر {{ $option->name }} --
                                                    </option>

                                                    @foreach($option->values as $value)

                                                        <option value="{{ $value->id }}"
                                                                :disabled="!isOptionAvailable({{ $option->id }}, {{ $value->id }})">
                                                            {{ $value->value }}
                                                        </option>

                                                    @endforeach

                                                </select>

                                                <div class="absolute end-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                                    <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
                                                </div>

                                            </div>

                                            @break

                                        {{-- COLOR --}}

                                        @case('color')

                                            <div class="flex flex-wrap gap-2 sm:gap-2.5"
                                                 role="radiogroup"
                                                 aria-label="{{ $option->name }}">

                                                @foreach($option->values as $value)

                                                    @php
                                                        $hexColor = $value->color_hex ?: '#CBD5E1';
                                                    @endphp

                                                    <button type="button"
                                                            role="radio"
                                                            :aria-checked="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'"
                                                            @click="selectOption({{ $option->id }}, {{ $value->id }})"
                                                            :disabled="!isOptionAvailable({{ $option->id }}, {{ $value->id }})"
                                                            :title="{{ json_encode($value->value) }}"
                                                            class="group relative flex flex-col items-center gap-1
                                                                   min-w-[64px] sm:min-w-[72px]
                                                                   p-2 rounded-xl border-2
                                                                   transition-all duration-200
                                                                   active:scale-95
                                                                   disabled:opacity-40 disabled:cursor-not-allowed"
                                                            :class="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'
                                                                ? 'border-indigo-500 bg-indigo-50 shadow-md shadow-indigo-500/10'
                                                                : 'border-slate-200 bg-white hover:border-indigo-300 hover:bg-indigo-50/30'">

                                                        <span class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-full
                                                                     ring-2 ring-white shadow-md"
                                                              style="background: {{ $hexColor }}"></span>

                                                        <span class="text-[10px] sm:text-[11px] font-bold truncate max-w-[60px] sm:max-w-[68px]"
                                                              :class="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'
                                                                  ? 'text-indigo-800' : 'text-slate-700'">
                                                            {{ $value->value }}
                                                        </span>

                                                        <span x-show="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'"
                                                              class="absolute top-1 end-1 w-4 h-4 bg-indigo-500 rounded-full
                                                                     flex items-center justify-center shadow-md">

                                                            <i class="fas fa-check text-white text-[8px]"></i>

                                                        </span>

                                                    </button>

                                                @endforeach

                                            </div>

                                            @break

                                        {{-- IMAGE --}}

                                        @case('image')

                                            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 sm:gap-2.5"
                                                 role="radiogroup"
                                                 aria-label="{{ $option->name }}">

                                                @foreach($option->values as $value)

                                                    <button type="button"
                                                            role="radio"
                                                            :aria-checked="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'"
                                                            @click="selectOption({{ $option->id }}, {{ $value->id }})"
                                                            :disabled="!isOptionAvailable({{ $option->id }}, {{ $value->id }})"
                                                            class="group relative aspect-square
                                                                   rounded-xl border-2 overflow-hidden
                                                                   bg-slate-100
                                                                   transition-all duration-200
                                                                   active:scale-95
                                                                   disabled:opacity-40 disabled:cursor-not-allowed"
                                                            :class="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'
                                                                ? 'border-indigo-500 ring-2 ring-indigo-200'
                                                                : 'border-slate-200 hover:border-indigo-300'">

                                                        @if($value->image_url)

                                                            <img src="{{ $value->image_url }}"
                                                                 alt="{{ $value->value }}"
                                                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">

                                                        @else

                                                            <div class="w-full h-full flex items-center justify-center">
                                                                <i class="fas fa-image text-slate-400 text-lg"></i>
                                                            </div>

                                                        @endif

                                                        <span class="absolute bottom-0 start-0 end-0 px-1.5 py-1
                                                                     bg-slate-900/70 backdrop-blur-sm text-white
                                                                     text-[9px] sm:text-[10px] font-bold truncate text-center">
                                                            {{ $value->value }}
                                                        </span>

                                                        <span x-show="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'"
                                                              class="absolute top-1.5 end-1.5 w-5 h-5 bg-indigo-500 rounded-full
                                                                     flex items-center justify-center shadow-md">

                                                            <i class="fas fa-check text-white text-[10px]"></i>

                                                        </span>

                                                    </button>

                                                @endforeach

                                            </div>

                                            @break

                                        {{-- RADIO --}}

                                        @default

                                            <div class="flex flex-wrap gap-1.5 sm:gap-2"
                                                 role="radiogroup"
                                                 aria-label="{{ $option->name }}">

                                                @foreach($option->values as $value)

                                                    <button type="button"
                                                            role="radio"
                                                            :aria-checked="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'"
                                                            @click="selectOption({{ $option->id }}, {{ $value->id }})"
                                                            :disabled="!isOptionAvailable({{ $option->id }}, {{ $value->id }})"
                                                            class="group inline-flex items-center gap-1.5 sm:gap-2
                                                                   min-h-[44px]
                                                                   min-w-[calc(50%-0.1875rem)] sm:min-w-0
                                                                   px-2.5 sm:px-3 md:px-4 py-2
                                                                   rounded-xl border-2
                                                                   text-[10px] sm:text-[11px] md:text-sm font-bold
                                                                   transition-all duration-200
                                                                   active:scale-95
                                                                   justify-center sm:justify-start
                                                                   disabled:opacity-40 disabled:cursor-not-allowed disabled:line-through"
                                                            :class="String(selectedOptions[{{ $option->id }}]) === '{{ $value->id }}'
                                                                ? 'border-indigo-500 bg-indigo-50 shadow-md shadow-indigo-500/10 text-indigo-800'
                                                                : 'border-slate-200 bg-white hover:border-indigo-300 hover:bg-indigo-50/30 text-slate-700'">

                                                        <span class="truncate">
                                                            {{ $value->value }}
                                                        </span>

                                                    </button>

                                                @endforeach

                                            </div>

                                    @endswitch

                                </div>

                            @endforeach

                            {{-- Variant Info Box --}}

                            <div class="relative overflow-hidden rounded-xl bg-gradient-to-l from-indigo-50 via-purple-50 to-indigo-50 border border-indigo-200/60 p-3">

                                <div class="absolute -top-6 -end-6 w-24 h-24 bg-indigo-200/30 rounded-full blur-2xl"></div>

                                <template x-if="!selectedVariant && variants.length > 0">

                                    <p class="relative text-[10px] sm:text-xs text-indigo-800 flex items-center gap-2">
                                        <i class="fas fa-info-circle text-indigo-500 shrink-0"></i>
                                        <span>يرجى اختيار جميع المواصفات لعرض السعر والمخزون</span>
                                    </p>

                                </template>

                                <template x-if="selectedVariant">

                                    <div class="relative flex items-center justify-between gap-2 flex-wrap">

                                        <div class="flex items-center gap-1.5 sm:gap-2">
                                            <span class="text-[10px] sm:text-[11px] text-slate-500">السعر:</span>

                                            <span class="font-bold text-indigo-700 tabular-nums text-xs sm:text-sm"
                                                  x-text="formatPrice(displayPrice) + ' {{ $currencySymbol }}'"></span>
                                        </div>

                                        <div x-show="!isOutOfStock"
                                             class="inline-flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[9px] sm:text-[11px] font-bold">

                                            <i class="fas fa-check text-[8px] sm:text-[9px]"></i>
                                            <span x-text="'متوفر: ' + currentStock + ' قطعة'"></span>

                                        </div>

                                        <div x-show="isOutOfStock"
                                             class="inline-flex items-center gap-1 sm:gap-1.5 px-1.5 sm:px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[9px] sm:text-[11px] font-bold">

                                            <i class="fas fa-times text-[8px] sm:text-[9px]"></i>
                                            <span>غير متوفر</span>

                                        </div>

                                    </div>

                                </template>

                            </div>

                        </div>

                    @endif

                    {{-- Shipping Info --}}

                    <div class="border-t border-slate-100 pt-4">

                        <div class="grid grid-cols-2 gap-2">

                            @if($product->free_shipping)

                                <div class="inline-flex items-center gap-1.5
                                            px-2 sm:px-2.5 py-2
                                            bg-emerald-50 border border-emerald-100
                                            rounded-lg
                                            text-[10px] sm:text-[11px] font-bold text-emerald-700
                                            min-w-0">

                                    <i class="fas fa-truck text-[10px] shrink-0"></i>
                                    <span class="truncate">شحن مجاني</span>

                                </div>

                            @else

                                <div class="inline-flex items-center gap-1.5
                                            px-2 sm:px-2.5 py-2
                                            bg-slate-50 border border-slate-200/70
                                            rounded-lg
                                            text-[10px] sm:text-[11px] text-slate-700
                                            min-w-0">

                                    <i class="fas fa-truck text-slate-500 text-[10px] shrink-0"></i>
                                    <span class="truncate">
                                        شحن خلال {{ $product->processing_days ?? 2 }} يوم
                                    </span>

                                </div>

                            @endif

                            <div class="inline-flex items-center gap-1.5
                                        px-2 sm:px-2.5 py-2
                                        bg-slate-50 border border-slate-200/70
                                        rounded-lg
                                        text-[10px] sm:text-[11px] text-slate-700
                                        min-w-0">

                                <i class="fas fa-undo text-slate-500 text-[10px] shrink-0"></i>
                                <span class="truncate">إرجاع خلال 7 أيام</span>

                            </div>

                        </div>

                    </div>

                    {{-- Out of Stock Alert --}}

                    <template x-if="isOutOfStock">

                        <div class="relative overflow-hidden rounded-xl
                                    bg-gradient-to-l from-rose-50 to-red-50
                                    border border-rose-200/60
                                    p-3">

                            <div class="flex items-center gap-2.5">

                                <div class="w-8 h-8 rounded-lg
                                            bg-gradient-to-br from-rose-500 to-red-600
                                            shadow-md shadow-rose-500/30
                                            flex items-center justify-center shrink-0">

                                    <i class="fas fa-exclamation-triangle text-white text-xs"></i>

                                </div>

                                <p class="text-[11px] sm:text-xs font-bold text-rose-900">
                                    هذا المنتج غير متوفر حالياً
                                </p>

                            </div>

                        </div>

                    </template>

                    {{-- ═══════════════════════════════════════════════════════
                         CTAs
                    ═══════════════════════════════════════════════════════ --}}

                    <div class="border-t border-slate-100 pt-4 space-y-3">

                        {{-- Add to Cart --}}

                        <form action="{{ route('cart.add', $product) }}"
                              method="POST"
                              data-no-cart-ajax
                              @submit.prevent="submitAddToCart($event)">

                            @csrf

                            <input type="hidden" name="quantity" value="1">

                            @if($product->has_variants)
                                <input type="hidden" name="variant_id" :value="selectedVariantId">
                            @endif

                            <button type="submit"
                                    :disabled="isButtonDisabled || isLoading.addToCart"
                                    class="btn-shine group relative w-full
                                           py-3 sm:py-3.5
                                           min-h-[48px] sm:min-h-[52px]
                                           bg-gradient-to-l from-amber-400 to-amber-500
                                           hover:from-amber-500 hover:to-amber-600
                                           text-slate-900
                                           font-bold text-xs sm:text-sm
                                           rounded-xl
                                           shadow-md shadow-amber-500/30
                                           hover:shadow-lg
                                           active:scale-[0.98]
                                           disabled:opacity-50 disabled:cursor-not-allowed
                                           flex items-center justify-center gap-2 sm:gap-2.5
                                           transition-all duration-300">

                                <i class="fas text-xs sm:text-sm relative"
                                   :class="isLoading.addToCart
                                        ? 'fa-spinner fa-spin'
                                        : 'fa-cart-plus group-hover:scale-110 transition-transform duration-300'"></i>

                                <span class="relative"
                                      x-text="isOutOfStock
                                        ? 'غير متوفر'
                                        : (isLoading.addToCart ? 'جارٍ الإضافة...' : 'أضف إلى السلة')"></span>

                            </button>

                        </form>

                        {{-- Buy Now --}}

                        <template x-if="!isOutOfStock">

                            <form action="{{ route('cart.add', $product) }}"
                                  method="POST"
                                  data-no-cart-ajax
                                  @submit.prevent="submitBuyNow($event)">

                                @csrf

                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="buy_now" value="1">

                                @if($product->has_variants)
                                    <input type="hidden" name="variant_id" :value="selectedVariantId">
                                @endif

                                <button type="submit"
                                        :disabled="isButtonDisabled || isLoading.buyNow"
                                        class="btn-shine group relative w-full
                                               py-3 sm:py-3.5
                                               min-h-[48px] sm:min-h-[52px]
                                               bg-gradient-to-l from-indigo-600 to-purple-600
                                               hover:from-indigo-700 hover:to-purple-700
                                               text-white
                                               font-bold text-xs sm:text-sm
                                               rounded-xl
                                               shadow-lg shadow-indigo-500/30
                                               hover:shadow-xl hover:shadow-indigo-500/40
                                               active:scale-[0.98]
                                               disabled:opacity-50 disabled:cursor-not-allowed
                                               flex items-center justify-center gap-2 sm:gap-2.5
                                               transition-all duration-300">

                                    <i class="fas text-xs sm:text-sm relative"
                                       :class="isLoading.buyNow
                                            ? 'fa-spinner fa-spin'
                                            : 'fa-bolt group-hover:scale-110 transition-transform duration-300'"></i>

                                    <span class="relative"
                                          x-text="isLoading.buyNow ? 'جارٍ التحويل...' : 'اشترِ الآن'"></span>

                                    <i class="fas fa-arrow-left text-[10px] sm:text-[11px] relative
                                              group-hover:-translate-x-1 transition-transform duration-300"></i>

                                </button>

                            </form>

                        </template>

                        {{-- Secondary Buttons --}}

                        <div class="grid {{ $gridClass }} gap-1.5 sm:gap-2">

                            @if($enableWishlist)

                                <form action="{{ route('wishlist.toggle', $product) }}"
                                      method="POST">

                                    @csrf

                                    @if($product->has_variants)
                                        <input type="hidden" name="variant_id" :value="selectedVariantId">
                                    @endif

                                    <button type="submit"
                                            class="group w-full
                                                   min-h-[44px]
                                                   px-2 sm:px-3 py-2
                                                   bg-slate-50 hover:bg-rose-50
                                                   border border-slate-200/70 hover:border-rose-200
                                                   text-slate-700 hover:text-rose-600
                                                   font-bold text-[10px] sm:text-xs
                                                   rounded-xl
                                                   active:scale-95
                                                   flex items-center justify-center gap-1 sm:gap-1.5
                                                   transition-all duration-200">

                                        <i class="far fa-heart text-[11px] sm:text-xs shrink-0
                                                  group-hover:scale-110 group-hover:text-rose-500 transition-all duration-300"></i>

                                        <span class="truncate">حفظ</span>

                                    </button>

                                </form>

                            @endif

                            @if($enableCompare)

                                <form action="{{ route('compare.toggle', $product) }}"
                                      method="POST">

                                    @csrf

                                    <button type="submit"
                                            class="group w-full
                                                   min-h-[44px]
                                                   px-2 sm:px-3 py-2
                                                   bg-slate-50 hover:bg-violet-50
                                                   border border-slate-200/70 hover:border-violet-200
                                                   text-slate-700 hover:text-violet-600
                                                   font-bold text-[10px] sm:text-xs
                                                   rounded-xl
                                                   active:scale-95
                                                   flex items-center justify-center gap-1 sm:gap-1.5
                                                   transition-all duration-200">

                                        <i class="fas fa-exchange-alt text-[11px] sm:text-xs shrink-0
                                                  group-hover:scale-110 group-hover:text-violet-500 transition-all duration-300"></i>

                                        <span class="truncate">مقارنة</span>

                                    </button>

                                </form>

                            @endif

                            <form action="{{ route('chat.start.product', $product) }}"
                                  method="POST">

                                @csrf

                                <button type="submit"
                                        class="group w-full
                                               min-h-[44px]
                                               px-2 sm:px-3 py-2
                                               bg-slate-50 hover:bg-indigo-50
                                               border border-slate-200/70 hover:border-indigo-200
                                               text-slate-700 hover:text-indigo-600
                                               font-bold text-[10px] sm:text-xs
                                               rounded-xl
                                               active:scale-95
                                               flex items-center justify-center gap-1 sm:gap-1.5
                                               transition-all duration-200">

                                    <i class="fas fa-comments text-[11px] sm:text-xs shrink-0
                                              group-hover:scale-110 group-hover:text-indigo-500 transition-all duration-300"></i>

                                    <span class="truncate">تواصل</span>

                                </button>

                            </form>

                        </div>

                    </div>

                </div>
            </div>

            {{-- ═══ Tabs Panel ═══ --}}

            <div class="lg:col-span-3">

                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                            overflow-hidden">

                    {{-- Tabs Header --}}

                    <div class="flex border-b border-slate-100"
                         role="tablist">

                        @foreach($tabs as $key => $tab)

                            <button type="button"
                                    role="tab"
                                    @click="activeTab = '{{ $key }}'"
                                    :aria-selected="activeTab === '{{ $key }}'"
                                    class="group relative flex-1
                                           min-h-[52px]
                                           px-1.5 sm:px-4
                                           text-[10px] sm:text-xs md:text-sm font-bold
                                           flex items-center justify-center gap-1 sm:gap-1.5
                                           transition-colors duration-200
                                           active:scale-95
                                           min-w-0">

                                <i class="fas {{ $tab['icon'] }} text-[9px] sm:text-xs shrink-0"></i>

                                <span class="truncate">
                                    <span class="sm:hidden">{{ $tab['labelShort'] }}</span>
                                    <span class="hidden sm:inline">{{ $tab['label'] }}</span>
                                </span>

                                @if(!empty($tab['count']))

                                    <span class="tabular-nums text-[8px] sm:text-[10px]
                                                 px-1 sm:px-1.5 py-0.5
                                                 bg-slate-100 rounded-full shrink-0">
                                        {{ $tab['count'] }}
                                    </span>

                                @endif

                                <span x-show="activeTab === '{{ $key }}'"
                                      x-transition.opacity
                                      class="absolute bottom-0 start-0 end-0
                                             h-1
                                             bg-gradient-to-r from-indigo-500 to-purple-500
                                             rounded-t-full"></span>

                            </button>

                        @endforeach

                    </div>

                    {{-- Tabs Content --}}

                    <div class="p-3.5 sm:p-5">

                        {{-- Description --}}

                        <div x-show="activeTab === 'description'"
                             role="tabpanel">

                            @if($product->description)

                                <div class="text-[11px] sm:text-sm text-slate-700 leading-relaxed
                                            prose prose-sm max-w-none
                                            prose-headings:text-slate-900 prose-headings:font-bold">

                                    {!! $product->safe_description !!}

                                </div>

                            @else

                                <div class="text-center py-8">

                                    <div class="w-12 h-12 mx-auto mb-3
                                                bg-gradient-to-br from-slate-100 to-slate-200
                                                rounded-2xl
                                                ring-1 ring-slate-200/50
                                                flex items-center justify-center">

                                        <i class="fas fa-align-right text-slate-400"></i>

                                    </div>

                                    <p class="text-slate-500 text-xs sm:text-sm">
                                        لا يوجد وصف لهذا المنتج.
                                    </p>

                                </div>

                            @endif

                        </div>

                        {{-- Specs --}}

                        @if($product->attributeValues->isNotEmpty())

                            <div x-show="activeTab === 'specs'"
                                 style="display: none;"
                                 role="tabpanel">

                                <div class="divide-y divide-slate-100">

                                    @foreach($product->attributeValues as $pav)

                                        <div class="flex flex-col sm:flex-row sm:items-center gap-0.5 sm:gap-3
                                                    py-2.5">

                                            <span class="sm:w-2/5
                                                         text-[10px] sm:text-xs
                                                         text-slate-500 font-bold
                                                         truncate">
                                                {{ $pav->attribute->name ?? '—' }}
                                            </span>

                                            <span class="flex-1
                                                         text-[11px] sm:text-xs
                                                         text-slate-900 font-medium
                                                         break-words">
                                                {{ $pav->attributeValue?->value ?? $pav->custom_value ?? '—' }}
                                            </span>

                                        </div>

                                    @endforeach

                                </div>

                            </div>

                        @endif

                        {{-- Reviews --}}

                        <div x-show="activeTab === 'reviews'"
                             style="display: none;"
                             id="reviews"
                             role="tabpanel">

                            @include('partials.review-section', [
                                'product'       => $product,
                                'reviews'       => $reviews ?? collect([]),
                                'ratingSummary' => $ratingSummary ?? null,
                            ])

                        </div>

                    </div>

                </div>
            </div>

        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             3. RELATED PRODUCTS
        ═══════════════════════════════════════════════════════════════ --}}

        @if(isset($relatedProducts) && $relatedProducts->count() > 0)

            <div>

                <div class="flex items-center justify-between gap-3 mb-4 sm:mb-5">

                    <div class="flex items-center gap-2.5 min-w-0">

                        <div class="w-9 h-9 rounded-lg
                                    bg-gradient-to-br from-indigo-500 to-purple-600
                                    shadow-md shadow-indigo-500/30
                                    flex items-center justify-center shrink-0">

                            <i class="fas fa-th-large text-white text-xs"></i>

                        </div>

                        <div class="min-w-0">

                            <h2 class="font-bold text-slate-900 text-sm sm:text-base md:text-lg tracking-tight truncate">
                                منتجات مشابهة
                            </h2>

                            <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 tabular-nums">
                                {{ $relatedProducts->count() }} منتج
                            </p>

                        </div>

                    </div>

                    <a href="{{ route('products.index', ['category_id' => $product->category_id]) }}"
                       class="group shrink-0 inline-flex items-center gap-1.5
                              min-h-[44px] px-2 -mx-2
                              text-[11px] sm:text-xs md:text-sm font-bold
                              text-indigo-600 hover:text-indigo-700
                              transition-colors">

                        <span>عرض الكل</span>

                        <i class="fas fa-arrow-left text-[10px]
                                  group-hover:-translate-x-1 transition-transform duration-300"></i>

                    </a>

                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2.5 sm:gap-3 md:gap-4 lg:gap-5">

                    @foreach($relatedProducts as $related)

                        @if($related && $related->id)

                            @include('frontend.partials.product-card', [
                                'product' => $related
                            ])

                        @endif

                    @endforeach

                </div>

            </div>

        @endif

    </div>
</div>

@endsection

@push('scripts')
<script>
function productPage(product, variants, priceDisplay, taxEnabled, pricesIncludeTax, currencySymbol, locale) {

    return {

        product,
        variants,

        activeTab: 'description',

        selectedOptions: {},

        isLoading: {
            addToCart: false,
            buyNow: false
        },

        init() {

            // تصفير الخيارات لضمان عدم وجود قيم عالقة
            this.selectedOptions = {};

        },

        get requiredOptionsCount() {

            const uniqueOptions = new Set();

            this.variants.forEach(v =>
                (v.option_values || []).forEach(ov =>
                    uniqueOptions.add(ov.option_id)
                )
            );

            return uniqueOptions.size;

        },

        // معرف المتغير المختار
        get selectedVariantId() {

            return this.selectedVariant ? this.selectedVariant.id : null;

        },

        get selectedVariant() {

            if (!this.product.has_variants || !this.variants.length) {
                return null;
            }

            // البحث عن التطابق التام
            const match = this.variants.find(v =>
                v.option_values.every(ov =>
                    String(this.selectedOptions[ov.option_id]) === String(ov.id)
                )
            );

            return match || null;

        },

        get currentStock() {

            if (this.selectedVariant) {
                return this.selectedVariant.quantity;
            }

            return this.variants.reduce(
                (sum, v) => sum + (v.quantity || 0),
                0
            );

        },

        get isOutOfStock() {

            if (this.product.has_variants) {

                if (this.selectedVariant) {
                    return this.selectedVariant.quantity <= 0;
                }

                return !this.variants.some(v => v.quantity > 0);

            }

            return (this.product.quantity ?? 0) <= 0;

        },

        // الزر يعتمد على وجود متغير صالح أو نفاد المخزون
        get needsSelection() {

            if (!this.product.has_variants) {
                return false;
            }

            return this.selectedVariant === null;

        },

        get isButtonDisabled() {

            return this.isOutOfStock || this.needsSelection;

        },

        get displayPrice() {

            return this.selectedVariant?.price ?? this.product.price;

        },

        get displayComparePrice() {

            const compare = this.selectedVariant?.compare_price
                ?? this.product.compare_at_price;

            return (compare && compare > this.displayPrice)
                ? compare
                : null;

        },

        get displayDiscountPercent() {

            const compare = this.displayComparePrice;

            return compare
                ? Math.round(((compare - this.displayPrice) / compare) * 100)
                : null;

        },

        formatPrice(num) {

            return new Intl.NumberFormat(locale, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(num || 0);

        },

        // التحقق من توفر الخيار
        isOptionAvailable(optionId, valueId) {

            const strValueId = String(valueId || '');

            let testSelection = {
                ...this.selectedOptions,
                [optionId]: strValueId
            };

            return this.variants.some(v =>
                v.option_values.every(ov => {

                    const sel = testSelection[ov.option_id];

                    // إذا كانت القيمة فارغة أو غير موجودة = تجاهل
                    if (
                        sel === undefined ||
                        sel === '' ||
                        sel === null
                    ) {
                        return true;
                    }

                    return String(sel) === String(ov.id);

                })
            );

        },

        // اختيار الخيار
        selectOption(optionId, valueId) {

            // التحقق من التوفر أولاً
            if (!this.isOptionAvailable(optionId, valueId)) {
                return;
            }

            const strValueId = String(valueId);

            // إذا كان نفس الخيار = إلغاء الاختيار
            if (String(this.selectedOptions[optionId]) === strValueId) {

                delete this.selectedOptions[optionId];

            } else {

                this.selectedOptions[optionId] = strValueId;

            }

            // إجبار Alpine على تحديث الواجهة
            this.selectedOptions = {
                ...this.selectedOptions
            };

        },

        // إضافة إلى السلة
        submitAddToCart(event) {

            if (this.isButtonDisabled || this.needsSelection) {
                return this.showError('يرجى اختيار المواصفات المتاحة');
            }

            this.isLoading.addToCart = true;

            event.target.submit();

        },

        // الشراء الآن
        submitBuyNow(event) {

            if (this.isButtonDisabled || this.needsSelection) {
                return this.showError('يرجى اختيار المواصفات المتاحة');
            }

            this.isLoading.buyNow = true;

            event.target.submit();

        },

        // عرض رسالة الخطأ
        showError(message) {

            if (window.Swal) {

                Swal.fire({
                    icon: 'warning',
                    text: message,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });

            } else {

                alert(message);

            }

        },

    };

}
</script>
@endpush