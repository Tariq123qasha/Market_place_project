@extends('layouts.app')

@section('title', 'تفاصيل الباقة')

@php
    $typeConfig = [
        'featured_products' => ['label' => 'تمييز منتجات', 'icon' => 'fa-box',      'color' => 'indigo'],
        'featured_store'    => ['label' => 'تمييز متجر',   'icon' => 'fa-store',    'color' => 'violet'],
        'banner'            => ['label' => 'بنر إعلاني',   'icon' => 'fa-image',    'color' => 'amber'],
        'search_priority'   => ['label' => 'أولوية بحث',   'icon' => 'fa-search',   'color' => 'cyan'],
    ];

    $statusMap = [
        'active'  => ['label' => 'نشط',   'color' => 'emerald', 'dot' => 'emerald'],
        'expired' => ['label' => 'منتهي', 'color' => 'slate',   'dot' => 'slate'],
        'pending' => ['label' => 'معلق',  'color' => 'amber',   'dot' => 'amber'],
    ];

    $type = $typeConfig[$package->type] ?? ['label' => $package->type, 'icon' => 'fa-circle', 'color' => 'slate'];
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-5xl mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════════
             HEADER
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="space-y-3 sm:space-y-4">
            <a href="{{ route('admin.advertising.packages.index') }}"
               class="group inline-flex items-center gap-1.5
                      min-h-[44px] px-2 -mx-2
                      text-[11px] sm:text-xs md:text-sm font-semibold
                      text-slate-500 hover:text-indigo-600
                      transition-colors duration-200">
                <i class="fas fa-arrow-right text-xs
                          group-hover:translate-x-1 transition-transform duration-300"></i>
                <span>العودة للباقات</span>
            </a>

            {{-- Hero --}}
            <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                        shadow-xl shadow-indigo-950/10
                        p-5 sm:p-6">
                <div class="absolute -top-24 -end-24 w-72 h-72 bg-{{ $type['color'] }}-500/20 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.03]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

                <div class="relative flex items-start gap-3 sm:gap-4">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-{{ $type['color'] }}-400 to-{{ $type['color'] }}-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14
                                    rounded-2xl bg-white/15 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center">
                            <i class="fas {{ $type['icon'] }} text-white text-base sm:text-xl"></i>
                        </div>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                            <span class="inline-flex items-center gap-1
                                         px-2.5 py-0.5
                                         bg-white/10 backdrop-blur-sm
                                         border border-white/20
                                         text-white
                                         rounded-full
                                         text-[10px] font-bold">
                                {{ $type['label'] }}
                            </span>

                            @if($package->is_active)
                            <span class="inline-flex items-center gap-1.5
                                         px-2.5 py-0.5
                                         bg-emerald-400/20 backdrop-blur-sm
                                         border border-emerald-400/30
                                         text-emerald-200
                                         rounded-full
                                         text-[10px] font-bold">
                                <span class="relative flex w-1.5 h-1.5">
                                    <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-300 opacity-75 animate-ping"></span>
                                    <span class="relative inline-flex rounded-full w-1.5 h-1.5 bg-emerald-300"></span>
                                </span>
                                <span>نشطة</span>
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5
                                         px-2.5 py-0.5
                                         bg-slate-400/20 backdrop-blur-sm
                                         border border-slate-400/30
                                         text-slate-300
                                         rounded-full
                                         text-[10px] font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                <span>معطلة</span>
                            </span>
                            @endif
                        </div>

                        <h1 class="text-lg sm:text-xl md:text-2xl font-bold text-white tracking-tight leading-tight mb-1">
                            {{ $package->name }}
                        </h1>

                        @if($package->description)
                        <p class="text-[11px] sm:text-xs md:text-sm text-slate-300 leading-relaxed">
                            {{ $package->description }}
                        </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             STATS CARDS
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">

            {{-- Price (Featured) --}}
            <div class="group relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-emerald-500 to-teal-600
                        shadow-lg shadow-emerald-500/30
                        p-4 sm:p-5">
                <div class="absolute -top-8 -end-8 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>

                <div class="relative">
                    <div class="flex items-center gap-2.5 mb-2">
                        <div class="w-9 h-9 rounded-lg bg-white/20 backdrop-blur-sm
                                    ring-1 ring-white/20
                                    flex items-center justify-center shrink-0">
                            <i class="fas fa-money-bill text-white text-xs"></i>
                        </div>
                        <p class="text-[10px] sm:text-[11px] font-bold text-emerald-100 uppercase tracking-wider">
                            السعر
                        </p>
                    </div>
                    <p class="text-2xl sm:text-3xl font-bold text-white tabular-nums tracking-tight leading-none">
                        {{ number_format($package->price, 2) }}
                        <span class="text-xs font-bold text-emerald-200">ر.س</span>
                    </p>
                </div>
            </div>

            {{-- Duration --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-violet-300 hover:shadow-lg hover:shadow-violet-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5
                        transition-all duration-300">
                <div class="flex items-center gap-2.5 mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-violet-50 to-violet-100
                                ring-1 ring-violet-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 transition-transform duration-300">
                        <i class="fas fa-calendar text-violet-600 text-xs"></i>
                    </div>
                    <p class="text-[10px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        المدة
                    </p>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-violet-600 tabular-nums tracking-tight leading-none">
                    {{ $package->duration_days }}
                    <span class="text-xs font-bold text-slate-500">يوم</span>
                </p>
            </div>

            {{-- Total Purchases --}}
            <div class="group bg-white rounded-2xl md:rounded-3xl
                        border border-slate-200/70 shadow-sm
                        hover:border-indigo-300 hover:shadow-lg hover:shadow-indigo-500/5
                        hover:-translate-y-0.5
                        p-4 sm:p-5
                        transition-all duration-300">
                <div class="flex items-center gap-2.5 mb-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-50 to-indigo-100
                                ring-1 ring-indigo-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105 transition-transform duration-300">
                        <i class="fas fa-shopping-cart text-indigo-600 text-xs"></i>
                    </div>
                    <p class="text-[10px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        إجمالي المشتريات
                    </p>
                </div>
                <p class="text-2xl sm:text-3xl font-bold text-indigo-600 tabular-nums tracking-tight leading-none">
                    {{ number_format($package->purchases_count) }}
                </p>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             PURCHASES LIST
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">

            {{-- Header --}}
            <div class="p-4 sm:p-5 border-b border-slate-100
                        bg-gradient-to-l from-slate-50 via-white to-slate-50
                        flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-slate-500 to-slate-700
                                shadow-md shadow-slate-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-receipt text-white text-xs"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base tracking-tight">
                            المشتريات
                        </h2>
                        <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ method_exists($purchases, 'total') ? number_format($purchases->total()) : $purchases->count() }} عملية شراء
                        </p>
                    </div>
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">الفرع</th>
                            <th class="px-5 py-3 text-end text-[11px] font-bold text-slate-500 uppercase tracking-wider">المبلغ</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">تاريخ البدء</th>
                            <th class="px-5 py-3 text-start text-[11px] font-bold text-slate-500 uppercase tracking-wider">تاريخ الانتهاء</th>
                            <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($purchases as $purchase)
                        @php
                            $purchaseStatus = $statusMap[$purchase->status] ?? ['label' => $purchase->status, 'color' => 'slate', 'dot' => 'slate'];
                        @endphp
                        <tr class="group hover:bg-slate-50/70 transition-colors duration-200">

                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-lg
                                                bg-gradient-to-br from-indigo-50 to-indigo-100
                                                ring-1 ring-indigo-200/50
                                                flex items-center justify-center shrink-0">
                                        <i class="fas fa-store text-indigo-600 text-[10px]"></i>
                                    </div>
                                    <span class="text-sm text-slate-800 font-bold truncate">
                                        {{ $purchase->branch->user->full_name }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 text-end">
                                <span class="font-bold text-emerald-700 tabular-nums text-sm">
                                    {{ number_format($purchase->amount, 2) }}
                                    <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                                </span>
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="text-[11px] text-slate-600 tabular-nums">
                                    <i class="far fa-calendar text-slate-400 text-[10px] me-1"></i>
                                    {{ $purchase->starts_at ? $purchase->starts_at->format('Y-m-d') : 'فوري' }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="text-[11px] text-slate-600 tabular-nums">
                                    <i class="far fa-calendar-check text-slate-400 text-[10px] me-1"></i>
                                    {{ $purchase->expires_at->format('Y-m-d') }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center gap-1.5
                                             px-2.5 py-1
                                             bg-{{ $purchaseStatus['color'] }}-100
                                             text-{{ $purchaseStatus['color'] }}-700
                                             rounded-full
                                             text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-{{ $purchaseStatus['dot'] }}-500
                                                 {{ $purchase->status === 'active' ? 'animate-pulse' : '' }}"></span>
                                    <span>{{ $purchaseStatus['label'] }}</span>
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-12 text-center">
                                <div class="w-14 h-14 mx-auto mb-3
                                            bg-gradient-to-br from-slate-100 to-slate-200
                                            rounded-2xl ring-1 ring-slate-200/50
                                            flex items-center justify-center">
                                    <i class="fas fa-shopping-cart text-slate-400 text-xl"></i>
                                </div>
                                <p class="text-slate-700 font-bold text-sm">لا توجد مشتريات</p>
                                <p class="text-slate-500 text-xs mt-1">لم يقم أي فرع بشراء هذه الباقة بعد</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-slate-100">
                @forelse($purchases as $purchase)
                @php
                    $purchaseStatus = $statusMap[$purchase->status] ?? ['label' => $purchase->status, 'color' => 'slate', 'dot' => 'slate'];
                @endphp
                <div class="p-3.5 sm:p-4 space-y-2.5">

                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            <div class="w-9 h-9 rounded-lg
                                        bg-gradient-to-br from-indigo-50 to-indigo-100
                                        ring-1 ring-indigo-200/50
                                        flex items-center justify-center shrink-0">
                                <i class="fas fa-store text-indigo-600 text-xs"></i>
                            </div>
                            <span class="font-bold text-slate-900 text-xs truncate">
                                {{ $purchase->branch->user->full_name }}
                            </span>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1
                                     px-2 py-0.5
                                     bg-{{ $purchaseStatus['color'] }}-100
                                     text-{{ $purchaseStatus['color'] }}-700
                                     rounded-full
                                     text-[9px] font-bold">
                            <span class="w-1 h-1 rounded-full bg-{{ $purchaseStatus['dot'] }}-500"></span>
                            <span>{{ $purchaseStatus['label'] }}</span>
                        </span>
                    </div>

                    {{-- Amount --}}
                    <div class="bg-gradient-to-br from-emerald-50/70 to-white
                                rounded-lg border border-emerald-200/60
                                p-2.5 text-center">
                        <p class="text-[9px] text-emerald-700 mb-0.5">المبلغ</p>
                        <p class="font-bold text-emerald-700 tabular-nums text-sm">
                            {{ number_format($purchase->amount, 2) }}
                            <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                        </p>
                    </div>

                    {{-- Dates --}}
                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2">
                            <p class="text-slate-500 mb-0.5">البدء</p>
                            <p class="font-bold text-slate-700 tabular-nums">
                                {{ $purchase->starts_at ? $purchase->starts_at->format('Y-m-d') : 'فوري' }}
                            </p>
                        </div>
                        <div class="bg-slate-50 rounded-lg border border-slate-200/70 p-2">
                            <p class="text-slate-500 mb-0.5">الانتهاء</p>
                            <p class="font-bold text-slate-700 tabular-nums">
                                {{ $purchase->expires_at->format('Y-m-d') }}
                            </p>
                        </div>
                    </div>
                </div>
                @empty
                <div class="p-8 sm:p-12 text-center">
                    <div class="w-14 h-14 mx-auto mb-3
                                bg-gradient-to-br from-slate-100 to-slate-200
                                rounded-2xl ring-1 ring-slate-200/50
                                flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-slate-400 text-xl"></i>
                    </div>
                    <p class="text-slate-700 font-bold text-sm">لا توجد مشتريات</p>
                    <p class="text-slate-500 text-xs mt-1">لم يقم أي فرع بشراء هذه الباقة بعد</p>
                </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if(method_exists($purchases, 'hasPages') && $purchases->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/50">
                {{ $purchases->links() }}
            </div>
            @endif
        </div>

    </div>
</div>
@endsection