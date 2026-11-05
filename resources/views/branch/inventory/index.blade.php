{{-- resources/views/branch/inventory/index.blade.php --}}
@extends('layouts.app')
@section('title', 'المخزون')

@php
    /* ═══════════════════════════════════════════════════════════════
       الإحصائيات
    ═══════════════════════════════════════════════════════════════ */
    $totalQuantity  = $inventory->sum('quantity');
    $totalReserved  = $inventory->sum('reserved_quantity');
    $totalAvailable = $totalQuantity - $totalReserved;

    $lowStockCount = $inventory->where('available_quantity', '>', 0)->filter(function ($item) {
        return $item->low_stock_threshold && $item->available_quantity <= $item->low_stock_threshold;
    })->count();

    $hasActiveFilters = request()->hasAny(['warehouse_id', 'search', 'stock_status']);

    /* ═══════════════════════════════════════════════════════════════
       بطاقات الإحصائيات
    ═══════════════════════════════════════════════════════════════ */
    $stats = [
        [
            'value'  => $totalQuantity,
            'label'  => 'إجمالي الكمية',
            'icon'   => 'fa-cubes',
            'color'  => 'indigo',
        ],
        [
            'value'  => $totalReserved,
            'label'  => 'محجوز',
            'icon'   => 'fa-lock',
            'color'  => 'amber',
        ],
        [
            'value'  => $totalAvailable,
            'label'  => 'متاح',
            'icon'   => 'fa-check',
            'color'  => 'emerald',
        ],
        [
            'value'  => $lowStockCount,
            'label'  => 'مخزون منخفض',
            'icon'   => 'fa-exclamation-triangle',
            'color'  => 'rose',
            'pulse'  => $lowStockCount > 0,
        ],
    ];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14
                                rounded-xl md:rounded-2xl
                                bg-gradient-to-br from-indigo-500 to-purple-600
                                shadow-lg shadow-indigo-500/30
                                flex items-center justify-center">
                        <i class="fas fa-cubes text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        المخزون
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-warehouse text-slate-400 text-[10px]"></i>
                        <span>إدارة كميات المنتجات والمتغيرات عبر المستودعات</span>
                    </p>
                </div>
            </div>

            <a href="{{ route('branch.inventory.create') }}"
               class="group shrink-0 inline-flex items-center justify-center gap-2
                      px-4 sm:px-5
                      min-h-[44px]
                      bg-gradient-to-l from-indigo-600 to-purple-600
                      hover:from-indigo-700 hover:to-purple-700
                      text-white
                      font-bold text-xs sm:text-sm
                      rounded-xl
                      shadow-md shadow-indigo-500/30
                      hover:shadow-lg hover:-translate-y-0.5
                      transition-all duration-300">
                <i class="fas fa-plus text-xs
                          group-hover:rotate-90 transition-transform duration-300"></i>
                <span>إضافة مخزون</span>
            </a>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. MESSAGES
        ═══════════════════════════════════════════════════════════════ --}}
        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-emerald-50 to-teal-50
                    border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-emerald-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600
                            shadow-md shadow-emerald-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-emerald-900">
                    {{ session('success') }}
                </p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-red-50 to-rose-50
                    border border-red-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-red-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-500 to-rose-600
                            shadow-md shadow-red-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-red-900">
                    {{ session('error') }}
                </p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             3. STATS GRID
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3 md:gap-4 lg:gap-5">
            @foreach($stats as $stat)
            <div class="group relative bg-white rounded-xl md:rounded-2xl
                        p-3 sm:p-4 md:p-5 lg:p-6
                        border border-slate-200/70
                        hover:border-{{ $stat['color'] }}-300
                        hover:shadow-lg hover:shadow-{{ $stat['color'] }}-500/5
                        hover:-translate-y-0.5
                        transition-all duration-300">
                <div class="flex items-start justify-between mb-2 sm:mb-3">
                    <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                rounded-lg md:rounded-xl
                                bg-gradient-to-br from-{{ $stat['color'] }}-50 to-{{ $stat['color'] }}-100
                                ring-1 ring-{{ $stat['color'] }}-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 group-hover:ring-{{ $stat['color'] }}-300
                                transition-all duration-300">
                        <i class="fas {{ $stat['icon'] }} text-{{ $stat['color'] }}-600 text-xs sm:text-sm md:text-base"></i>
                    </div>
                    @if(!empty($stat['pulse']))
                    <span class="relative flex w-2 h-2">
                        <span class="absolute inline-flex w-full h-full rounded-full bg-{{ $stat['color'] }}-400 opacity-75 animate-ping"></span>
                        <span class="relative inline-flex rounded-full w-2 h-2 bg-{{ $stat['color'] }}-400"></span>
                    </span>
                    @else
                    <span class="w-1.5 h-1.5 rounded-full bg-{{ $stat['color'] }}-400/40 group-hover:bg-{{ $stat['color'] }}-400 transition-colors"></span>
                    @endif
                </div>
                <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                    {{ number_format($stat['value']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">
                    {{ $stat['label'] }}
                </p>
            </div>
            @endforeach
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
                <h2 class="font-bold text-slate-900 text-xs sm:text-sm">تصفية المخزون</h2>
                @if($hasActiveFilters)
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse"></span>
                @endif
            </div>

            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">

                {{-- المستودع --}}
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
                        <option value="">كل المستودعات</option>
                        @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                            {{ $warehouse->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                {{-- البحث --}}
                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-search text-slate-400 text-[10px] me-1"></i>
                        البحث
                    </label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="اسم المنتج أو SKU"
                           class="w-full px-3 sm:px-4 py-3
                                  min-h-[44px]
                                  text-xs sm:text-sm
                                  border border-slate-200 rounded-xl
                                  bg-slate-50
                                  focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                  transition-all duration-200">
                </div>

                {{-- حالة المخزون --}}
                <div>
                    <label class="block text-[10px] sm:text-xs font-semibold text-slate-600 mb-1.5">
                        <i class="fas fa-tag text-slate-400 text-[10px] me-1"></i>
                        حالة المخزون
                    </label>
                    <select name="stock_status"
                            class="w-full px-3 sm:px-4 py-3
                                   min-h-[44px]
                                   text-xs sm:text-sm
                                   border border-slate-200 rounded-xl
                                   bg-slate-50
                                   focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500
                                   transition-all duration-200">
                        <option value="">الكل</option>
                        <option value="in_stock"     {{ request('stock_status') == 'in_stock'     ? 'selected' : '' }}>متوفر</option>
                        <option value="low_stock"    {{ request('stock_status') == 'low_stock'    ? 'selected' : '' }}>منخفض</option>
                        <option value="out_of_stock" {{ request('stock_status') == 'out_of_stock' ? 'selected' : '' }}>نفد</option>
                    </select>
                </div>

                {{-- الأزرار --}}
                <div class="flex items-end gap-2">
                    <button type="submit"
                            class="group flex-1 inline-flex items-center justify-center gap-2
                                   min-h-[44px]
                                   px-4
                                   bg-gradient-to-l from-indigo-600 to-purple-600
                                   hover:from-indigo-700 hover:to-purple-700
                                   text-white
                                   font-bold text-xs sm:text-sm
                                   rounded-xl
                                   shadow-md shadow-indigo-500/30
                                   hover:shadow-lg
                                   active:scale-95
                                   transition-all duration-200">
                        <i class="fas fa-filter text-xs"></i>
                        <span>تصفية</span>
                    </button>

                    @if($hasActiveFilters)
                    <a href="{{ route('branch.inventory.index') }}"
                       class="inline-flex items-center justify-center
                              w-11 h-11
                              bg-slate-100 hover:bg-slate-200
                              text-slate-700
                              rounded-xl
                              active:scale-95
                              transition-all duration-200"
                       title="مسح الفلاتر"
                       aria-label="مسح الفلاتر">
                        <i class="fas fa-times text-xs"></i>
                    </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             5. INVENTORY — DESKTOP TABLE
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- ═══ Desktop Table (lg+) ═══ --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gradient-to-l from-slate-50 to-white border-b border-slate-100">
                            <th class="px-5 py-3.5 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                المنتج
                            </th>
                            <th class="px-5 py-3.5 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                المتغير
                            </th>
                            <th class="px-5 py-3.5 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                المستودع
                            </th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                الكمية
                            </th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                محجوز
                            </th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                متاح
                            </th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                الحالة
                            </th>
                            <th class="px-5 py-3.5 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                إجراءات
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($inventory as $item)
                        @php
                            $available = $item->available_quantity;
                            $threshold = $item->low_stock_threshold;

                            if ($available <= 0) {
                                $statusLabel = 'نفد';
                                $statusColor = 'rose';
                                $statusIcon  = 'fa-times-circle';
                            } elseif ($threshold && $available <= $threshold) {
                                $statusLabel = 'منخفض';
                                $statusColor = 'amber';
                                $statusIcon  = 'fa-exclamation-triangle';
                            } else {
                                $statusLabel = 'متوفر';
                                $statusColor = 'emerald';
                                $statusIcon  = 'fa-check-circle';
                            }
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            {{-- Product --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 md:w-12 md:h-12 shrink-0
                                                rounded-xl overflow-hidden
                                                bg-slate-100
                                                ring-1 ring-slate-200/50">
                                        <img src="{{ $item->product->primary_image_url ?? 'https://placehold.co/48x48' }}"
                                             alt="{{ $item->product->name ?? '' }}"
                                             class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-slate-900 text-sm truncate tracking-tight">
                                            {{ $item->product->name ?? '—' }}
                                        </p>
                                        <p class="text-[11px] text-slate-400 font-mono truncate mt-0.5">
                                            SKU: {{ $item->product->sku ?? '—' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- Variant --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-slate-100 text-slate-700
                                             rounded-lg
                                             text-[11px] font-medium truncate max-w-[160px]">
                                    <i class="fas fa-tag text-slate-400 text-[9px]"></i>
                                    <span class="truncate">{{ $item->variant->option_summary ?? '—' }}</span>
                                </span>
                            </td>

                            {{-- Warehouse --}}
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-indigo-50 text-indigo-700
                                             border border-indigo-100
                                             rounded-lg
                                             text-[11px] font-medium truncate max-w-[160px]">
                                    <i class="fas fa-warehouse text-indigo-400 text-[9px]"></i>
                                    <span class="truncate">{{ $item->warehouse->name }}</span>
                                </span>
                            </td>

                            {{-- Quantity --}}
                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center justify-center
                                             min-w-[52px]
                                             px-2.5 py-1
                                             bg-slate-50
                                             border border-slate-200/70
                                             rounded-lg
                                             font-bold text-slate-900 text-sm tabular-nums">
                                    {{ number_format($item->quantity) }}
                                </span>
                            </td>

                            {{-- Reserved --}}
                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center justify-center
                                             min-w-[52px]
                                             px-2.5 py-1
                                             bg-amber-50
                                             border border-amber-100
                                             rounded-lg
                                             font-bold text-amber-700 text-sm tabular-nums">
                                    {{ number_format($item->reserved_quantity) }}
                                </span>
                            </td>

                            {{-- Available --}}
                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center justify-center
                                             min-w-[52px]
                                             px-2.5 py-1
                                             bg-{{ $statusColor }}-50
                                             border border-{{ $statusColor }}-100
                                             rounded-lg
                                             font-bold text-{{ $statusColor }}-700 text-sm tabular-nums">
                                    {{ number_format($available) }}
                                </span>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4 text-center">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700
                                             rounded-full
                                             text-[11px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $statusIcon }} text-[9px]"></i>
                                    <span>{{ $statusLabel }}</span>
                                </span>
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4 text-end">
                                @if($item->product)
                                {{-- ✅ تمرير كائن المنتج كاملاً + variant_id --}}
                                <a href="{{ route('branch.inventory.product-movements', [
                                    'product'    => $item->product,
                                    'variant_id' => $item->variant_id,
                                ]) }}" 
                                   class="group/btn inline-flex items-center justify-center gap-1.5
                                          min-h-[40px]
                                          px-3
                                          bg-indigo-50 hover:bg-indigo-100
                                          text-indigo-700
                                          border border-indigo-100 hover:border-indigo-200
                                          font-bold text-[11px]
                                          rounded-lg
                                          active:scale-95
                                          transition-all duration-200 whitespace-nowrap">
                                    <i class="fas fa-history text-[10px]
                                              group-hover/btn:rotate-[-90deg] transition-transform duration-300"></i>
                                    <span>حركات المنتج</span>
                                </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl
                                            ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-box-open text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-semibold text-sm">لا يوجد مخزون مطابق</p>
                                <p class="text-slate-500 text-xs mt-1">
                                    @if($hasActiveFilters)
                                    جرب تغيير معايير البحث
                                    @else
                                    ابدأ بإضافة مخزون جديد
                                    @endif
                                </p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ═══ Mobile/Tablet Cards (< lg) ═══ --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($inventory as $item)
                @php
                    $available = $item->available_quantity;
                    $threshold = $item->low_stock_threshold;

                    if ($available <= 0) {
                        $statusLabel = 'نفد';
                        $statusColor = 'rose';
                        $statusIcon  = 'fa-times-circle';
                    } elseif ($threshold && $available <= $threshold) {
                        $statusLabel = 'منخفض';
                        $statusColor = 'amber';
                        $statusIcon  = 'fa-exclamation-triangle';
                    } else {
                        $statusLabel = 'متوفر';
                        $statusColor = 'emerald';
                        $statusIcon  = 'fa-check-circle';
                    }
                @endphp

                <div class="p-3.5 sm:p-4 space-y-3">

                    {{-- Header: image + product + status --}}
                    <div class="flex items-start gap-3">
                        <div class="w-14 h-14 sm:w-16 sm:h-16 shrink-0
                                    rounded-xl overflow-hidden
                                    bg-slate-100
                                    ring-1 ring-slate-200/50">
                            <img src="{{ $item->product->primary_image_url ?? 'https://placehold.co/64x64' }}"
                                 alt="{{ $item->product->name ?? '' }}"
                                 class="w-full h-full object-cover">
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <p class="font-semibold text-slate-900 text-xs sm:text-sm
                                          line-clamp-2 leading-tight tracking-tight">
                                    {{ $item->product->name ?? '—' }}
                                </p>
                                <span class="shrink-0 inline-flex items-center gap-1
                                             px-2 py-0.5
                                             bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700
                                             rounded-full
                                             text-[9px] sm:text-[10px] font-bold">
                                    <i class="fas {{ $statusIcon }} text-[8px]"></i>
                                    <span>{{ $statusLabel }}</span>
                                </span>
                            </div>

                            <p class="text-[10px] sm:text-[11px] text-slate-400 font-mono truncate">
                                SKU: {{ $item->product->sku ?? '—' }}
                            </p>

                            {{-- Tags: variant + warehouse --}}
                            <div class="flex items-center gap-1.5 flex-wrap mt-2">
                                @if($item->variant && $item->variant->option_summary)
                                <span class="inline-flex items-center gap-1
                                             px-2 py-0.5
                                             bg-slate-100 text-slate-700
                                             rounded-md
                                             text-[9px] sm:text-[10px] font-medium truncate max-w-[140px]">
                                    <i class="fas fa-tag text-slate-400 text-[8px]"></i>
                                    <span class="truncate">{{ $item->variant->option_summary }}</span>
                                </span>
                                @endif

                                <span class="inline-flex items-center gap-1
                                             px-2 py-0.5
                                             bg-indigo-50 text-indigo-700
                                             border border-indigo-100
                                             rounded-md
                                             text-[9px] sm:text-[10px] font-medium truncate max-w-[140px]">
                                    <i class="fas fa-warehouse text-indigo-400 text-[8px]"></i>
                                    <span class="truncate">{{ $item->warehouse->name }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Stats Row: 3 mini cards --}}
                    <div class="grid grid-cols-3 gap-2">
                        {{-- Quantity --}}
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5 text-center">
                            <p class="text-[9px] sm:text-[10px] text-slate-500 mb-0.5">الكمية</p>
                            <p class="font-bold text-slate-900 tabular-nums text-sm sm:text-base">
                                {{ number_format($item->quantity) }}
                            </p>
                        </div>

                        {{-- Reserved --}}
                        <div class="bg-amber-50 rounded-lg border border-amber-100 p-2.5 text-center">
                            <p class="text-[9px] sm:text-[10px] text-amber-700 mb-0.5">محجوز</p>
                            <p class="font-bold text-amber-700 tabular-nums text-sm sm:text-base">
                                {{ number_format($item->reserved_quantity) }}
                            </p>
                        </div>

                        {{-- Available --}}
                        <div class="bg-{{ $statusColor }}-50 rounded-lg border border-{{ $statusColor }}-100 p-2.5 text-center">
                            <p class="text-[9px] sm:text-[10px] text-{{ $statusColor }}-700 mb-0.5">متاح</p>
                            <p class="font-bold text-{{ $statusColor }}-700 tabular-nums text-sm sm:text-base">
                                {{ number_format($available) }}
                            </p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    @if($item->product)
                    {{-- ✅ تمرير كائن المنتج كاملاً + variant_id --}}
                    <a href="{{ route('branch.inventory.product-movements', [
                        'product'    => $item->product,
                        'variant_id' => $item->variant_id,
                    ]) }}"
                       class="group/btn flex items-center justify-center gap-2
                              w-full
                              min-h-[44px]
                              bg-indigo-50 hover:bg-indigo-100
                              text-indigo-700
                              border border-indigo-100 hover:border-indigo-200
                              font-bold text-xs sm:text-sm
                              rounded-xl
                              active:scale-95
                              transition-all duration-200">
                        <i class="fas fa-history text-xs
                                  group-hover/btn:rotate-[-90deg] transition-transform duration-300"></i>
                        <span>عرض حركات المنتج</span>
                    </a>
                    @endif
                </div>
                @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-14 h-14 mx-auto mb-3
                                bg-gradient-to-br from-slate-100 to-slate-200
                                rounded-2xl
                                ring-1 ring-slate-200/50
                                flex items-center justify-center">
                        <i class="fas fa-box-open text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-semibold text-sm">لا يوجد مخزون مطابق</p>
                    <p class="text-slate-500 text-xs mt-1">
                        @if($hasActiveFilters)
                        جرب تغيير معايير البحث
                        @else
                        ابدأ بإضافة مخزون جديد
                        @endif
                    </p>
                </div>
                @endforelse
            </div>

            {{-- ═══ Pagination ═══ --}}
            @if($inventory->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $inventory->links() }}
            </div>
            @endif
        </div>

    </div>
</div>
@endsection