{{-- resources/views/admin/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', 'لوحة تحكم المشرف')

@php
    /* ═══════════════════════════════════════════════════════════════
       كل الاستعلامات — تُجمَّع أعلى الملف
    ═══════════════════════════════════════════════════════════════ */
    $taxSettings = app(\App\Services\SettingsService::class)->getGroup('tax');

    $stats = [
        'branches'          => \App\Models\Branch::count(),
        'pending_branches'  => \App\Models\Branch::where('status', 'pending')->count(),
        'products'          => \App\Models\Product::count(),
        'orders'            => \App\Models\Order::count(),
        'customers'         => \App\Models\Customer::count(),
        'notifications'     => \App\Models\BulkNotification::count(),
        'transactions'      => \App\Models\Transaction::count(),
        'total_commissions' => \App\Models\CommissionTransaction::where('status', 'collected')->sum('commission_amount'),
        'wallet_balance'    => \App\Models\Wallet::sum('available_balance'),
        'pending_returns'   => \App\Models\ReturnRequest::where('status', 'pending_review')->count(),
        'total_reviews'     => \App\Models\Review::count(),
        'pending_reviews'   => \App\Models\Review::where('status', 'pending')->count(),
        'flagged_reviews'   => \App\Models\Review::where('status', 'flagged')->count(),
        'open_tickets'      => \App\Models\SupportTicket::whereIn('status', ['open', 'in_progress', 'escalated'])->count(),
    ];

    $delivery = [
        'pending_assignments' => \App\Models\DeliveryTask::where('status', 'pending_assignment')->count(),
        'active_agents'       => \App\Models\DeliveryAgent::where('status', 'active')->where('in_shift', true)->count(),
        'total_agents'        => \App\Models\DeliveryAgent::where('status', 'active')->count(),
        'all_agents'          => \App\Models\DeliveryAgent::count(),
        'today_delivered'     => \App\Models\DeliveryTask::whereDate('delivered_at', today())->count(),
        'active_tasks'        => \App\Models\DeliveryTask::whereNotIn('status', ['delivered', 'cancelled', 'returned_to_origin'])->count(),
        'pending_kyc'         => \App\Models\DeliveryAgent::where('kyc_status', 'pending')->count(),
        'active_rto'          => \App\Models\DeliveryRto::whereIn('status', ['pending', 'in_transit', 'received'])->count(),
        'open_tasks'          => \App\Models\DeliveryTask::whereNotIn('status', ['delivered', 'cancelled', 'returned_to_origin'])->count(),
    ];

    $latestTransactions = \App\Models\Transaction::with('customer.user')->latest()->take(5)->get();
    $latestBranches     = \App\Models\Branch::with('user', 'store')->latest()->take(4)->get();
    $latestProducts     = \App\Models\Product::with('branch.user', 'images')->latest()->take(4)->get();
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8 lg:space-y-10">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HERO — الترحيب + الضريبة (Bento Style)
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-4 md:gap-5">

            {{-- Welcome Hero --}}
            <div class="lg:col-span-8 relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                        p-5 sm:p-6 md:p-8 lg:p-10
                        shadow-xl shadow-indigo-950/10">

                {{-- Decorative gradient orbs --}}
                <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
                <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
                <div class="absolute top-1/2 start-1/2 w-96 h-96 bg-cyan-500/5 rounded-full blur-3xl"></div>

                {{-- Grid pattern overlay --}}
                <div class="absolute inset-0 opacity-[0.03]"
                     style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

                <div class="relative flex items-start sm:items-center gap-3 sm:gap-5 flex-wrap sm:flex-nowrap">
                    {{-- Avatar with pulse --}}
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

                    {{-- Greeting --}}
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] sm:text-[11px] md:text-xs font-medium text-indigo-300/90 uppercase tracking-[0.15em] mb-1">
                            {{ now()->translatedFormat('l، j F Y') }}
                        </p>
                        <h1 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-bold text-white tracking-tight mb-1.5">
                            مرحباً، {{ auth()->user()->first_name }}
                            <span class="inline-block animate-[wave_2s_ease-in-out_infinite] origin-[70%_70%]">👋</span>
                        </h1>
                        <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                            <p class="text-xs sm:text-sm text-slate-300/90 truncate max-w-full">{{ auth()->user()->email }}</p>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1
                                         bg-white/10 backdrop-blur-sm border border-white/10
                                         text-white rounded-full text-[10px] sm:text-[11px] font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-300"></span>
                                {{ auth()->user()->user_type_label }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tax Card --}}
            <div class="lg:col-span-4 relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-white border border-slate-200/70
                        p-5 sm:p-6 md:p-8
                        shadow-sm hover:shadow-md hover:border-teal-200
                        transition-all duration-300 group">
                {{-- Gradient accent bar --}}
                <div class="absolute top-0 start-0 end-0 h-1 bg-gradient-to-r from-teal-400 via-emerald-400 to-cyan-400"></div>
                <div class="absolute -top-16 -end-16 w-32 h-32 bg-teal-50 rounded-full blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>

                <div class="relative flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-[10px] sm:text-[11px] font-medium text-slate-500 uppercase tracking-[0.15em] mb-2">
                            الضريبة المُطبَّقة
                        </p>
                        <p class="text-3xl sm:text-4xl md:text-5xl font-bold text-slate-900 tabular-nums tracking-tight leading-none">
                            {{ $taxSettings['tax_rate'] ?? 0 }}<span class="text-2xl sm:text-3xl text-slate-400">%</span>
                        </p>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-2">ضريبة القيمة المضافة</p>
                    </div>

                    <div class="w-14 h-14 sm:w-16 sm:h-16 shrink-0
                                rounded-2xl bg-gradient-to-br from-teal-400 to-emerald-500
                                flex items-center justify-center
                                shadow-lg shadow-teal-500/20
                                group-hover:scale-105 group-hover:rotate-3
                                transition-transform duration-300">
                        <i class="fas fa-percent text-white text-lg sm:text-xl"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             2. KPI GRID — 15 بطاقة إحصائية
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

                {{-- الفروع --}}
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
                            <i class="fas fa-store text-blue-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400/40 group-hover:bg-blue-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['branches'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">الفروع</p>
                </div>

                {{-- بانتظار المراجعة --}}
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
                            <i class="fas fa-clock text-amber-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($stats['pending_branches'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['pending_branches'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">بانتظار المراجعة</p>
                </div>

                {{-- المنتجات --}}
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
                            <i class="fas fa-box text-emerald-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400/40 group-hover:bg-emerald-400 transition-colors"></span>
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
                            hover:border-purple-300 hover:shadow-lg hover:shadow-purple-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-purple-50 to-purple-100
                                    ring-1 ring-purple-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-purple-300
                                    transition-all duration-300">
                            <i class="fas fa-shopping-cart text-purple-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-purple-400/40 group-hover:bg-purple-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['orders'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">الطلبات</p>
                </div>

                {{-- العملاء --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-cyan-300 hover:shadow-lg hover:shadow-cyan-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-cyan-50 to-cyan-100
                                    ring-1 ring-cyan-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-cyan-300
                                    transition-all duration-300">
                            <i class="fas fa-users text-cyan-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-400/40 group-hover:bg-cyan-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['customers'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">العملاء</p>
                </div>

                {{-- إجمالي العمولات --}}
                <div class="group relative bg-gradient-to-br from-indigo-50/50 to-white
                            rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-indigo-200/60
                            hover:border-indigo-300 hover:shadow-lg hover:shadow-indigo-500/10
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-indigo-500 to-indigo-600
                                    shadow-md shadow-indigo-500/30
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105
                                    transition-transform duration-300">
                            <i class="fas fa-percent text-white text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($stats['total_commissions'], 0) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">العمولات (ر.س)</p>
                </div>

                {{-- أرصدة المحافظ --}}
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
                                    bg-gradient-to-br from-emerald-500 to-emerald-600
                                    shadow-md shadow-emerald-500/30
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105
                                    transition-transform duration-300">
                            <i class="fas fa-wallet text-white text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-base sm:text-xl md:text-2xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ number_format($stats['wallet_balance'], 0) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">المحافظ (ر.س)</p>
                </div>

                {{-- المرتجعات --}}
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
                        @if($stats['pending_returns'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['pending_returns'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">مرتجعات معلقة</p>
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
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['total_reviews'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">المراجعات</p>

                    @if($stats['pending_reviews'] > 0 || $stats['flagged_reviews'] > 0)
                    <div class="mt-2 pt-2 border-t border-slate-100 flex items-center gap-2 text-[9px] sm:text-[10px]">
                        @if($stats['pending_reviews'] > 0)
                        <span class="inline-flex items-center gap-1 text-amber-700 font-medium">
                            <span class="w-1 h-1 rounded-full bg-amber-500"></span>
                            {{ $stats['pending_reviews'] }}
                        </span>
                        @endif
                        @if($stats['flagged_reviews'] > 0)
                        <span class="inline-flex items-center gap-1 text-red-700 font-medium">
                            <span class="w-1 h-1 rounded-full bg-red-500"></span>
                            {{ $stats['flagged_reviews'] }}
                        </span>
                        @endif
                    </div>
                    @endif
                </div>

                {{-- التذاكر --}}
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
                            <i class="fas fa-ticket-alt text-orange-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($stats['open_tickets'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-red-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['open_tickets'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">تذاكر مفتوحة</p>
                </div>

                {{-- المعاملات --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-rose-300 hover:shadow-lg hover:shadow-rose-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-rose-50 to-rose-100
                                    ring-1 ring-rose-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-rose-300
                                    transition-all duration-300">
                            <i class="fas fa-credit-card text-rose-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['transactions'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">المعاملات</p>
                </div>

                {{-- الإشعارات --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-violet-300 hover:shadow-lg hover:shadow-violet-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-violet-50 to-violet-100
                                    ring-1 ring-violet-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-violet-300
                                    transition-all duration-300">
                            <i class="fas fa-bullhorn text-violet-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $stats['notifications'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">إشعار جماعي</p>
                </div>

                {{-- مهام نشطة --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-indigo-300 hover:shadow-lg hover:shadow-indigo-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-indigo-50 to-indigo-100
                                    ring-1 ring-indigo-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-indigo-300
                                    transition-all duration-300">
                            <i class="fas fa-motorcycle text-indigo-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $delivery['active_tasks'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">مهام نشطة</p>

                    @if($delivery['pending_assignments'] > 0)
                    <div class="mt-2 pt-2 border-t border-slate-100">
                        <span class="inline-flex items-center gap-1 text-[9px] sm:text-[10px] text-red-700 font-medium">
                            <span class="w-1 h-1 rounded-full bg-red-500 animate-pulse"></span>
                            {{ $delivery['pending_assignments'] }} للإسناد
                        </span>
                    </div>
                    @endif
                </div>

                {{-- مندوبين متصلين --}}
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
                            <i class="fas fa-user-check text-green-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($delivery['active_agents'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $delivery['active_agents'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">مندوب متصل</p>

                    <div class="mt-2 pt-2 border-t border-slate-100">
                        <span class="inline-flex items-center gap-1 text-[9px] sm:text-[10px] text-slate-500 font-medium">
                            {{ $delivery['total_agents'] }} نشط إجمالاً
                        </span>
                    </div>
                </div>

                {{-- توصيلات اليوم --}}
                <div class="group relative bg-white rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            border border-slate-200/70
                            hover:border-sky-300 hover:shadow-lg hover:shadow-sky-500/5
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="flex items-start justify-between mb-2 sm:mb-3">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-sky-50 to-sky-100
                                    ring-1 ring-sky-200/50
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105 group-hover:ring-sky-300
                                    transition-all duration-300">
                            <i class="fas fa-check-double text-sky-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-400/40 group-hover:bg-sky-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $delivery['today_delivered'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">توصيل اليوم</p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             3. إدارة التوصيل (Stage 18) — Modern Bento
        ═══════════════════════════════════════════════════════════════ --}}
        <section class="relative overflow-hidden rounded-2xl md:rounded-3xl
                        bg-gradient-to-br from-indigo-950 via-slate-900 to-indigo-900
                        shadow-xl shadow-indigo-950/10
                        p-4 sm:p-5 md:p-6 lg:p-8">

            {{-- Decorative orbs --}}
            <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-500/15 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-500/10 rounded-full blur-3xl"></div>

            {{-- Grid pattern --}}
            <div class="absolute inset-0 opacity-[0.04]"
                 style="background-image: linear-gradient(white 1px, transparent 1px), linear-gradient(90deg, white 1px, transparent 1px); background-size: 48px 48px;"></div>

            <div class="relative">
                {{-- Header --}}
                <div class="flex items-center justify-between mb-5 sm:mb-6 md:mb-7 flex-wrap gap-2">
                    <div class="flex items-center gap-3 sm:gap-4">
                        <span class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12
                                     bg-gradient-to-br from-indigo-400 to-indigo-600
                                     rounded-xl md:rounded-2xl
                                     flex items-center justify-center shrink-0
                                     shadow-lg shadow-indigo-500/30
                                     ring-1 ring-white/10">
                            <i class="fas fa-motorcycle text-white text-sm sm:text-base md:text-lg"></i>
                        </span>
                        <div>
                            <h2 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight flex items-center gap-2">
                                إدارة التوصيل
                                <span class="px-2 py-0.5 bg-white/10 backdrop-blur-sm border border-white/10
                                             text-[9px] sm:text-[10px] font-medium text-indigo-200
                                             rounded-full">Stage 18</span>
                            </h2>
                            <p class="text-[10px] sm:text-xs text-slate-400 mt-0.5">مركز التحكم بالمندوبين والمهام</p>
                        </div>
                    </div>
                </div>

                {{-- Badges --}}
                @if($delivery['pending_assignments'] > 0 || $delivery['pending_kyc'] > 0 || $delivery['active_rto'] > 0)
                <div class="flex items-center gap-2 overflow-x-auto pb-3 -mx-1 px-1 mb-3 sm:mb-4 scrollbar-hide">
                    @if($delivery['pending_assignments'] > 0)
                    <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5
                                 bg-red-500/15 backdrop-blur-sm border border-red-400/30
                                 text-red-200 text-[10px] sm:text-xs font-medium rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-400 animate-pulse"></span>
                        {{ $delivery['pending_assignments'] }} للإسناد
                    </span>
                    @endif
                    @if($delivery['pending_kyc'] > 0)
                    <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5
                                 bg-amber-500/15 backdrop-blur-sm border border-amber-400/30
                                 text-amber-200 text-[10px] sm:text-xs font-medium rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        {{ $delivery['pending_kyc'] }} KYC
                    </span>
                    @endif
                    @if($delivery['active_rto'] > 0)
                    <span class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5
                                 bg-orange-500/15 backdrop-blur-sm border border-orange-400/30
                                 text-orange-200 text-[10px] sm:text-xs font-medium rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                        {{ $delivery['active_rto'] }} RTO
                    </span>
                    @endif
                </div>
                @endif

                {{-- 4 بطاقات رئيسية --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3 md:gap-4">

                    {{-- المندوبون --}}
                    <a href="{{ route('admin.delivery.agents.index') }}"
                       class="group relative bg-white/[0.03] backdrop-blur-sm
                              border border-white/10 hover:border-indigo-400/40
                              rounded-xl md:rounded-2xl
                              p-3 sm:p-4 md:p-5
                              hover:bg-white/[0.06]
                              hover:shadow-lg hover:shadow-indigo-500/20
                              transition-all duration-300
                              overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-indigo-500/0 via-indigo-500/0 to-indigo-500/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                        <div class="relative">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12
                                        bg-gradient-to-br from-indigo-400 to-indigo-600
                                        rounded-lg md:rounded-xl
                                        flex items-center justify-center mb-2.5 md:mb-3
                                        shadow-lg shadow-indigo-500/30
                                        ring-1 ring-white/20
                                        group-hover:scale-110 group-hover:rotate-3
                                        transition-transform duration-300">
                                <i class="fas fa-users text-white text-sm sm:text-base md:text-lg"></i>
                            </div>
                            <p class="font-bold text-white mb-0.5 text-xs sm:text-sm md:text-base truncate tracking-tight">المندوبون</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-400 mb-2.5 md:mb-3 line-clamp-2 leading-tight">إدارة الحسابات و KYC</p>
                            <div class="flex items-center justify-between text-[10px] sm:text-xs md:text-sm">
                                <span class="font-bold text-indigo-300 tabular-nums">{{ $delivery['all_agents'] }}</span>
                                <i class="fas fa-arrow-left text-slate-500 group-hover:text-indigo-300 group-hover:-translate-x-1 transition-all duration-300"></i>
                            </div>
                        </div>
                    </a>

                    {{-- الإسناد --}}
                    <a href="{{ route('admin.delivery.assignments.index') }}"
                       class="group relative bg-white/[0.03] backdrop-blur-sm
                              border border-white/10 hover:border-amber-400/40
                              rounded-xl md:rounded-2xl
                              p-3 sm:p-4 md:p-5
                              hover:bg-white/[0.06]
                              hover:shadow-lg hover:shadow-amber-500/20
                              transition-all duration-300
                              overflow-hidden">
                        @if($delivery['pending_assignments'] > 0)
                        <span class="absolute top-3 end-3 w-2 h-2 rounded-full bg-red-400 animate-pulse"></span>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-br from-amber-500/0 via-amber-500/0 to-amber-500/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                        <div class="relative">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12
                                        bg-gradient-to-br from-amber-400 to-amber-600
                                        rounded-lg md:rounded-xl
                                        flex items-center justify-center mb-2.5 md:mb-3
                                        shadow-lg shadow-amber-500/30
                                        ring-1 ring-white/20
                                        group-hover:scale-110 group-hover:rotate-3
                                        transition-transform duration-300">
                                <i class="fas fa-route text-white text-sm sm:text-base md:text-lg"></i>
                            </div>
                            <p class="font-bold text-white mb-0.5 text-xs sm:text-sm md:text-base truncate tracking-tight">الإسناد</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-400 mb-2.5 md:mb-3 line-clamp-2 leading-tight">توزيع المهام على المندوبين</p>
                            <div class="flex items-center justify-between text-[10px] sm:text-xs md:text-sm">
                                <span class="font-bold {{ $delivery['pending_assignments'] > 0 ? 'text-red-300' : 'text-amber-300' }} tabular-nums">
                                    {{ $delivery['pending_assignments'] }} معلقة
                                </span>
                                <i class="fas fa-arrow-left text-slate-500 group-hover:text-amber-300 group-hover:-translate-x-1 transition-all duration-300"></i>
                            </div>
                        </div>
                    </a>

                    {{-- المهام --}}
                    <a href="{{ route('admin.delivery.tasks.index') }}"
                       class="group relative bg-white/[0.03] backdrop-blur-sm
                              border border-white/10 hover:border-blue-400/40
                              rounded-xl md:rounded-2xl
                              p-3 sm:p-4 md:p-5
                              hover:bg-white/[0.06]
                              hover:shadow-lg hover:shadow-blue-500/20
                              transition-all duration-300
                              overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-blue-500/0 via-blue-500/0 to-blue-500/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                        <div class="relative">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12
                                        bg-gradient-to-br from-blue-400 to-blue-600
                                        rounded-lg md:rounded-xl
                                        flex items-center justify-center mb-2.5 md:mb-3
                                        shadow-lg shadow-blue-500/30
                                        ring-1 ring-white/20
                                        group-hover:scale-110 group-hover:rotate-3
                                        transition-transform duration-300">
                                <i class="fas fa-tasks text-white text-sm sm:text-base md:text-lg"></i>
                            </div>
                            <p class="font-bold text-white mb-0.5 text-xs sm:text-sm md:text-base truncate tracking-tight">المهام</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-400 mb-2.5 md:mb-3 line-clamp-2 leading-tight">متابعة كل مهام التوصيل</p>
                            <div class="flex items-center justify-between text-[10px] sm:text-xs md:text-sm">
                                <span class="font-bold text-blue-300 tabular-nums">{{ $delivery['open_tasks'] }} نشطة</span>
                                <i class="fas fa-arrow-left text-slate-500 group-hover:text-blue-300 group-hover:-translate-x-1 transition-all duration-300"></i>
                            </div>
                        </div>
                    </a>

                    {{-- RTO --}}
                    <a href="{{ route('admin.delivery.rto.index') }}"
                       class="group relative bg-white/[0.03] backdrop-blur-sm
                              border border-white/10 hover:border-orange-400/40
                              rounded-xl md:rounded-2xl
                              p-3 sm:p-4 md:p-5
                              hover:bg-white/[0.06]
                              hover:shadow-lg hover:shadow-orange-500/20
                              transition-all duration-300
                              overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-orange-500/0 via-orange-500/0 to-orange-500/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                        <div class="relative">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12
                                        bg-gradient-to-br from-orange-400 to-orange-600
                                        rounded-lg md:rounded-xl
                                        flex items-center justify-center mb-2.5 md:mb-3
                                        shadow-lg shadow-orange-500/30
                                        ring-1 ring-white/20
                                        group-hover:scale-110 group-hover:rotate-3
                                        transition-transform duration-300">
                                <i class="fas fa-undo-alt text-white text-sm sm:text-base md:text-lg"></i>
                            </div>
                            <p class="font-bold text-white mb-0.5 text-xs sm:text-sm md:text-base truncate tracking-tight">الإرجاع (RTO)</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-400 mb-2.5 md:mb-3 line-clamp-2 leading-tight">الطلبات المرتجعة للمستودع</p>
                            <div class="flex items-center justify-between text-[10px] sm:text-xs md:text-sm">
                                <span class="font-bold text-orange-300 tabular-nums">{{ $delivery['active_rto'] }} نشط</span>
                                <i class="fas fa-arrow-left text-slate-500 group-hover:text-orange-300 group-hover:-translate-x-1 transition-all duration-300"></i>
                            </div>
                        </div>
                    </a>
                </div>

                {{-- 3 روابط سفلية --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 sm:gap-3 md:gap-4 mt-3 sm:mt-4">

                    <a href="{{ route('admin.delivery.reports.dashboard') }}"
                       class="flex items-center gap-3 p-3 sm:p-3.5 md:p-4
                              bg-white/[0.03] backdrop-blur-sm border border-white/10
                              rounded-xl md:rounded-2xl
                              hover:bg-white/[0.06] hover:border-purple-400/40
                              transition-all duration-300 group">
                        <div class="w-9 h-9 sm:w-10 sm:h-10
                                    bg-gradient-to-br from-purple-400 to-purple-600
                                    rounded-lg md:rounded-xl
                                    flex items-center justify-center shrink-0
                                    shadow-md shadow-purple-500/30 ring-1 ring-white/20
                                    group-hover:scale-110
                                    transition-transform duration-300">
                            <i class="fas fa-chart-line text-white text-xs sm:text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-white text-xs sm:text-sm truncate tracking-tight">التقارير والإحصائيات</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-400 truncate">KPIs وأداء المندوبين</p>
                        </div>
                        <i class="fas fa-chevron-left text-slate-500 group-hover:text-purple-300 transition-colors text-xs"></i>
                    </a>

                    <a href="{{ route('admin.delivery.agents.create') }}"
                       class="flex items-center gap-3 p-3 sm:p-3.5 md:p-4
                              bg-white/[0.03] backdrop-blur-sm border border-white/10
                              rounded-xl md:rounded-2xl
                              hover:bg-white/[0.06] hover:border-emerald-400/40
                              transition-all duration-300 group">
                        <div class="w-9 h-9 sm:w-10 sm:h-10
                                    bg-gradient-to-br from-emerald-400 to-emerald-600
                                    rounded-lg md:rounded-xl
                                    flex items-center justify-center shrink-0
                                    shadow-md shadow-emerald-500/30 ring-1 ring-white/20
                                    group-hover:scale-110
                                    transition-transform duration-300">
                            <i class="fas fa-user-plus text-white text-xs sm:text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-white text-xs sm:text-sm truncate tracking-tight">إضافة مندوب</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-400 truncate">إنشاء حساب مندوب جديد</p>
                        </div>
                        <i class="fas fa-chevron-left text-slate-500 group-hover:text-emerald-300 transition-colors text-xs"></i>
                    </a>

                    <a href="{{ url('/admin/delivery/assignments') }}?status=pending_assignment"
                       class="flex items-center gap-3 p-3 sm:p-3.5 md:p-4
                              bg-white/[0.03] backdrop-blur-sm border border-white/10
                              rounded-xl md:rounded-2xl
                              hover:bg-white/[0.06] hover:border-red-400/40
                              transition-all duration-300 group">
                        <div class="w-9 h-9 sm:w-10 sm:h-10
                                    bg-gradient-to-br from-red-400 to-red-600
                                    rounded-lg md:rounded-xl
                                    flex items-center justify-center shrink-0
                                    shadow-md shadow-red-500/30 ring-1 ring-white/20
                                    group-hover:scale-110
                                    transition-transform duration-300">
                            <i class="fas fa-exclamation-triangle text-white text-xs sm:text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-white text-xs sm:text-sm truncate tracking-tight">المهام العالقة</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-400 truncate tabular-nums">{{ $delivery['pending_assignments'] }} بانتظار الإسناد</p>
                        </div>
                        <i class="fas fa-chevron-left text-slate-500 group-hover:text-red-300 transition-colors text-xs"></i>
                    </a>
                </div>
            </div>
        </section>

        {{-- ═══════════════════════════════════════════════════════════════
             4. QUICK LINKS — Modern Grid
        ═══════════════════════════════════════════════════════════════ --}}
        <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70
                        shadow-sm p-4 sm:p-5 md:p-6 lg:p-8">

            <div class="flex items-center gap-3 mb-5 sm:mb-6 md:mb-7">
                <span class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12
                             bg-gradient-to-br from-amber-400 to-orange-500
                             rounded-xl md:rounded-2xl
                             flex items-center justify-center shrink-0
                             shadow-lg shadow-amber-500/30">
                    <i class="fas fa-bolt text-white text-sm sm:text-base"></i>
                </span>
                <div>
                    <h2 class="text-base sm:text-lg md:text-xl font-bold text-slate-900 tracking-tight">روابط سريعة</h2>
                    <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5">الوصول المباشر لكل الأقسام</p>
                </div>
            </div>

            @php
                $linkGroups = [
[
    'label' => 'الفروع والمتاجر',
    'icon'  => 'fa-store',
    'items' => [
        ['route' => 'admin.branches.index',              'icon' => 'fa-store',   'title' => 'الفروع',            'subtitle' => 'إدارة الفروع',         'color' => 'blue'],
        ['route' => 'admin.products.index',              'icon' => 'fa-box',     'title' => 'المنتجات',          'subtitle' => 'مراجعة المنتجات',      'color' => 'emerald'],
        ['route' => 'admin.categories.index',            'icon' => 'fa-list',    'title' => 'التصنيفات',         'subtitle' => 'إدارة التصنيفات',      'color' => 'teal'],
        
        // ✅ أضف هذا السطر:
        ['route' => 'admin.options.index',               'icon' => 'fa-cubes',   'title' => 'مكتبة الخيارات',    'subtitle' => 'الألوان والمقاسات',    'color' => 'cyan'],
        
        ['route' => 'admin.attributes.index',            'icon' => 'fa-cubes',   'title' => 'الخصائص',           'subtitle' => 'إدارة الخصائص',        'color' => 'rose'],
        ['route' => 'admin.brands.index',                'icon' => 'fa-tag',     'title' => 'العلامات التجارية', 'subtitle' => 'إدارة العلامات',       'color' => 'amber'],
    ],
],
                    [
                        'label' => 'المالية والمحافظ',
                        'icon'  => 'fa-coins',
                        'items' => [
                            ['route' => 'admin.commissions.structures.index', 'icon' => 'fa-percent',         'title' => 'هياكل العمولات',  'subtitle' => 'إدارة العمولات',      'color' => 'indigo'],
                            ['route' => 'admin.commissions.reports.index',          'icon' => 'fa-chart-bar',       'title' => 'تقرير العمولات',  'subtitle' => 'تقارير مالية',         'color' => 'emerald'],
                            ['route' => 'admin.wallets.index',                'icon' => 'fa-wallet',          'title' => 'المحافظ',         'subtitle' => 'إدارة الأرصدة',        'color' => 'emerald'],
                            ['route' => 'admin.withdrawals.index',            'icon' => 'fa-money-bill-wave', 'title' => 'طلبات السحب',     'subtitle' => 'مراجعة السحوبات',      'color' => 'blue'],
                            ['route' => 'admin.payment-gateways.index',       'icon' => 'fa-credit-card',     'title' => 'بوابات الدفع',    'subtitle' => 'إدارة المدفوعات',      'color' => 'orange'],
                            ['route' => 'admin.subscriptions.plans.index',    'icon' => 'fa-crown',           'title' => 'خطط الاشتراك',    'subtitle' => 'إدارة الخطط',          'color' => 'amber'],
                            ['route' => 'admin.subscriptions.branches',       'icon' => 'fa-credit-card',     'title' => 'اشتراكات الفروع', 'subtitle' => 'متابعة الاشتراكات',    'color' => 'rose'],
                        ],
                    ],
                    [
                        'label' => 'التسويق والعروض',
                        'icon'  => 'fa-bullhorn',
                        'items' => [
                            ['route' => 'admin.promotions.index',             'icon' => 'fa-ticket-alt', 'title' => 'العروض والكوبونات', 'subtitle' => 'الحملات الترويجية', 'color' => 'pink'],
                            ['route' => 'admin.banners.index',                'icon' => 'fa-image',      'title' => 'البنرات',          'subtitle' => 'إدارة البنرات',       'color' => 'orange'],
                            ['route' => 'admin.featured-products.index',      'icon' => 'fa-star',       'title' => 'منتجات مميزة',     'subtitle' => 'إدارة التمييز',       'color' => 'amber'],
                            ['route' => 'admin.featured-stores.index',        'icon' => 'fa-store-alt',  'title' => 'متاجر مميزة',      'subtitle' => 'إدارة المتاجر',       'color' => 'pink'],
                            ['route' => 'admin.advertising.packages.index',   'icon' => 'fa-ad',         'title' => 'الباقات الإعلانية', 'subtitle' => 'إدارة الباقات',       'color' => 'orange'],
                            ['route' => 'admin.notifications.index',          'icon' => 'fa-bullhorn',   'title' => 'الإشعارات الجماعية', 'subtitle' => 'إرسال إشعارات',      'color' => 'violet'],
                        ],
                    ],
                    [
                        'label' => 'الدعم والمراجعات',
                        'icon'  => 'fa-headset',
                        'items' => [
                            ['route' => 'admin.support.dashboard',  'icon' => 'fa-headset', 'title' => 'الدعم الفني', 'subtitle' => 'إدارة التذاكر',    'color' => 'orange'],
                            ['route' => 'admin.reviews.index',      'icon' => 'fa-star',    'title' => 'المراجعات',  'subtitle' => 'إدارة المراجعات', 'color' => 'amber'],
                            ['route' => 'admin.reviews.reports',    'icon' => 'fa-flag',    'title' => 'البلاغات',   'subtitle' => 'مراجعة البلاغات', 'color' => 'red'],
                        ],
                    ],
                    [
                        'label' => 'التوصيل والشحن',
                        'icon'  => 'fa-truck',
                        'items' => [
                            ['route' => 'admin.delivery.reports.dashboard',   'icon' => 'fa-motorcycle', 'title' => 'إدارة التوصيل', 'subtitle' => 'مندوبون ومهام', 'color' => 'indigo'],
                            ['route' => 'admin.shipping.carriers.index',      'icon' => 'fa-truck',      'title' => 'شركات الشحن',  'subtitle' => 'إدارة الشحن',   'color' => 'cyan'],
                        ],
                    ],
                    [
                        'label' => 'التقارير',
                        'icon'  => 'fa-chart-pie',
                        'items' => [
                            ['route' => 'admin.reports.dashboard', 'icon' => 'fa-chart-pie', 'title' => 'التقارير ولوحات التحكم', 'subtitle' => 'نظرة شاملة', 'color' => 'indigo'],
                        ],
                    ],
                ];
            @endphp

            @foreach($linkGroups as $group)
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
             5. أحدث النشاطات — Modern List
        ═══════════════════════════════════════════════════════════════ --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-5">

            {{-- أحدث المعاملات --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">
                <div class="flex items-center justify-between mb-4 sm:mb-5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 sm:w-9 sm:h-9
                                    bg-gradient-to-br from-slate-100 to-slate-200
                                    rounded-lg md:rounded-xl
                                    flex items-center justify-center">
                            <i class="fas fa-credit-card text-slate-600 text-xs sm:text-sm"></i>
                        </div>
                        <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 tracking-tight">أحدث المعاملات</h2>
                    </div>
                </div>

                <div class="space-y-2 sm:space-y-2.5">
                    @forelse($latestTransactions as $transaction)
                    <div class="group flex items-center justify-between p-2.5 sm:p-3
                                bg-slate-50/80 hover:bg-white
                                border border-transparent hover:border-slate-200
                                rounded-lg md:rounded-xl gap-2
                                transition-all duration-300">
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] sm:text-[11px] md:text-xs font-mono text-slate-700 truncate">{{ $transaction->transaction_id }}</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 truncate">{{ $transaction->customer->user->full_name ?? 'غير معروف' }}</p>
                        </div>
                        <div class="text-end shrink-0">
                            <p class="font-bold text-[11px] sm:text-xs md:text-sm {{ $transaction->status === 'completed' ? 'text-emerald-700' : 'text-slate-700' }} tabular-nums tracking-tight">
                                {{ number_format($transaction->amount, 0) }} ر.س
                            </p>
                            <span class="inline-flex items-center gap-1 text-[9px] sm:text-[10px] md:text-[11px] px-1.5 sm:px-2 py-0.5 rounded-full font-medium {{ $transaction->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                <span class="w-1 h-1 rounded-full {{ $transaction->status === 'completed' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                {{ $transaction->status === 'completed' ? 'مكتمل' : 'معلق' }}
                            </span>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-8">
                        <div class="w-12 h-12 mx-auto bg-slate-100 rounded-full flex items-center justify-center mb-2">
                            <i class="fas fa-inbox text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 text-xs sm:text-sm">لا توجد معاملات</p>
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- أحدث الفروع --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">
                <div class="flex items-center justify-between mb-4 sm:mb-5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 sm:w-9 sm:h-9
                                    bg-gradient-to-br from-blue-50 to-blue-100
                                    rounded-lg md:rounded-xl
                                    flex items-center justify-center">
                            <i class="fas fa-clipboard-list text-blue-600 text-xs sm:text-sm"></i>
                        </div>
                        <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 tracking-tight">أحدث الفروع</h2>
                    </div>
                    <a href="{{ route('admin.branches.index') }}"
                       class="text-[11px] sm:text-xs md:text-sm text-indigo-600 hover:text-indigo-700 font-medium
                              min-h-[44px] inline-flex items-center px-2 -mx-2 transition-colors">
                        عرض الكل
                        <i class="fas fa-arrow-left ms-1 text-[10px]"></i>
                    </a>
                </div>

                <div class="space-y-2 sm:space-y-2.5">
                    @forelse($latestBranches as $branch)
                    <div class="group flex items-center gap-2.5 p-1.5 sm:p-2
                                hover:bg-slate-50 rounded-lg md:rounded-xl
                                transition-colors duration-200">
                        <div class="relative shrink-0">
                            <img src="{{ $branch->user->avatar_url }}"
                                 class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover ring-2 ring-slate-100"
                                 alt="">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-[11px] sm:text-xs md:text-sm text-slate-900 truncate tracking-tight">{{ $branch->user->full_name }}</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 truncate">{{ $branch->store->name ?? 'بدون متجر' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 sm:py-1
                                     rounded-full text-[9px] sm:text-[10px] md:text-[11px] font-medium shrink-0
                                     {{ $branch->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                            <span class="w-1 h-1 rounded-full {{ $branch->status === 'active' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                            {{ $branch->status === 'active' ? 'نشط' : 'معلق' }}
                        </span>
                    </div>
                    @empty
                    <div class="text-center py-8">
                        <div class="w-12 h-12 mx-auto bg-slate-100 rounded-full flex items-center justify-center mb-2">
                            <i class="fas fa-store text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 text-xs sm:text-sm">لا يوجد فروع</p>
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- أحدث المنتجات --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6">
                <div class="flex items-center justify-between mb-4 sm:mb-5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 sm:w-9 sm:h-9
                                    bg-gradient-to-br from-emerald-50 to-emerald-100
                                    rounded-lg md:rounded-xl
                                    flex items-center justify-center">
                            <i class="fas fa-box text-emerald-600 text-xs sm:text-sm"></i>
                        </div>
                        <h2 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 tracking-tight">أحدث المنتجات</h2>
                    </div>
                    <a href="{{ route('admin.products.index') }}"
                       class="text-[11px] sm:text-xs md:text-sm text-indigo-600 hover:text-indigo-700 font-medium
                              min-h-[44px] inline-flex items-center px-2 -mx-2 transition-colors">
                        عرض الكل
                        <i class="fas fa-arrow-left ms-1 text-[10px]"></i>
                    </a>
                </div>

                <div class="space-y-2 sm:space-y-2.5">
                    @forelse($latestProducts as $product)
                    <div class="group flex items-center gap-2.5 p-1.5 sm:p-2
                                hover:bg-slate-50 rounded-lg md:rounded-xl
                                transition-colors duration-200">
                        <img src="{{ $product->primary_image_url }}"
                             class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12
                                    rounded-lg object-cover bg-slate-100 shrink-0
                                    ring-1 ring-slate-200"
                             alt="">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-[11px] sm:text-xs md:text-sm text-slate-900 truncate tracking-tight">{{ $product->name }}</p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 truncate">{{ $product->branch->user->full_name ?? 'غير معروف' }}</p>
                        </div>
                        <span class="font-bold text-[11px] sm:text-xs md:text-sm text-slate-900 shrink-0 tabular-nums tracking-tight">
                            {{ number_format($product->price, 0) }}
                            <span class="text-[9px] text-slate-500 font-normal">ر.س</span>
                        </span>
                    </div>
                    @empty
                    <div class="text-center py-8">
                        <div class="w-12 h-12 mx-auto bg-slate-100 rounded-full flex items-center justify-center mb-2">
                            <i class="fas fa-box-open text-slate-400"></i>
                        </div>
                        <p class="text-slate-500 text-xs sm:text-sm">لا توجد منتجات</p>
                    </div>
                    @endforelse
                </div>
            </div>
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

    /* Smooth scrollbar globally */
    ::-webkit-scrollbar { width: 8px; height: 8px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgb(203 213 225 / 0.6); border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: rgb(148 163 184 / 0.8); }
</style>
@endpush