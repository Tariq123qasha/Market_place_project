{{-- resources/views/customer/dashboard.blade.php --}}
@extends('layouts.app')
@section('title', 'لوحة التحكم')

@php
    /* ═══════════════════════════════════════════════════════════════
       الإعدادات
    ═══════════════════════════════════════════════════════════════ */
    $enableWishlist = (bool) config('store.enable_wishlist', true);
    $enableCompare  = (bool) config('store.enable_compare', true);
    $returnWindow   = (int)  config('store.return_window_days', 15);
    $guestCheckout  = (bool) config('store.guest_checkout', true);

    $user       = auth()->user();
    $customer   = $user->customer;
    $customerId = $customer?->id;

    /* ═══════════════════════════════════════════════════════════════
       العدادات — كلها هنا
    ═══════════════════════════════════════════════════════════════ */
    $counts = [
        'orders'    => 0,
        'messages'  => 0,
        'wishlist'  => 0,
        'compare'   => 0,
        'returns'   => 0,
        'addresses' => $customer?->addresses?->count() ?? 0,
    ];

    $walletBalance = $user->wallet?->available_balance ?? 0;

    if ($customerId) {
        $counts['orders'] = \App\Models\Order::where('customer_id', $customerId)->count();

        $counts['messages'] = \App\Models\Conversation::where('customer_id', $customerId)
            ->sum('unread_count_customer');

        $counts['wishlist'] = \App\Models\WishlistItem::whereHas('wishlist', fn($q) =>
            $q->where('customer_id', $customerId)
        )->count();

        $counts['compare'] = \App\Models\CompareItem::whereHas('compare', fn($q) =>
            $q->where('customer_id', $customerId)
        )->count();

        $counts['returns'] = \App\Models\ReturnRequest::where('customer_id', $customerId)->count();
    }

    /* ═══════════════════════════════════════════════════════════════
       الشحنة النشطة
    ═══════════════════════════════════════════════════════════════ */
    $activeTask = null;
    if ($customerId) {
        $activeTask = \App\Models\DeliveryTask::with(['agent'])
            ->whereHas('order', fn($q) => $q->where('customer_id', $customerId))
            ->whereNotIn('status', ['delivered', 'returned_to_origin', 'cancelled'])
            ->latest('updated_at')
            ->first();
    }

    /* ═══════════════════════════════════════════════════════════════
       أحدث الطلبات
    ═══════════════════════════════════════════════════════════════ */
    $latestOrders = $customerId
        ? \App\Models\Order::with(['subOrders.deliveryTask.agent'])
            ->where('customer_id', $customerId)
            ->latest()
            ->take(5)
            ->get()
        : collect();

    /* ═══════════════════════════════════════════════════════════════
       ترجمة حالات الطلب إلى العربية + ألوانها
    ═══════════════════════════════════════════════════════════════ */
    $orderStatusLabels = [
        'pending'          => 'قيد الانتظار',
        'awaiting_payment' => 'بانتظار الدفع',
        'confirmed'        => 'مؤكد',
        'processing'       => 'قيد المعالجة',
        'preparing'        => 'قيد التجهيز',
        'ready'            => 'جاهز',
        'shipped'          => 'تم الشحن',
        'out_for_delivery' => 'قيد التوصيل',
        'delivering'       => 'قيد التوصيل',
        'delivered'        => 'تم التسليم',
        'completed'        => 'مكتمل',
        'cancelled'        => 'ملغي',
        'canceled'         => 'ملغي',
        'returned'         => 'مرتجع',
        'refunded'         => 'مسترجع',
        'failed'           => 'فشل',
    ];

    $orderStatusAr = fn($s) => $orderStatusLabels[$s] ?? $s;

    $orderStatusStyle = function ($s) {
        return match ($s) {
            'delivered', 'completed'
                => ['bg-emerald-100', 'text-emerald-700', 'bg-emerald-500'],
            'shipped', 'out_for_delivery', 'delivering'
                => ['bg-indigo-100',  'text-indigo-700',  'bg-indigo-500'],
            'processing', 'preparing', 'ready'
                => ['bg-blue-100',    'text-blue-700',    'bg-blue-500'],
            'pending', 'awaiting_payment'
                => ['bg-amber-100',   'text-amber-700',   'bg-amber-500'],
            'cancelled', 'canceled', 'failed'
                => ['bg-rose-100',    'text-rose-700',    'bg-rose-500'],
            'returned', 'refunded'
                => ['bg-orange-100',  'text-orange-700',  'bg-orange-500'],
            default
                => ['bg-slate-100',   'text-slate-700',   'bg-slate-500'],
        };
    };
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8
                py-4 sm:py-6 md:py-8 lg:py-10
                space-y-4 sm:space-y-6 md:space-y-8 lg:space-y-10">

        {{-- ═══════════════════════════════════════════════════════════════
             1. HERO — الترحيب + تتبع الشحنة النشطة
        ═══════════════════════════════════════════════════════════════ --}}

        {{-- Active Tracking Banner (إذا موجود) --}}
        @if($activeTask && $activeTask->tracking_url)
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-indigo-600 via-purple-600 to-indigo-700
                    shadow-xl shadow-indigo-500/30
                    p-4 sm:p-5 md:p-6 lg:p-8">

            {{-- Decorative orbs --}}
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-white/10 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-400/20 rounded-full blur-3xl"></div>

            {{-- Dotted pattern --}}
            <div class="absolute inset-0 opacity-[0.08]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">

                {{-- Icon --}}
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-white/30 blur-md"></div>
                    <div class="relative w-14 h-14 sm:w-16 sm:h-16
                                bg-white/20 backdrop-blur-md
                                rounded-2xl flex items-center justify-center
                                ring-1 ring-white/30">
                        <i class="fas fa-motorcycle text-white text-2xl sm:text-3xl"></i>
                    </div>
                </div>

                {{-- Info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                        <span class="inline-flex items-center gap-1
                                     px-2.5 py-1
                                     bg-white/20 backdrop-blur-sm
                                     text-[10px] sm:text-[11px] font-bold text-white
                                     rounded-full
                                     ring-1 ring-white/20">
                            <i class="fas fa-receipt text-[9px]"></i>
                            طلب #{{ $activeTask->task_number }}
                        </span>
                        <span class="inline-flex items-center gap-1.5
                                     px-2 py-0.5
                                     text-[10px] sm:text-[11px] font-medium text-white/90">
                            <span class="relative flex w-2 h-2">
                                <span class="absolute inline-flex w-full h-full rounded-full bg-emerald-400 opacity-75 animate-ping"></span>
                                <span class="relative inline-flex rounded-full w-2 h-2 bg-emerald-400"></span>
                            </span>
                            <span>تحديث مباشر</span>
                        </span>
                    </div>

                    <p class="text-lg sm:text-xl md:text-2xl font-bold text-white mb-1 tracking-tight">
                        {{ $activeTask->status->label() }}
                    </p>

                    <p class="text-[11px] sm:text-xs text-white/70 flex items-center gap-1">
                        <i class="far fa-clock"></i>
                        آخر تحديث {{ $activeTask->updated_at->diffForHumans() }}
                    </p>
                </div>

                {{-- CTA --}}
                <a href="{{ $activeTask->tracking_url }}"
                   class="group relative inline-flex items-center justify-center gap-2
                          px-4 sm:px-5 py-3
                          min-h-[48px]
                          bg-white text-indigo-700
                          font-bold text-xs sm:text-sm
                          rounded-xl sm:rounded-2xl
                          shadow-lg shadow-black/10
                          hover:shadow-xl hover:-translate-y-0.5
                          transition-all duration-300
                          shrink-0">
                    <i class="fas fa-map-marked-alt text-sm sm:text-base
                              group-hover:scale-110 transition-transform duration-300"></i>
                    <span>تتبع المندوب مباشرة</span>
                </a>
            </div>

            {{-- Agent Info --}}
            @if($activeTask->agent)
            <div class="relative mt-4 sm:mt-5 pt-4 sm:pt-5
                        border-t border-white/20
                        flex items-center justify-between gap-3 flex-wrap">

                <div class="flex items-center gap-3">
                    <div class="relative shrink-0">
                        <img src="{{ $activeTask->agent->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($activeTask->agent->short_name ?? 'M') . '&background=6366f1&color=fff' }}"
                             alt="{{ $activeTask->agent->short_name }}"
                             class="w-10 h-10 sm:w-11 sm:h-11 rounded-full object-cover ring-2 ring-white/30">
                        <span class="absolute bottom-0 end-0 w-3 h-3 bg-emerald-400 rounded-full ring-2 ring-indigo-700"></span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] sm:text-[11px] text-white/70">المندوب</p>
                        <p class="font-bold text-xs sm:text-sm text-white truncate">
                            {{ $activeTask->agent->short_name ?: $activeTask->agent->full_name }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <div class="text-center">
                        <p class="text-[10px] sm:text-[11px] text-white/70">التقييم</p>
                        <p class="font-bold text-xs sm:text-sm text-white tabular-nums flex items-center gap-1">
                            <i class="fas fa-star text-amber-300 text-[10px]"></i>
                            {{ number_format($activeTask->agent->rating_avg ?? 5, 1) }}
                        </p>
                    </div>

                    @if($activeTask->agent->phone)
                    <a href="tel:{{ $activeTask->agent->phone }}"
                       class="w-10 h-10 sm:w-11 sm:h-11
                              bg-white/20 backdrop-blur-sm
                              rounded-full flex items-center justify-center
                              hover:bg-white/30 hover:scale-110
                              transition-all duration-200
                              ring-1 ring-white/20"
                       aria-label="اتصل بالمندوب">
                        <i class="fas fa-phone text-sm text-white"></i>
                    </a>
                    @endif
                </div>
            </div>
            @endif
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════
             2. HERO — الترحيب
        ═══════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl
                    bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900
                    shadow-xl shadow-indigo-950/10
                    p-5 sm:p-6 md:p-8 lg:p-10">

            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute top-1/2 start-1/2 w-96 h-96 bg-cyan-500/5 rounded-full blur-3xl"></div>

            <div class="absolute inset-0 opacity-[0.03]"
                 style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 sm:gap-6">
                <div class="flex items-center gap-3 sm:gap-4 md:gap-5 min-w-0 flex-1">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-full bg-gradient-to-tr from-indigo-400 to-purple-400 blur-md opacity-60"></div>
                        <img src="{{ $user->avatar_url }}"
                             alt="{{ $user->full_name }}"
                             class="relative w-14 h-14 sm:w-16 sm:h-16 md:w-20 md:h-20
                                    rounded-full object-cover ring-2 ring-white/20"
                             onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($user->full_name) }}&background=6366f1&color=fff&size=200'">
                        <span class="absolute bottom-0.5 end-0.5 w-3.5 h-3.5 sm:w-4 sm:h-4 bg-emerald-400 rounded-full ring-2 ring-slate-900">
                            <span class="absolute inset-0 rounded-full bg-emerald-400 animate-ping opacity-75"></span>
                        </span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] sm:text-[11px] md:text-xs font-medium text-indigo-300/90 uppercase tracking-[0.15em] mb-1">
                            حسابي
                        </p>
                        <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-white tracking-tight mb-1.5 truncate">
                            مرحباً، {{ $user->first_name }}
                            <span class="inline-block animate-[wave_2s_ease-in-out_infinite] origin-[70%_70%]">👋</span>
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-400 truncate">{{ $user->email }}</p>
                    </div>
                </div>

                <a href="{{ route('profile.edit') }}"
                   class="group relative inline-flex items-center justify-center gap-2
                          px-4 sm:px-5 py-3
                          min-h-[48px]
                          bg-white/10 backdrop-blur-md
                          text-white
                          font-semibold text-xs sm:text-sm
                          rounded-xl md:rounded-2xl
                          ring-1 ring-white/20
                          hover:bg-white/20 hover:ring-white/30
                          hover:-translate-y-0.5
                          transition-all duration-300
                          shrink-0">
                    <i class="fas fa-user-edit text-sm
                              group-hover:rotate-12 transition-transform duration-300"></i>
                    <span>تعديل الملف</span>
                </a>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             3. KPI GRID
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

                {{-- الطلبات --}}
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
                            <i class="fas fa-shopping-bag text-blue-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400/40 group-hover:bg-blue-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $counts['orders'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">الطلبات</p>
                </div>

                {{-- الرسائل --}}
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
                            <i class="fas fa-comments text-emerald-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        @if($counts['messages'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        @endif
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $counts['messages'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">رسائل غير مقروءة</p>
                </div>

                {{-- المفضلة --}}
                @if($enableWishlist)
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
                            <i class="fas fa-heart text-rose-500 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400/40 group-hover:bg-rose-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $counts['wishlist'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">المفضلة</p>
                </div>
                @endif

                {{-- المقارنة --}}
                @if($enableCompare)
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
                            <i class="fas fa-exchange-alt text-violet-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-violet-400/40 group-hover:bg-violet-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $counts['compare'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">المقارنة</p>
                </div>
                @endif

                {{-- المحفظة --}}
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
                        {{ number_format($walletBalance, 0) }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">المحفظة (ر.س)</p>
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
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $counts['returns'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">طلبات الإرجاع</p>
                </div>

                {{-- العناوين --}}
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
                            <i class="fas fa-map-marker-alt text-indigo-600 text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400/40 group-hover:bg-indigo-400 transition-colors"></span>
                    </div>
                    <p class="text-lg sm:text-2xl md:text-3xl font-bold text-slate-900 tabular-nums tracking-tight leading-none truncate">
                        {{ $counts['addresses'] }}
                    </p>
                    <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-1 truncate">عناويني</p>
                </div>

                {{-- سياسة الإرجاع --}}
                <div class="col-span-2 sm:col-span-1
                            group relative overflow-hidden
                            rounded-xl md:rounded-2xl
                            p-3 sm:p-4 md:p-5 lg:p-6
                            bg-gradient-to-br from-amber-50 via-orange-50 to-amber-50
                            border border-amber-200/60
                            hover:border-amber-300 hover:shadow-lg hover:shadow-amber-500/10
                            hover:-translate-y-0.5
                            transition-all duration-300">
                    <div class="absolute -top-8 -end-8 w-24 h-24 bg-amber-200/30 rounded-full blur-2xl"></div>
                    <div class="relative flex items-start gap-2.5 sm:gap-3">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 md:w-11 md:h-11
                                    rounded-lg md:rounded-xl
                                    bg-gradient-to-br from-amber-400 to-orange-500
                                    shadow-md shadow-amber-500/30
                                    flex items-center justify-center shrink-0
                                    group-hover:scale-105
                                    transition-transform duration-300">
                            <i class="fas fa-shield-alt text-white text-xs sm:text-sm md:text-base"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-800 text-[11px] sm:text-xs md:text-sm mb-0.5">
                                سياسة الإرجاع
                            </p>
                            <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-600 leading-relaxed">
                                إرجاع خلال <strong class="text-amber-700">{{ $returnWindow }} يوم</strong> من التسليم
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════
             4. QUICK LINKS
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
                    <h2 class="text-base sm:text-lg md:text-xl font-bold text-slate-900 tracking-tight">روابط سريعة</h2>
                    <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5">الوصول المباشر لكل الأقسام</p>
                </div>
            </div>

            @php
                $quickLinks = array_values(array_filter([
                    ['route' => 'orders.index',              'icon' => 'fa-shopping-bag',   'title' => 'طلباتي',      'subtitle' => 'عرض الطلبات',        'color' => 'blue'],
                    $enableWishlist ? ['route' => 'wishlist.index', 'icon' => 'fa-heart',   'title' => 'المفضلة',     'subtitle' => 'قوائم الرغبات',       'color' => 'rose'] : null,
                    ['route' => 'customer.addresses.index',  'icon' => 'fa-map-marker-alt', 'title' => 'عناويني',     'subtitle' => $counts['addresses'] . ' عناوين', 'color' => 'indigo'],
                    ['route' => 'customer.returns.index',    'icon' => 'fa-undo-alt',       'title' => 'طلبات الإرجاع', 'subtitle' => 'متابعة المرتجعات',    'color' => 'orange'],
                    ['route' => 'chat.index',                'icon' => 'fa-comments',       'title' => 'محادثاتي',    'subtitle' => 'التواصل مع المتاجر',  'color' => 'emerald'],
                    ['route' => 'notifications.index',       'icon' => 'fa-bell',           'title' => 'الإشعارات',   'subtitle' => 'آخر التحديثات',       'color' => 'amber'],
                    ['route' => 'wallet.index',              'icon' => 'fa-wallet',         'title' => 'محفظتي',      'subtitle' => 'الرصيد والمعاملات',   'color' => 'teal'],
                    ['route' => 'profile.edit',              'icon' => 'fa-user-cog',       'title' => 'الإعدادات',   'subtitle' => 'الملف الشخصي',        'color' => 'violet'],
                ]));
            @endphp

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-2.5 md:gap-3">
                @foreach($quickLinks as $link)
                <a href="{{ route($link['route']) }}"
                   class="group relative flex items-center gap-2 sm:gap-2.5
                          p-2.5 sm:p-3
                          bg-slate-50/80 hover:bg-white
                          border border-transparent hover:border-{{ $link['color'] }}-200
                          rounded-xl md:rounded-2xl
                          hover:shadow-md hover:shadow-{{ $link['color'] }}-500/5
                          transition-all duration-300">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10
                                rounded-lg md:rounded-xl
                                bg-gradient-to-br from-{{ $link['color'] }}-400 to-{{ $link['color'] }}-600
                                shadow-sm shadow-{{ $link['color'] }}-500/20
                                flex items-center justify-center shrink-0
                                group-hover:scale-110 group-hover:rotate-3
                                transition-transform duration-300">
                        <i class="fas {{ $link['icon'] }} text-white text-[10px] sm:text-xs md:text-sm"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="font-semibold text-slate-800 block text-[11px] sm:text-xs md:text-sm truncate tracking-tight">
                            {{ $link['title'] }}
                        </span>
                        <span class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 truncate block">
                            {{ $link['subtitle'] }}
                        </span>
                    </div>
                </a>
                @endforeach
            </div>
        </section>

        {{-- ═══════════════════════════════════════════════════════════════
             5. أحدث الطلبات
        ═══════════════════════════════════════════════════════════════ --}}
        <section class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm
                        p-4 sm:p-5 md:p-6 lg:p-8">

            <div class="flex items-center justify-between mb-4 sm:mb-5 md:mb-6">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12
                                 bg-gradient-to-br from-blue-500 to-indigo-600
                                 rounded-xl md:rounded-2xl
                                 flex items-center justify-center shrink-0
                                 shadow-lg shadow-blue-500/30">
                        <i class="fas fa-clipboard-list text-white text-sm sm:text-base"></i>
                    </span>
                    <div>
                        <h2 class="text-base sm:text-lg md:text-xl font-bold text-slate-900 tracking-tight">أحدث الطلبات</h2>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5">آخر 5 طلبات</p>
                    </div>
                </div>
                <a href="{{ route('orders.index') }}"
                   class="text-[11px] sm:text-xs md:text-sm text-indigo-600 hover:text-indigo-700 font-medium
                          min-h-[44px] inline-flex items-center px-2 -mx-2
                          transition-colors shrink-0">
                    عرض الكل
                    <i class="fas fa-arrow-left ms-1 text-[10px]"></i>
                </a>
            </div>

            @if($latestOrders->count() > 0)
            <div class="space-y-2 sm:space-y-2.5 md:space-y-3">

                @foreach($latestOrders as $order)
                @php
                    $orderTask = $order->subOrders
                        ->pluck('deliveryTask')
                        ->filter()
                        ->first(fn($t) => $t && !$t->status->isTerminal());

                    $statusAr    = $orderStatusAr($order->status);
                    $statusStyle = $orderStatusStyle($order->status);
                @endphp

                <div class="group relative flex items-center gap-3
                            p-3 sm:p-4
                            bg-slate-50/80 hover:bg-white
                            border border-transparent hover:border-slate-200
                            rounded-xl md:rounded-2xl
                            hover:shadow-md
                            transition-all duration-300">

                    {{-- Order Icon --}}
                    <div class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12
                                rounded-xl
                                bg-gradient-to-br from-blue-50 to-indigo-100
                                ring-1 ring-blue-200/50
                                flex items-center justify-center shrink-0
                                group-hover:scale-105
                                transition-transform duration-300">
                        <i class="fas fa-receipt text-blue-600 text-sm md:text-base"></i>
                    </div>

                    {{-- Order Info --}}
                    <a href="{{ route('orders.show', $order) }}"
                       class="flex-1 min-w-0 group/link">
                        <p class="font-semibold text-slate-900 text-xs sm:text-sm md:text-base
                                  truncate tracking-tight
                                  group-hover/link:text-indigo-600
                                  transition-colors">
                            {{ $order->order_number }}
                        </p>
                        <p class="text-[10px] sm:text-[11px] md:text-xs text-slate-500 mt-0.5 flex items-center gap-1.5">
                            <i class="far fa-calendar text-[9px]"></i>
                            {{ $order->created_at->format('Y-m-d') }}
                        </p>
                    </a>

                    {{-- Price + Status (Desktop) --}}
                    <div class="hidden sm:block text-end shrink-0">
                        <p class="font-bold text-slate-900 text-xs sm:text-sm tabular-nums tracking-tight">
                            {{ number_format($order->grand_total, 0) }}
                            <span class="text-[10px] text-slate-500 font-normal">ر.س</span>
                        </p>
                        <span class="inline-flex items-center gap-1 mt-0.5
                                     text-[10px] sm:text-[11px]
                                     px-1.5 py-0.5 rounded-full font-medium
                                     {{ $statusStyle[0] }} {{ $statusStyle[1] }}">
                            <span class="w-1 h-1 rounded-full {{ $statusStyle[2] }}"></span>
                            {{ $statusAr }}
                        </span>
                    </div>

                    {{-- Track Button --}}
                    @if($orderTask && $orderTask->tracking_url)
                    <a href="{{ $orderTask->tracking_url }}"
                       class="group/track relative inline-flex items-center gap-1.5
                              px-3 py-2
                              min-h-[40px]
                              bg-gradient-to-l from-indigo-600 to-purple-600
                              text-white text-[10px] sm:text-xs font-bold
                              rounded-lg sm:rounded-xl
                              shadow-md shadow-indigo-500/20
                              hover:shadow-lg hover:shadow-indigo-500/30
                              hover:-translate-y-0.5
                              transition-all duration-300
                              shrink-0">
                        <i class="fas fa-map-marker-alt text-[10px] animate-pulse"></i>
                        <span class="hidden sm:inline">تتبع</span>
                    </a>
                    @else
                    <i class="fas fa-chevron-left text-slate-300 text-xs
                              group-hover:text-indigo-500
                              group-hover:-translate-x-1
                              transition-all duration-300"></i>
                    @endif
                </div>
                @endforeach
            </div>

            @else
            {{-- Empty State --}}
            <div class="text-center py-10 sm:py-12">
                <div class="w-14 h-14 sm:w-16 sm:h-16 mx-auto mb-3
                            bg-gradient-to-br from-blue-100 to-indigo-100
                            rounded-2xl
                            flex items-center justify-center
                            ring-1 ring-blue-200/50">
                    <i class="fas fa-shopping-bag text-blue-500 text-xl sm:text-2xl"></i>
                </div>
                <p class="text-slate-700 font-semibold text-sm sm:text-base">لا توجد طلبات بعد</p>
                <p class="text-slate-500 text-[11px] sm:text-xs mt-1 mb-4">ابدأ بتصفح المنتجات وأضف أول طلب</p>
                <a href="{{ route('products.index') }}"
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
                    <i class="fas fa-shopping-cart text-xs"></i>
                    تصفح المنتجات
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

    [x-cloak] { display: none !important; }

    ::-webkit-scrollbar { width: 8px; height: 8px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgb(203 213 225 / 0.6); border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: rgb(148 163 184 / 0.8); }
</style>
@endpush