{{-- resources/views/admin/products/index.blade.php --}}
@extends('layouts.app')
@section('title', 'إدارة المنتجات')

@php
    /* ═══════════════════════════════════════════════════════════════
       تسميات وألوان الحالات
    ═══════════════════════════════════════════════════════════════ */
    $statusConfig = [
        'active'         => ['label' => 'نشط',              'color' => 'emerald', 'icon' => 'fa-check-circle'],
        'draft'          => ['label' => 'مسودة',            'color' => 'slate',   'icon' => 'fa-pen'],
        'pending_review' => ['label' => 'بانتظار المراجعة', 'color' => 'amber',   'icon' => 'fa-clock'],
    ];

    /* ─── الإحصائيات (إن كانت متاحة) ─── */
    $totalCount    = method_exists($products, 'total') ? $products->total() : $products->count();
    $activeCount   = $products->where('status', 'active')->count();
    $draftCount    = $products->where('status', 'draft')->count();
    $pendingCount  = $products->where('status', 'pending_review')->count();

    $stats = [
        ['label' => 'الإجمالي',           'value' => $totalCount,   'icon' => 'fa-box',           'color' => 'indigo'],
        ['label' => 'نشطة',                'value' => $activeCount,  'icon' => 'fa-check-circle',  'color' => 'emerald'],
        ['label' => 'بانتظار المراجعة',   'value' => $pendingCount, 'icon' => 'fa-clock',         'color' => 'amber',  'pulse' => $pendingCount > 0],
        ['label' => 'مسودات',              'value' => $draftCount,   'icon' => 'fa-pen',           'color' => 'slate'],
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
                        <i class="fas fa-box text-white text-base sm:text-lg md:text-xl"></i>
                    </div>
                </div>

                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight truncate">
                        إدارة المنتجات
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-store text-slate-400 text-[10px]"></i>
                        <span>جميع منتجات المتاجر</span>
                        @if($totalCount > 0)
                        <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-medium text-slate-600">{{ number_format($totalCount) }} منتج</span>
                        @endif
                    </p>
                </div>
            </div>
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
                    bg-gradient-to-l from-rose-50 to-red-50
                    border border-rose-200/60 p-3.5 sm:p-4">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-rose-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600
                            shadow-md shadow-rose-500/30
                            flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-xs sm:text-sm font-medium text-rose-900">
                    {{ session('error') }}
                </p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             3. STATS
        ═══════════════════════════════════════════════════════════════ --}}
        @if($totalCount > 0)
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 md:gap-4">

            {{-- Featured: Total --}}
            <div class="group relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                        shadow-xl shadow-indigo-500/30
                        p-3 sm:p-4 md:p-5">

                <div class="absolute -top-16 -end-16 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-16 -start-16 w-40 h-40 bg-purple-400/20 rounded-full blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.08]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px;"></div>

                <div class="relative">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10
                                    rounded-lg
                                    bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center shrink-0">
                            <i class="fas {{ $stats[0]['icon'] }} text-white text-xs sm:text-sm"></i>
                        </div>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-white tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($stats[0]['value']) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] text-indigo-200 mt-1 truncate">
                        {{ $stats[0]['label'] }}
                    </p>
                </div>
            </div>

            {{-- Other Stats --}}
            @foreach(array_slice($stats, 1) as $stat)
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-{{ $stat['color'] }}-300
                        hover:shadow-lg hover:shadow-{{ $stat['color'] }}-500/5
                        hover:-translate-y-0.5
                        p-3 sm:p-4 md:p-5
                        transition-all duration-300">

                <div class="flex items-start justify-between mb-2 sm:mb-3">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10
                                rounded-lg
                                bg-gradient-to-br from-{{ $stat['color'] }}-50 to-{{ $stat['color'] }}-100
                                ring-1 ring-{{ $stat['color'] }}-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 group-hover:ring-{{ $stat['color'] }}-300
                                transition-all duration-300">
                        <i class="fas {{ $stat['icon'] }} text-{{ $stat['color'] }}-600 text-xs sm:text-sm"></i>
                    </div>

                    @if(!empty($stat['pulse']))
                    <span class="relative flex w-2 h-2">
                        <span class="absolute inline-flex w-full h-full rounded-full bg-{{ $stat['color'] }}-400 opacity-75 animate-ping"></span>
                        <span class="relative inline-flex rounded-full w-2 h-2 bg-{{ $stat['color'] }}-400"></span>
                    </span>
                    @endif
                </div>

                <p class="text-lg sm:text-2xl md:text-3xl font-bold text-{{ $stat['color'] }}-600
                          tabular-nums tracking-tight leading-none truncate">
                    {{ number_format($stat['value']) }}
                </p>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-1 truncate">
                    {{ $stat['label'] }}
                </p>
            </div>
            @endforeach
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             4. PRODUCTS LIST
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
                        <i class="fas fa-list text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            قائمة المنتجات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $products->count() }} من {{ number_format($totalCount) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- ═══ Desktop Table (lg+) ═══ --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                المنتج
                            </th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                الفرع
                            </th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                السعر
                            </th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                الحالة
                            </th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                التاريخ
                            </th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                إجراءات
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                        @php
                            $status = $statusConfig[$product->status] ?? [
                                'label' => $product->status,
                                'color' => 'slate',
                                'icon'  => 'fa-circle',
                            ];
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            {{-- Product --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 md:w-12 md:h-12 shrink-0
                                                rounded-xl overflow-hidden
                                                bg-slate-100
                                                ring-1 ring-slate-200/50">
                                        <img src="{{ $product->primary_image_url }}"
                                             alt="{{ $product->name }}"
                                             class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-slate-900 text-sm truncate tracking-tight">
                                            {{ $product->name }}
                                        </p>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <span class="text-[10px] text-slate-400 font-mono tabular-nums"
                                                  dir="ltr">
                                                #{{ $product->id }}
                                            </span>
                                            @if($product->category)
                                            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                            <span class="text-[10px] text-slate-500 truncate">
                                                {{ $product->category->name }}
                                            </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Branch --}}
                            <td class="px-5 py-3.5">
                                @if($product->branch?->user?->full_name)
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                                                ring-1 ring-indigo-200/50
                                                flex items-center justify-center shrink-0">
                                        <i class="fas fa-store text-indigo-600 text-[10px]"></i>
                                    </div>
                                    <span class="text-xs text-slate-700 font-medium truncate">
                                        {{ $product->branch->user->full_name }}
                                    </span>
                                </div>
                                @else
                                <span class="text-slate-400 text-sm">—</span>
                                @endif
                            </td>

                            {{-- Price --}}
                            <td class="px-5 py-3.5 text-end">
                                <span class="inline-flex items-center gap-1
                                             px-2.5 py-1
                                             bg-gradient-to-br from-emerald-50 to-white
                                             border border-emerald-200/60
                                             rounded-lg
                                             font-bold text-emerald-700 tabular-nums tracking-tight text-sm">
                                    {{ number_format($product->price, 2) }}
                                    <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                                </span>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-{{ $status['color'] }}-100 text-{{ $status['color'] }}-700
                                             rounded-full
                                             text-[11px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $status['icon'] }} text-[9px]"></i>
                                    <span>{{ $status['label'] }}</span>
                                </span>
                            </td>

                            {{-- Date --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                                    <i class="far fa-calendar text-slate-400 text-[10px]"></i>
                                    <span class="tabular-nums">{{ $product->created_at->format('Y-m-d') }}</span>
                                </div>
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.products.show', $product) }}"
                                       class="group/btn inline-flex items-center justify-center gap-1.5
                                              min-h-[40px]
                                              px-3
                                              bg-indigo-50 hover:bg-indigo-100
                                              text-indigo-700
                                              border border-indigo-100 hover:border-indigo-200
                                              font-bold text-[11px]
                                              rounded-lg
                                              active:scale-95
                                              transition-all duration-200">
                                        <i class="fas fa-eye text-[10px]
                                                  group-hover/btn:scale-110 transition-transform duration-200"></i>
                                        <span>عرض</span>
                                    </a>

                                    @if($product->status === 'pending_review')
                                    <form action="{{ route('admin.products.approve', $product) }}"
                                          method="POST" class="inline-flex">
                                        @csrf
                                        <button type="submit"
                                                class="group/btn inline-flex items-center justify-center gap-1.5
                                                       min-h-[40px]
                                                       px-3
                                                       bg-emerald-50 hover:bg-emerald-100
                                                       text-emerald-700
                                                       border border-emerald-100 hover:border-emerald-200
                                                       font-bold text-[11px]
                                                       rounded-lg
                                                       active:scale-95
                                                       transition-all duration-200">
                                            <i class="fas fa-check text-[10px]
                                                      group-hover/btn:scale-110 transition-transform duration-200"></i>
                                            <span>موافقة</span>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl
                                            ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-box-open text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-semibold text-sm">لا توجد منتجات</p>
                                <p class="text-slate-500 text-xs mt-1">لم يتم إضافة أي منتجات بعد</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ═══ Mobile/Tablet Cards (< lg) ═══ --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($products as $product)
                @php
                    $status = $statusConfig[$product->status] ?? [
                        'label' => $product->status,
                        'color' => 'slate',
                        'icon'  => 'fa-circle',
                    ];
                @endphp

                <div class="p-3.5 sm:p-4 space-y-3">

                    {{-- Header: image + name --}}
                    <div class="flex items-start gap-3">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 shrink-0
                                    rounded-xl overflow-hidden
                                    bg-slate-100
                                    ring-1 ring-slate-200/50">
                            <img src="{{ $product->primary_image_url }}"
                                 alt="{{ $product->name }}"
                                 class="w-full h-full object-cover">
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm
                                          line-clamp-2 leading-tight tracking-tight">
                                    {{ $product->name }}
                                </p>
                                <span class="shrink-0 inline-flex items-center gap-1
                                             px-2 py-0.5
                                             bg-{{ $status['color'] }}-100 text-{{ $status['color'] }}-700
                                             rounded-full
                                             text-[9px] sm:text-[10px] font-bold whitespace-nowrap">
                                    <i class="fas {{ $status['icon'] }} text-[8px]"></i>
                                    <span>{{ $status['label'] }}</span>
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[10px] text-slate-400 font-mono tabular-nums"
                                      dir="ltr">
                                    #{{ $product->id }}
                                </span>
                                @if($product->category)
                                <span class="w-1 h-1 rounded-full bg-slate-300"></span>
                                <span class="text-[10px] text-slate-500 truncate">
                                    {{ $product->category->name }}
                                </span>
                                @endif
                            </div>

                            @if($product->branch?->user?->full_name)
                            <div class="flex items-center gap-1.5 mt-1.5">
                                <i class="fas fa-store text-indigo-400 text-[9px]"></i>
                                <span class="text-[10px] text-slate-600 truncate">
                                    {{ $product->branch->user->full_name }}
                                </span>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- Info Row --}}
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-gradient-to-br from-emerald-50/70 to-white
                                    rounded-lg border border-emerald-200/60
                                    p-2.5">
                            <p class="text-[9px] sm:text-[10px] text-emerald-700 mb-0.5">السعر</p>
                            <p class="font-bold text-emerald-700 tabular-nums text-xs sm:text-sm">
                                {{ number_format($product->price, 2) }}
                                <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                            </p>
                        </div>

                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2.5">
                            <p class="text-[9px] sm:text-[10px] text-slate-500 mb-0.5">التاريخ</p>
                            <p class="font-bold text-slate-800 tabular-nums text-xs sm:text-sm">
                                {{ $product->created_at->format('Y-m-d') }}
                            </p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ route('admin.products.show', $product) }}"
                           class="group/btn flex-1 inline-flex items-center justify-center gap-1.5
                                  min-h-[44px]
                                  px-3
                                  bg-indigo-50 hover:bg-indigo-100
                                  text-indigo-700
                                  border border-indigo-100 hover:border-indigo-200
                                  font-bold text-xs
                                  rounded-xl
                                  active:scale-95
                                  transition-all duration-200">
                            <i class="fas fa-eye text-[10px]
                                      group-hover/btn:scale-110 transition-transform duration-200"></i>
                            <span>عرض التفاصيل</span>
                        </a>

                        @if($product->status === 'pending_review')
                        <form action="{{ route('admin.products.approve', $product) }}"
                              method="POST" class="flex-1 inline-flex">
                            @csrf
                            <button type="submit"
                                    class="group/btn w-full inline-flex items-center justify-center gap-1.5
                                           min-h-[44px]
                                           px-3
                                           bg-gradient-to-br from-emerald-500 to-teal-600
                                           hover:from-emerald-600 hover:to-teal-700
                                           text-white
                                           font-bold text-xs
                                           rounded-xl
                                           shadow-md shadow-emerald-500/30
                                           hover:shadow-lg
                                           active:scale-95
                                           transition-all duration-200">
                                <i class="fas fa-check text-[10px]
                                          group-hover/btn:scale-110 transition-transform duration-200"></i>
                                <span>موافقة</span>
                            </button>
                        </form>
                        @endif
                    </div>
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
                    <p class="text-slate-700 font-semibold text-sm">لا توجد منتجات</p>
                    <p class="text-slate-500 text-xs mt-1">لم يتم إضافة أي منتجات بعد</p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if($products->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $products->withQueryString()->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection