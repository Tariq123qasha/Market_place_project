{{-- resources/views/branch/inventory/product-movements.blade.php --}}
@extends('layouts.app')
@section('title', 'حركات المنتج — ' . $product->name)

@php
    /* ═══════════════════════════════════════════════════════════════
       أنواع الحركات
    ═══════════════════════════════════════════════════════════════ */
    $typeConfig = [
        'stock_in'     => ['label' => 'توريد',      'color' => 'cyan',    'icon' => 'fa-arrow-down',       'positive' => true],
        'stock_out'    => ['label' => 'صادر نهائي', 'color' => 'emerald', 'icon' => 'fa-arrow-up',         'positive' => false],
        'reserve'      => ['label' => 'حجز',        'color' => 'blue',    'icon' => 'fa-lock',             'positive' => false],
        'release'      => ['label' => 'تحرير',      'color' => 'amber',   'icon' => 'fa-lock-open',        'positive' => true],
        'return'       => ['label' => 'مرتجع',      'color' => 'violet',  'icon' => 'fa-undo',             'positive' => true],
        'damage'       => ['label' => 'تالف',       'color' => 'rose',    'icon' => 'fa-exclamation-triangle','positive' => false],
        'adjustment'   => ['label' => 'تسوية',      'color' => 'slate',   'icon' => 'fa-sliders-h',        'positive' => true],
        'transfer_in'  => ['label' => 'نقل وارد',   'color' => 'teal',    'icon' => 'fa-arrow-down',       'positive' => true],
        'transfer_out' => ['label' => 'نقل صادر',   'color' => 'orange',  'icon' => 'fa-arrow-up',         'positive' => false],
    ];

    /* ═══════════════════════════════════════════════════════════════
       بطاقات الإحصائيات
    ═══════════════════════════════════════════════════════════════ */
    $summaryCards = [
        ['key' => 'total_in',      'label' => 'توريد',    'icon' => 'fa-arrow-down',       'color' => 'cyan'],
        ['key' => 'total_out',     'label' => 'صادر',     'icon' => 'fa-arrow-up',         'color' => 'emerald'],
        ['key' => 'total_reserve', 'label' => 'حجز',      'icon' => 'fa-lock',             'color' => 'blue'],
        ['key' => 'total_release', 'label' => 'تحرير',    'icon' => 'fa-lock-open',        'color' => 'amber'],
        ['key' => 'total_return',  'label' => 'مرتجع',    'icon' => 'fa-undo',             'color' => 'violet'],
        ['key' => 'total_damage',  'label' => 'تالف',     'icon' => 'fa-exclamation-triangle','color' => 'rose'],
    ];

    $hasActiveFilters = request()->hasAny(['search', 'type', 'warehouse_id', 'date_from', 'date_to']);
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="space-y-3 sm:space-y-4">

            {{-- Back Link --}}
            <a href="{{ route('branch.inventory.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للمخزون</span>
            </a>

            {{-- Header --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">

                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    {{-- Product Image --}}
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                        <div class="relative w-14 h-14 sm:w-16 sm:h-16 md:w-20 md:h-20
                                    rounded-xl md:rounded-2xl
                                    overflow-hidden
                                    bg-white
                                    ring-2 ring-white
                                    shadow-lg shadow-indigo-500/30">
                            @if($product->images->isNotEmpty())
                                <img src="{{ $product->images->first()->thumbnail_url ?? $product->images->first()->original_url }}"
                                     alt="{{ $product->name }}"
                                     class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center
                                            bg-gradient-to-br from-slate-100 to-slate-200">
                                    <i class="fas fa-box text-slate-400 text-2xl"></i>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Info --}}
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl lg:text-2xl font-bold text-slate-900 tracking-tight line-clamp-1">
                            {{ $product->name }}
                        </h1>

                        <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                            @if($product->sku)
                            <span class="inline-flex items-center gap-1
                                         px-2 py-0.5
                                         bg-slate-100 border border-slate-200/70
                                         rounded-md
                                         text-[10px] sm:text-[11px] font-mono font-semibold text-slate-700">
                                <i class="fas fa-hashtag text-slate-400 text-[8px]"></i>
                                <span dir="ltr">{{ $product->sku }}</span>
                            </span>
                            @endif

                            <span class="inline-flex items-center gap-1
                                         px-2 py-0.5
                                         bg-indigo-50 border border-indigo-100
                                         rounded-md
                                         text-[10px] sm:text-[11px] font-semibold text-indigo-700">
                                <i class="fas fa-tags text-indigo-400 text-[8px]"></i>
                                <span class="tabular-nums">{{ $product->variants()->count() }} متغير</span>
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Edit Button --}}
                <a href="{{ route('branch.products.edit', $product) }}"
                   class="group shrink-0 inline-flex items-center justify-center gap-2
                          px-4 sm:px-5
                          min-h-[44px]
                          bg-white
                          border-2 border-slate-200 hover:border-indigo-300
                          text-slate-700 hover:text-indigo-600
                          font-bold text-xs sm:text-sm
                          rounded-xl
                          hover:shadow-md hover:shadow-indigo-500/5
                          hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-edit text-xs
                              group-hover:rotate-12 transition-transform duration-300"></i>
                    <span>تعديل المنتج</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. STOCK OVERVIEW
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">

            {{-- Current Stock (Featured) --}}
            <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                        shadow-xl shadow-indigo-500/30
                        p-4 sm:p-5 md:p-6">

                <div class="absolute -top-16 -end-16 w-48 h-48 bg-white/10 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-16 -start-16 w-48 h-48 bg-purple-400/20 rounded-full blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.08]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px;"></div>

                <div class="relative">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-indigo-200 uppercase tracking-[0.15em]">
                            المخزون الحالي
                        </p>
                        <div class="w-9 h-9 sm:w-10 sm:h-10
                                    rounded-xl
                                    bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-cubes text-white text-xs sm:text-sm"></i>
                        </div>
                    </div>

                    <p class="text-3xl sm:text-4xl md:text-5xl font-bold text-white tabular-nums tracking-tight leading-none">
                        {{ number_format($currentStock) }}
                    </p>

                    <p class="text-[10px] sm:text-[11px] text-indigo-200 mt-2 flex items-center gap-1.5">
                        <i class="fas fa-warehouse text-[9px]"></i>
                        <span>وحدة في جميع المستودعات</span>
                    </p>
                </div>
            </div>

            {{-- Reserved --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-amber-300 hover:shadow-lg hover:shadow-amber-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5 md:p-6
                        transition-all duration-300">

                <div class="flex items-center justify-between mb-3">
                    <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                        المحجوز حالياً
                    </p>
                    <div class="w-9 h-9 sm:w-10 sm:h-10
                                rounded-xl
                                bg-gradient-to-br from-amber-50 to-amber-100
                                ring-1 ring-amber-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 group-hover:ring-amber-300
                                transition-all duration-300">
                        <i class="fas fa-lock text-amber-600 text-xs sm:text-sm"></i>
                    </div>
                </div>

                <p class="text-2xl sm:text-3xl md:text-4xl font-bold text-slate-900 tabular-nums tracking-tight leading-none">
                    {{ number_format($currentReserved) }}
                </p>

                <p class="text-[10px] sm:text-[11px] text-amber-600 mt-2 flex items-center gap-1.5">
                    <i class="fas fa-clock text-[9px]"></i>
                    <span>لطلبات قيد التنفيذ</span>
                </p>
            </div>

            {{-- Available --}}
            @php $availableColor = $currentAvailable > 0 ? 'emerald' : 'rose'; @endphp
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-{{ $availableColor }}-300 hover:shadow-lg hover:shadow-{{ $availableColor }}-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5 md:p-6
                        transition-all duration-300">

                <div class="flex items-center justify-between mb-3">
                    <p class="text-[10px] sm:text-[11px] md:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                        المتاح للبيع
                    </p>
                    <div class="w-9 h-9 sm:w-10 sm:h-10
                                rounded-xl
                                bg-gradient-to-br from-{{ $availableColor }}-50 to-{{ $availableColor }}-100
                                ring-1 ring-{{ $availableColor }}-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 group-hover:ring-{{ $availableColor }}-300
                                transition-all duration-300">
                        <i class="fas {{ $currentAvailable > 0 ? 'fa-check' : 'fa-times' }} text-{{ $availableColor }}-600 text-xs sm:text-sm"></i>
                    </div>
                </div>

                <p class="text-2xl sm:text-3xl md:text-4xl font-bold tabular-nums tracking-tight leading-none text-{{ $availableColor }}-600">
                    {{ number_format($currentAvailable) }}
                </p>

                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-2 flex items-center gap-1.5">
                    <i class="fas fa-calculator text-[9px]"></i>
                    <span>المخزون − المحجوز</span>
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             3. MOVEMENT SUMMARY
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">

                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-md shadow-indigo-500/30
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-chart-bar text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            ملخص الحركات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ number_format($summary['total_movements']) }} حركة إجمالاً
                        </p>
                    </div>
                </div>
            </div>

            {{-- 6 Summary Cards --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6
                        divide-x divide-y sm:divide-y lg:divide-y-0
                        divide-slate-100">
                @foreach($summaryCards as $card)
                @php
                    $value = $summary[$card['key']] ?? 0;
                @endphp
                <div class="group p-3 sm:p-4 lg:p-5
                            hover:bg-slate-50/70
                            transition-colors duration-200">

                    <div class="flex items-center gap-2 mb-2">
                        <div class="w-7 h-7 sm:w-8 sm:h-8
                                    rounded-lg
                                    bg-gradient-to-br from-{{ $card['color'] }}-50 to-{{ $card['color'] }}-100
                                    ring-1 ring-{{ $card['color'] }}-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105
                                    transition-transform duration-300">
                            <i class="fas {{ $card['icon'] }} text-{{ $card['color'] }}-600 text-[10px]"></i>
                        </div>
                        <span class="text-[10px] sm:text-[11px] text-slate-500 font-semibold truncate">
                            {{ $card['label'] }}
                        </span>
                    </div>

                    <p class="text-base sm:text-lg md:text-xl font-bold text-{{ $card['color'] }}-700
                              tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($value) }}
                    </p>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             4. FILTERS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                    p-4 sm:p-5">

            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                            ring-1 ring-indigo-200/50
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-sliders-h text-indigo-600 text-xs"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">تصفية الحركات</h2>
                @if($hasActiveFilters)
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse"></span>
                @endif
            </div>

            <form method="GET" action="{{ route('branch.inventory.product-movements', $product) }}">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">

                    {{-- Search --}}
                    <div class="lg:col-span-2">
                        <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="fas fa-search text-slate-400 text-[10px] me-1"></i>
                            البحث
                        </label>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="رقم المرجع أو ملاحظة..."
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[44px]
                                      text-xs sm:text-sm
                                      border border-slate-200 rounded-xl
                                      bg-slate-50
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                      transition-all duration-200">
                    </div>

                    {{-- Type --}}
                    <div>
                        <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="fas fa-tag text-slate-400 text-[10px] me-1"></i>
                            النوع
                        </label>
                        <select name="type"
                                class="w-full px-3 sm:px-4 py-3
                                       min-h-[44px]
                                       text-xs sm:text-sm
                                       border border-slate-200 rounded-xl
                                       bg-slate-50
                                       focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                       transition-all duration-200">
                            <option value="">الكل</option>
                            @foreach($typeConfig as $key => $cfg)
                            <option value="{{ $key }}" @selected(request('type') == $key)>
                                {{ $cfg['label'] }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Warehouse --}}
                    <div>
                        <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="fas fa-warehouse text-slate-400 text-[10px] me-1"></i>
                            المستودع
                        </label>
                        <select name="warehouse_id"
                                class="w-full px-3 sm:px-4 py-3
                                       min-h-[44px]
                                       text-xs sm:text-sm
                                       border border-slate-200 rounded-xl
                                       bg-slate-50
                                       focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                       transition-all duration-200">
                            <option value="">الكل</option>
                            @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected(request('warehouse_id') == $warehouse->id)>
                                {{ $warehouse->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Date From --}}
                    <div>
                        <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="far fa-calendar text-slate-400 text-[10px] me-1"></i>
                            من
                        </label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[44px]
                                      text-xs sm:text-sm
                                      border border-slate-200 rounded-xl
                                      bg-slate-50
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                      transition-all duration-200">
                    </div>

                    {{-- Date To --}}
                    <div>
                        <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                            <i class="far fa-calendar text-slate-400 text-[10px] me-1"></i>
                            إلى
                        </label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                               class="w-full px-3 sm:px-4 py-3
                                      min-h-[44px]
                                      text-xs sm:text-sm
                                      border border-slate-200 rounded-xl
                                      bg-slate-50
                                      focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                      transition-all duration-200">
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-2 mt-4 pt-4 border-t border-slate-100">
                    <button type="submit"
                            class="group inline-flex items-center justify-center gap-2
                                   min-h-[44px]
                                   px-4 sm:px-5
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white
                                   font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-md shadow-indigo-500/30
                                   hover:shadow-lg
                                   active:scale-95
                                   transition-all duration-200">
                        <i class="fas fa-filter text-xs
                                  group-hover:rotate-12 transition-transform duration-300"></i>
                        <span>تصفية</span>
                    </button>

                    @if($hasActiveFilters)
                    <a href="{{ route('branch.inventory.product-movements', $product) }}"
                       class="inline-flex items-center justify-center gap-2
                              min-h-[44px]
                              px-4 sm:px-5
                              bg-slate-100 hover:bg-slate-200
                              text-slate-700
                              font-bold text-xs sm:text-sm
                              rounded-xl
                              active:scale-95
                              transition-all duration-200">
                        <i class="fas fa-times text-xs"></i>
                        <span>مسح الفلاتر</span>
                    </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             5. MOVEMENTS TABLE / CARDS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">

                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg
                                bg-gradient-to-br from-indigo-50 to-indigo-100
                                ring-1 ring-indigo-200/50
                                flex items-center justify-center shrink-0">
                        <i class="fas fa-list-ul text-indigo-600 text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            سجل الحركات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $movements->total() }} حركة
                        </p>
                    </div>
                </div>
            </div>

            {{-- ═══ Desktop: Table (lg+) ═══ --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">النوع</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الكمية</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">قبل</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">بعد</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المستودع</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">التكلفة</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المورد</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">المرجع</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($movements as $movement)
                        @php
                            $cfg = $typeConfig[$movement->type] ?? [
                                'label' => $movement->type,
                                'color' => 'slate',
                                'icon'  => 'fa-circle',
                                'positive' => false,
                            ];
                            $isPositive = $cfg['positive'];
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            {{-- Type --}}
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-{{ $cfg['color'] }}-50
                                             border border-{{ $cfg['color'] }}-200/60
                                             text-{{ $cfg['color'] }}-700
                                             rounded-full
                                             text-[11px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $cfg['icon'] }} text-[9px]"></i>
                                    <span>{{ $cfg['label'] }}</span>
                                </span>
                            </td>

                            {{-- Quantity --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center gap-0.5
                                             font-bold tabular-nums text-sm
                                             {{ $isPositive ? 'text-emerald-600' : 'text-rose-600' }}">
                                    <span>{{ $isPositive ? '+' : '−' }}</span>
                                    <span>{{ number_format(abs($movement->quantity)) }}</span>
                                </span>
                            </td>

                            {{-- Before --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-slate-500 tabular-nums text-sm">
                                    {{ number_format($movement->quantity_before) }}
                                </span>
                            </td>

                            {{-- After --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center
                                             min-w-[52px]
                                             px-2.5 py-1
                                             bg-slate-50 border border-slate-200/70
                                             rounded-lg
                                             font-bold text-slate-900 text-sm tabular-nums">
                                    {{ number_format($movement->quantity_after) }}
                                </span>
                            </td>

                            {{-- Warehouse --}}
                            <td class="px-5 py-3.5">
                                @if($movement->inventory?->warehouse)
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-indigo-50 border border-indigo-100
                                             text-indigo-700
                                             rounded-lg
                                             text-[11px] font-medium truncate max-w-[160px]">
                                    <i class="fas fa-warehouse text-indigo-400 text-[9px]"></i>
                                    <span class="truncate">{{ $movement->inventory->warehouse->name }}</span>
                                </span>
                                @else
                                <span class="text-slate-400 text-sm">—</span>
                                @endif
                            </td>

                            {{-- Cost --}}
                            <td class="px-5 py-3.5 text-end">
                                @if($movement->total_cost)
                                <span class="font-semibold text-slate-900 tabular-nums text-sm">
                                    {{ number_format($movement->total_cost, 2) }}
                                    <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                                </span>
                                @else
                                <span class="text-slate-400 text-sm">—</span>
                                @endif
                            </td>

                            {{-- Supplier --}}
                            <td class="px-5 py-3.5">
                                <span class="text-slate-700 text-sm truncate max-w-[140px] block">
                                    {{ $movement->supplier?->name ?? '—' }}
                                </span>
                            </td>

                            {{-- Reference --}}
                            <td class="px-5 py-3.5">
                                @if($movement->reference_type && $movement->reference_id)
                                <span class="inline-block
                                             font-mono text-[10px]
                                             bg-slate-100 border border-slate-200/70
                                             px-2 py-1 rounded
                                             text-slate-700
                                             max-w-[140px] truncate">
                                    {{ $movement->reference_type }}#{{ $movement->reference_id }}
                                </span>
                                @else
                                <span class="text-slate-400 text-sm">—</span>
                                @endif
                            </td>

                            {{-- Date --}}
                            <td class="px-5 py-3.5">
                                <div class="text-[11px] text-slate-600 tabular-nums">
                                    {{ $movement->created_at->locale('ar')->translatedFormat('d M Y') }}
                                </div>
                                <div class="text-[10px] text-slate-400 tabular-nums mt-0.5">
                                    {{ $movement->created_at->format('h:i A') }}
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl
                                            ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-history text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-semibold text-sm">
                                    {{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد حركات لهذا المنتج بعد' }}
                                </p>
                                <p class="text-slate-500 text-xs mt-1">
                                    {{ $hasActiveFilters
                                        ? 'جرّب تعديل الفلاتر'
                                        : 'ستظهر الحركات هنا عند إضافة المخزون أو البيع' }}
                                </p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ═══ Mobile/Tablet: Cards (< lg) ═══ --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($movements as $movement)
                @php
                    $cfg = $typeConfig[$movement->type] ?? [
                        'label' => $movement->type,
                        'color' => 'slate',
                        'icon'  => 'fa-circle',
                        'positive' => false,
                    ];
                    $isPositive = $cfg['positive'];
                @endphp

                <div class="p-3.5 sm:p-4 space-y-3">

                    {{-- Header: type + date --}}
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex items-center gap-1.5
                                     px-2.5 py-1
                                     bg-{{ $cfg['color'] }}-50
                                     border border-{{ $cfg['color'] }}-200/60
                                     text-{{ $cfg['color'] }}-700
                                     rounded-full
                                     text-[10px] sm:text-xs font-bold">
                            <i class="fas {{ $cfg['icon'] }} text-[9px]"></i>
                            <span>{{ $cfg['label'] }}</span>
                        </span>

                        <div class="text-end shrink-0">
                            <p class="text-[10px] sm:text-[11px] text-slate-500 tabular-nums">
                                {{ $movement->created_at->locale('ar')->translatedFormat('d M Y') }}
                            </p>
                            <p class="text-[9px] sm:text-[10px] text-slate-400 tabular-nums mt-0.5">
                                {{ $movement->created_at->format('h:i A') }}
                            </p>
                        </div>
                    </div>

                    {{-- Stats Row: 3 mini cards --}}
                    <div class="grid grid-cols-3 gap-2">
                        {{-- Quantity --}}
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5 text-center">
                            <p class="text-[9px] sm:text-[10px] text-slate-500 mb-0.5">الكمية</p>
                            <p class="font-bold tabular-nums text-sm sm:text-base
                                      {{ $isPositive ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $isPositive ? '+' : '−' }}{{ number_format(abs($movement->quantity)) }}
                            </p>
                        </div>

                        {{-- Before --}}
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5 text-center">
                            <p class="text-[9px] sm:text-[10px] text-slate-500 mb-0.5">قبل</p>
                            <p class="font-bold text-slate-700 tabular-nums text-sm sm:text-base">
                                {{ number_format($movement->quantity_before) }}
                            </p>
                        </div>

                        {{-- After --}}
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5 text-center">
                            <p class="text-[9px] sm:text-[10px] text-slate-500 mb-0.5">بعد</p>
                            <p class="font-bold text-slate-900 tabular-nums text-sm sm:text-base">
                                {{ number_format($movement->quantity_after) }}
                            </p>
                        </div>
                    </div>

                    {{-- Tags: warehouse + supplier + cost --}}
                    <div class="flex items-center gap-1.5 flex-wrap">
                        @if($movement->inventory?->warehouse)
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5
                                     bg-indigo-50 border border-indigo-100
                                     text-indigo-700
                                     rounded-md
                                     text-[9px] sm:text-[10px] font-medium truncate max-w-[140px]">
                            <i class="fas fa-warehouse text-indigo-400 text-[8px]"></i>
                            <span class="truncate">{{ $movement->inventory->warehouse->name }}</span>
                        </span>
                        @endif

                        @if($movement->supplier?->name)
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5
                                     bg-slate-100 border border-slate-200/70
                                     text-slate-700
                                     rounded-md
                                     text-[9px] sm:text-[10px] font-medium truncate max-w-[140px]">
                            <i class="fas fa-truck text-slate-400 text-[8px]"></i>
                            <span class="truncate">{{ $movement->supplier->name }}</span>
                        </span>
                        @endif

                        @if($movement->total_cost)
                        <span class="inline-flex items-center gap-1
                                     px-2 py-0.5
                                     bg-emerald-50 border border-emerald-100
                                     text-emerald-700
                                     rounded-md
                                     text-[9px] sm:text-[10px] font-bold tabular-nums">
                            <i class="fas fa-coins text-emerald-400 text-[8px]"></i>
                            <span>{{ number_format($movement->total_cost, 2) }} ر.س</span>
                        </span>
                        @endif
                    </div>

                    {{-- Reference --}}
                    @if($movement->reference_type && $movement->reference_id)
                    <div class="pt-2 border-t border-dashed border-slate-200">
                        <p class="text-[9px] sm:text-[10px] text-slate-500 mb-1">المرجع</p>
                        <span class="inline-block
                                     font-mono text-[10px] sm:text-[11px]
                                     bg-slate-100 border border-slate-200/70
                                     px-2 py-1 rounded
                                     text-slate-700
                                     truncate max-w-full">
                            {{ $movement->reference_type }}#{{ $movement->reference_id }}
                        </span>
                    </div>
                    @endif
                </div>
                @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-14 h-14 mx-auto mb-3
                                bg-gradient-to-br from-slate-100 to-slate-200
                                rounded-2xl
                                ring-1 ring-slate-200/50
                                flex items-center justify-center">
                        <i class="fas fa-history text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-semibold text-sm">
                        {{ $hasActiveFilters ? 'لا توجد نتائج مطابقة' : 'لا توجد حركات لهذا المنتج بعد' }}
                    </p>
                    <p class="text-slate-500 text-xs mt-1">
                        {{ $hasActiveFilters
                            ? 'جرّب تعديل الفلاتر'
                            : 'ستظهر الحركات هنا عند إضافة المخزون أو البيع' }}
                    </p>
                </div>
                @endforelse
            </div>

            {{-- ═══ Pagination ═══ --}}
            @if($movements->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $movements->withQueryString()->links() }}
            </div>
            @endif
        </div>

    </div>
</div>
@endsection