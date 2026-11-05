{{-- resources/views/branch/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', 'لوحة تحكم الفروع')

@php
    /* ═══════════════════════════════════════════════════════════════
       كل الإعدادات والاستعلامات — أعلى الملف
    ═══════════════════════════════════════════════════════════════ */
    $generalSettings      = app(\App\Services\SettingsService::class)->getGroup('general');
    $returnWindowDays     = (int) config('store.return_window_days', 15);
    $holdingPeriodDays    = (int) config('delivery.holding_period_days', 7);
    $maxProductsPerBranch = (int) config('branch.max_products_per_branch', 500);
    $autoApproveProducts  = (bool) config('branch.auto_approve_products', false);
    $vacationMode         = (bool) config('branch.allow_vacation_mode', true);

    $branch = auth()->user()->branch;
    $branchId = $branch->id ?? null;

    /* ── إحصائيات ── */
    $stats = [
        'products'          => $branch->total_products ?? 0,
        'orders'            => $branch->total_orders ?? 0,
        'revenue'           => $branch->total_revenue ?? 0,
        'average_rating'    => $branch->average_rating ?? 0,
        'wallet_balance'    => auth()->user()->wallet?->available_balance ?? 0,
    ];

    /* ── الأرباح ── */
    $earnings = [
        'available' => \App\Models\BranchEarning::where('branch_id', $branchId)
                            ->where('status', 'available')->sum('earning_amount'),
        'pending'   => \App\Models\BranchEarning::where('branch_id', $branchId)
                            ->where('status', 'pending')->sum('earning_amount'),
    ];

    /* ── المرتجعات ── */
    $activeReturns = \App\Models\ReturnRequest::where('branch_id', $branchId)
                        ->whereIn('status', ['pending_review', 'awaiting_return'])->count();

    /* ── المراجعات ── */
    $reviews = [
        'count' => \App\Models\Review::whereHas('product', fn($q) => $q->where('branch_id', $branchId))->count(),
        'avg'   => \App\Models\Review::whereHas('product', fn($q) => $q->where('branch_id', $branchId))->avg('rating') ?? 0,
    ];

    /* ── المحادثات ── */
    $unreadChats = $branch
        ? \App\Models\Conversation::where('branch_id', $branchId)->sum('unread_count_branch')
        : 0;

    /* ── أحدث المنتجات ── */
    $latestProducts = \App\Models\Product::with('images')
                        ->where('branch_id', $branchId)
                        ->latest()->take(5)->get();
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8 lg:space-y-10">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HERO — الترحيب + إضافة منتج (Bento Style)
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6 md:p-8 lg:p-10">

            {{-- Decorative orbs --}}
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute top-1/2 start-1/2 w-96 h-96 bg-cyan-500/5 rounded-full blur-3xl"></div>

            {{-- Dotted pattern --}}
            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 sm:gap-6">
                {{-- Avatar + Info --}}
                <div class="flex items-center gap-3 sm:gap-4 md:gap-5 min-w-0 flex-1">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-full bg-gradient-to-tr from-indigo-400 to-purple-400 blur-md opacity-60"></div>
                        <img src="{{ auth()->user()->avatar_url }}"
                             alt="{{ auth()->user()->full_name }}"
                             class="relative w-14 h-14 sm:w-16 sm:h-16 md:w-20 md:h-20
                                    rounded-full object-cover ring-2 ring-white/20"
                             onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->full_name) }}&background=6366f1&color=fff&size=200'">
                        <span class="absolute bottom-0.5 end-0.5 w-3.5 h-3.5 sm:w-4 sm:h-4 bg-emerald-400 rounded-full ring-2 ring-slate-900">
                            <span class="absolute inset-0 rounded-full bg-emerald-400 animate-ping opacity-75"></span>
                        </span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] sm:text-[11px] md:text-xs font-medium text-indigo-300/90 uppercase tracking-[0.15em] mb-1">
                            لوحة المتجر
                        </p>
                        <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-white tracking-tight mb-1.5 truncate">
                            مرحباً، {{ auth()->user()->first_name }}
                            <span class="inline-block animate-[wave_2s_ease-in-out_infinite] origin-[70%_70%]">👋</span>
                        </h1>
                        <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                         bg-white/10 backdrop-blur-sm border border-white/10
                                         text-white rounded-full text-[10px] sm:text-[11px] font-medium truncate max-w-full">
                                <i class="fas fa-store text-indigo-300 text-[9px]"></i>
                                {{ $branch->store->name ?? ($generalSettings['site_name'] ?? 'متجري') }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Add Product Button --}}
                <a href="{{ route('branch.products.create') }}"
                   class="group relative inline-flex items-center justify-center gap-2
                          px-4 sm:px-5 py-3
                          min-h-[48px]
                          bg-white text-slate-900
                          font-semibold text-xs sm:text-sm
                          rounded-xl md:rounded-2xl
                          shadow-lg shadow-white/10
                          hover:shadow-xl hover:shadow-white/20
                          hover:-translate-y-0.5
                          transition-all duration-300
                          shrink-0">
                    <i class="fas fa-plus text-indigo-600 text-xs sm:text-sm
                              group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>إضافة منتج جديد</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. التنبيهات (Alerts)
        ═══════════════════════════════════════════════════════════════ --}}
        @if(!$autoApproveProducts)
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-blue-50 to-indigo-50
                    border border-blue-200/60
                    p-3.5 sm:p-4 md:p-5">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-blue-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3 sm:gap-4">
                <div class="w-9 h-9 sm:w-10 sm:h-10
                            bg-gradient-to-br from-blue-500 to-indigo-600
                            rounded-lg md:rounded-xl
                            flex items-center justify-center shrink-0
                            shadow-md shadow-blue-500/30
                            ring-1 ring-white/50">
                    <i class="fas fa-shield-halved text-white text-xs sm:text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-blue-900 text-xs sm:text-sm mb-0.5">مراجعة المنتجات</p>
                    <p class="text-[11px] sm:text-xs text-blue-700/90 leading-relaxed">
                        جميع منتجاتك الجديدة تخضع للمراجعة قبل النشر — عادةً خلال 24 ساعة.
                    </p>
                </div>
                <a href="{{ route('branch.products.index', ['status' => 'pending']) }}"
                   class="shrink-0 inline-flex items-center gap-1
                          text-[11px] sm:text-xs font-semibold text-blue-800 hover:text-blue-900
                          min-h-[44px] px-2 -my-2 -mx-2
                          transition-colors">
                    عرض
                    <i class="fas fa-arrow-left text-[9px]"></i>
                </a>
            </div>
        </div>
        @endif

        @if($branch->vacation_mode ?? false)
        <div class="relative overflow-hidden rounded-2xl
                    bg-gradient-to-l from-amber-50 to-orange-50
                    border border-amber-200/60
                    p-3.5 sm:p-4 md:p-5">
            <div class="absolute -top-8 -end-8 w-32 h-32 bg-amber-200/30 rounded-full blur-2xl"></div>
            <div class="relative flex items-start gap-3 sm:gap-4">
                <div class="w-9 h-9 sm:w-10 sm:h-10
                            bg-gradient-to-br from-amber-400 to-orange-500
                            rounded-lg md:rounded-xl
                            flex items-center justify-center shrink-0
                            shadow-md shadow-amber-500/30
                            ring-1 ring-white/50">
                    <i class="fas fa-umbrella-beach text-white text-xs sm:text-sm"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-amber-900 text-xs sm:text-sm mb-0.5">وضع الإجازة مفعّل</p>
                    <p class="text-[11px] sm:text-xs text-amber-700/90 leading-relaxed">
                        متجرك لن يستقبل طلبات جديدة حتى نهاية الإجازة.
                    </p>
                </div>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             3. KPI GRID — 10 بطاقات إحصائية
        ═══════════════════════════════════════════════════════════════ --}}
        <div>
            <div class="flex items-center gap-2 mb-3 sm:mb-4 md:mb-5">
                <h2 class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-[0.15em]">
                    نظرة عامة
                </h2>
                <div class="flex-1 h-px bg-gradient-to-r from-slate-200 to-transparent"></div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5
                        gap-2.5 sm:gap-3 md:gap-4 lg:gap-5">

                {{-- المنتجات --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-blue-300 hover:shadow-lg hover:shadow-blue-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-blue-50 to-blue-100
                                    ring-1 ring-blue-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-blue-300
                                    transition-all duration-300">
                            <i class="fas fa-box text-blue-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400/40 group-hover:bg-blue-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['products'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">المنتجات</p>
                </div>

                {{-- الطلبات --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-emerald-50 to-emerald-100
                                    ring-1 ring-emerald-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-emerald-300
                                    transition-all duration-300">
                            <i class="fas fa-shopping-cart text-emerald-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400/40 group-hover:bg-emerald-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['orders'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">الطلبات</p>
                </div>

                {{-- الإيرادات --}}
                <div class="group relative bg-gradient-to-br from-violet-50/50 to-white
                            rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-violet-200/60
                            hover:border-violet-300 hover:shadow-lg hover:shadow-violet-500/10
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-violet-500 to-purple-600
                                    shadow-md shadow-violet-500/30
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105
                                    transition-transform duration-300">
                            <i class="fas fa-chart-line text-white text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($stats['revenue'], 0) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">الإيرادات (ر.س)</p>
                </div>

                {{-- أرباح متاحة --}}
                <div class="group relative bg-gradient-to-br from-emerald-50/50 to-white
                            rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-emerald-200/60
                            hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-500/10
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-emerald-500 to-green-600
                                    shadow-md shadow-emerald-500/30
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105
                                    transition-transform duration-300">
                            <i class="fas fa-wallet text-white text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($earnings['available'], 0) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">أرباح متاحة</p>
                </div>

                {{-- أرباح معلقة --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-orange-300 hover:shadow-lg hover:shadow-orange-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-orange-50 to-orange-100
                                    ring-1 ring-orange-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-orange-300
                                    transition-all duration-300">
                            <i class="fas fa-hourglass-half text-orange-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($earnings['pending'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($earnings['pending'], 0) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">أرباح معلقة</p>
                </div>

                {{-- رصيد المحفظة --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-teal-300 hover:shadow-lg hover:shadow-teal-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-teal-50 to-teal-100
                                    ring-1 ring-teal-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-teal-300
                                    transition-all duration-300">
                            <i class="fas fa-coins text-teal-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-teal-400/40 group-hover:bg-teal-400 transition-colors"></span>
                    </div>
                    <p class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($stats['wallet_balance'], 0) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">رصيد المحفظة</p>
                </div>

                {{-- المرتجعات النشطة --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-orange-300 hover:shadow-lg hover:shadow-orange-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-orange-50 to-orange-100
                                    ring-1 ring-orange-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-orange-300
                                    transition-all duration-300">
                            <i class="fas fa-undo-alt text-orange-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($activeReturns > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $activeReturns }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">مرتجعات نشطة</p>
                </div>

                {{-- مهلة الإرجاع --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-slate-300 hover:shadow-lg
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-slate-100 to-slate-200
                                    ring-1 ring-slate-300/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105
                                    transition-all duration-300">
                            <i class="fas fa-clock-rotate-left text-slate-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $returnWindowDays }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">مهلة الإرجاع (يوم)</p>
                </div>

                {{-- المراجعات --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-amber-300 hover:shadow-lg hover:shadow-amber-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-amber-50 to-amber-100
                                    ring-1 ring-amber-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-amber-300
                                    transition-all duration-300">
                            <i class="fas fa-star text-amber-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none">
                            {{ number_format($reviews['avg'], 1) }}
                        </p>
                        <i class="fas fa-star text-amber-400 text-[10px] sm:text-xs"></i>
                    </div>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">
                        {{ $reviews['count'] }} مراجعة
                    </p>
                </div>

                {{-- الرسائل --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-green-300 hover:shadow-lg hover:shadow-green-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-green-50 to-green-100
                                    ring-1 ring-green-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-green-300
                                    transition-all duration-300">
                            <i class="fas fa-comments text-green-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($unreadChats > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $unreadChats }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">رسائل غير مقروءة</p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             4. QUICK ACTIONS — مُجمَّعة حسب الفئة
        ═══════════════════════════════════════════════════════════════ --}}
        <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70
                        shadow-sm p-4 sm:p-5 md:p-6 lg:p-8">

            <div class="flex items-center gap-3 mb-5 sm:mb-6 md:mb-7">
                <span class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12
                             bg-gradient-to-br from-indigo-500 to-purple-600
                             rounded-xl md:rounded-2xl
                             flex items-center justify-center shrink-0
                             shadow-lg shadow-indigo-500/30">
                    <i class="fas fa-bolt text-white text-sm sm:text-base"></i>
                </span>
                <div>
                    <h2 class="text-base sm:text-lg md:text-xl font-bold text-slate-900 tracking-tight">إجراءات سريعة</h2>
                    <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5">الوصول المباشر لكل الأقسام</p>
                </div>
            </div>

            @php
                $actionGroups = [
                    [
                        'label' => 'المنتجات والمخزون',
                        'icon'  => 'fa-box',
                        'items' => [
                            ['route' => 'branch.products.index',  'icon' => 'fa-box',       'title' => 'المنتجات',     'subtitle' => 'إدارة المنتجات',  'color' => 'blue'],
                            ['route' => 'branch.products.create', 'icon' => 'fa-plus-circle','title' => 'إضافة منتج',   'subtitle' => 'منتج جديد',       'color' => 'emerald'],
                            ['route' => 'branch.inventory.index', 'icon' => 'fa-boxes',     'title' => 'المخزون',      'subtitle' => 'إدارة المخزون',   'color' => 'lime'],
                            ['route' => 'branch.warehouses.index','icon' => 'fa-warehouse', 'title' => 'المستودعات',   'subtitle' => 'إدارة المستودعات','color' => 'amber'],
                        ],
                    ],
                    [
                        'label' => 'الطلبات والشحن',
                        'icon'  => 'fa-truck-fast',
                        'items' => [
                            ['route' => 'branch.shipments.index',        'icon' => 'fa-truck',    'title' => 'الشحنات والمندوبين', 'subtitle' => 'متابعة التوصيل',  'color' => 'indigo'],
                            ['route' => 'branch.shipping.settings',      'icon' => 'fa-cog',      'title' => 'إعدادات الشحن',      'subtitle' => 'مناطق الشحن',     'color' => 'lime'],
                            ['route' => 'branch.returns.index',          'icon' => 'fa-undo-alt', 'title' => 'المرتجعات',          'subtitle' => 'طلبات الإرجاع',   'color' => 'orange'],
                        ],
                    ],
                    [
                        'label' => 'المالية',
                        'icon'  => 'fa-coins',
                        'items' => [
                            ['route' => 'wallet.index',                   'icon' => 'fa-wallet',    'title' => 'محفظتي',              'subtitle' => 'الرصيد والسحب',  'color' => 'emerald'],
                            ['route' => 'branch.commissions.index',       'icon' => 'fa-chart-pie', 'title' => 'الأرباح والعمولات',   'subtitle' => 'تفاصيل الأرباح', 'color' => 'emerald'],
                            ['route' => 'branch.subscriptions.index',     'icon' => 'fa-crown',     'title' => 'خطط الاشتراك',        'subtitle' => 'ترقية باقتك',    'color' => 'amber'],
                        ],
                    ],
                    [
                        'label' => 'التفاعل والدعم',
                        'icon'  => 'fa-headset',
                        'items' => [
                            ['route' => 'chat.index',              'icon' => 'fa-comments',  'title' => 'المحادثات',       'subtitle' => 'الرد على العملاء',   'color' => 'green'],
                            ['route' => 'branch.reviews.index',    'icon' => 'fa-star',      'title' => 'المراجعات',       'subtitle' => 'مراجعات منتجاتي',    'color' => 'amber'],
                            ['route' => 'tickets.index',           'icon' => 'fa-ticket-alt','title' => 'تذاكر الدعم',     'subtitle' => 'متابعة الاستفسارات',  'color' => 'orange'],
                        ],
                    ],
                    [
                        'label' => 'الإعدادات والتقارير',
                        'icon'  => 'fa-cog',
                        'items' => [
                            ['route' => 'branch.settings',          'icon' => 'fa-cog',       'title' => 'الإعدادات',   'subtitle' => 'إعدادات المتجر',  'color' => 'violet'],
                            ['route' => 'branch.reports.dashboard', 'icon' => 'fa-chart-bar', 'title' => 'التقارير',    'subtitle' => 'قريباً',          'color' => 'orange'],
                        ],
                    ],
                ];
            @endphp

            @foreach($actionGroups as $group)
            <div class="{{ !$loop->last ? 'mb-5 sm:mb-6' : '' }}">
                <div class="flex items-center gap-2 mb-2.5 sm:mb-3">
                    <i class="fas {{ $group['icon'] }} text-[10px] sm:text-xs text-slate-400"></i>
                    <h3 class="text-[10px] sm:text-[11px] font-semibold text-slate-500 uppercase tracking-[0.15em]">
                        {{ $group['label'] }}
                    </h3>
                    <div class="flex-1 h-px bg-gradient-to-r from-slate-200 to-transparent"></div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-2.5 md:gap-3">
                    @foreach($group['items'] as $item)
                    <a href="{{ route($item['route']) }}"
                       class="group relative flex items-center gap-2 sm:gap-2.5
                              p-2.5 sm:p-3
                              bg-slate-50/80 hover:bg-white
                              border border-transparent hover:border-{{ $item['color'] }}-200
                              rounded-xl md:rounded-2xl
                              hover:shadow-md hover:shadow-{{ $item['color'] }}-500/5
                              transition-all duration-300">
                        <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-{{ $item['color'] }}-400 to-{{ $item['color'] }}-600
                                    shadow-sm shadow-{{ $item['color'] }}-500/20
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-110 group-hover:rotate-3
                                    transition-transform duration-300">
                            <i class="fas {{ $item['icon'] }} text-white text-[10px] sm:text-xs md:text-sm"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="font-semibold text-slate-800 block text-[11px] sm:text-xs md:text-sm truncate tracking-tight">
                                {{ $item['title'] }}
                            </span>
                            <span class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 truncate block">
                                {{ $item['subtitle'] }}
                            </span>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endforeach
        </section>

        {{-- ═══════════════════════════════════════════════════════════════
             5. أحدث المنتجات
        ═══════════════════════════════════════════════════════════════ --}}
        <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6 lg:p-8">

            <div class="flex items-center justify-between mb-4 sm:mb-5 md:mb-6">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12
                                 bg-gradient-to-br from-emerald-500 to-teal-600
                                 rounded-xl md:rounded-2xl
                                 flex items-center justify-center shrink-0
                                 shadow-lg shadow-emerald-500/30">
                        <i class="fas fa-box text-white text-sm sm:text-base"></i>
                    </span>
                    <div>
                        <h2 class="text-base sm:text-lg md:text-xl font-bold text-slate-900 tracking-tight">أحدث المنتجات</h2>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5">آخر 5 منتجات أُضيفت</p>
                    </div>
                </div>
                <a href="{{ route('branch.products.index') }}"
                   class="text-[11px] sm:text-xs md:text-sm text-indigo-600 hover:text-indigo-700 font-medium
                          min-h-[44px] inline-flex items-center px-2 -mx-2
                          transition-colors shrink-0">
                    عرض الكل
                    <i class="fas fa-arrow-left ms-1 text-[10px]"></i>
                </a>
            </div>

            @if($latestProducts->count() > 0)
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5
                        gap-2.5 sm:gap-3 md:gap-4">

                @foreach($latestProducts as $product)
                <a href="{{ route('branch.products.edit', $product) }}"
                   class="group relative bg-slate-50 hover:bg-white
                          border border-transparent hover:border-slate-200
                          rounded-xl md:rounded-2xl
                          p-2.5 sm:p-3
                          hover:shadow-md hover:-translate-y-0.5
                          transition-all duration-300">

                    {{-- Image --}}
                    <div class="relative aspect-square bg-slate-200 rounded-lg md:rounded-xl overflow-hidden mb-2.5 md:mb-3
                                ring-1 ring-slate-200/50">
                        <img src="{{ $product->primary_image_url }}"
                             alt="{{ $product->name }}"
                             class="w-full h-full object-cover
                                    group-hover:scale-110
                                    transition-transform duration-500 ease-out">
                        {{-- Status chip --}}
                        <span class="absolute top-1.5 end-1.5 inline-flex items-center gap-1
                                     px-1.5 sm:px-2 py-0.5
                                     backdrop-blur-sm
                                     rounded-full
                                     text-[9px] sm:text-[10px] font-semibold
                                     {{ $product->status === 'active'
                                        ? 'bg-emerald-500/90 text-white'
                                        : 'bg-slate-800/70 text-white' }}">
                            <span class="w-1 h-1 rounded-full
                                        {{ $product->status === 'active' ? 'bg-white' : 'bg-slate-300' }}"></span>
                            {{ $product->status === 'active' ? 'نشط' : 'مسودة' }}
                        </span>
                    </div>

                    {{-- Info --}}
                    <h3 class="font-semibold text-[11px] sm:text-xs md:text-sm text-slate-800
                               line-clamp-2 leading-tight min-h-[2.2em]">
                        {{ $product->name }}
                    </h3>

                    <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/60">
                        <span class="font-bold text-slate-900 tabular-nums tracking-tight text-[11px] sm:text-xs md:text-sm">
                            {{ number_format($product->price, 0) }}
                            <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                        </span>
                        <i class="fas fa-arrow-left text-slate-400
                                  group-hover:text-indigo-600
                                  group-hover:-translate-x-1
                                  transition-all duration-300
                                  text-[10px] sm:text-xs"></i>
                    </div>
                </a>
                @endforeach
            </div>
            @else
            {{-- Empty State --}}
            <div class="text-center py-10 sm:py-12">
                <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3
                            bg-gradient-to-br from-slate-100 to-slate-200
                            rounded-2xl
                            flex items-center justify-center
                            ring-1 ring-slate-200/50">
                    <i class="fas fa-box-open text-slate-400 text-xl sm:text-2xl"></i>
                </div>
                <p class="text-slate-600 font-medium text-sm sm:text-base">لا توجد منتجات بعد</p>
                <p class="text-slate-500 text-[11px] sm:text-xs mt-1 mb-4">ابدأ بإضافة أول منتج لمتجرك</p>
                <a href="{{ route('branch.products.create') }}"
                   class="inline-flex items-center gap-2
                          px-4 sm:px-5 py-2.5
                          min-h-[44px]
                          bg-gradient-to-l from-indigo-600 to-purple-600
                          hover:from-indigo-700 hover:to-purple-700
                          text-white font-semibold text-xs sm:text-sm
                          rounded-xl
                          shadow-md shadow-indigo-500/30
                          hover:-translate-y-0.5
                          transition-all duration-300">
                    <i class="fas fa-plus text-xs"></i>
                    إضافة منتج جديد
                </a>
            </div>
            @endif
        </section>

    </div>
</div>
@endsection

@push('styles')
<style>
    @keyframes wave {
        0%, 100% { transform: rotate(0deg); }
        25% { transform: rotate(20deg); }
        75% { transform: rotate(-15deg); }
    }

    .scrollbar-hide::-webkit-scrollbar { display: none; }
    .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }

    ::-webkit-scrollbar { width: 8px; height: 8px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgb(203 213 225 / 0.6); border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: rgb(148 163 184 / 0.8); }
</style>
@endpush