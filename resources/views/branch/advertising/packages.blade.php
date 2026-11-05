@extends('layouts.app')

@section('title', 'الباقات الإعلانية')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        @php
            $hasPurchases = \App\Models\BranchAdPurchase::where('branch_id', auth()->user()->branch?->id)->exists();
        @endphp

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-bullhorn text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">الباقات الإعلانية</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>اختر الباقة المناسبة لتعزيز ظهور منتجاتك ومتجرك وزيادة مبيعاتك</span>
                        </p>
                    </div>
                </div>

                @if($hasPurchases)
                <a href="{{ route('branch.advertising.my-ads') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                    <i class="fas fa-history text-xs"></i>
                    <span>مشترياتي الإعلانية</span>
                </a>
                @endif
            </div>
        </div>

        {{-- Alerts --}}
        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-circle text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        @if(session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        {{-- Packages Grid --}}
        @if($packages->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5 md:gap-6">
            @foreach($packages as $package)
                @php
                    $typeIcon = match($package->type) {
                        'featured_products' => 'fa-star',
                        'featured_store' => 'fa-store',
                        'banner' => 'fa-image',
                        'search_priority' => 'fa-search',
                        default => 'fa-ad'
                    };
                    $typeLabel = match($package->type) {
                        'featured_products' => 'تمييز منتجات',
                        'featured_store' => 'تمييز متجر',
                        'banner' => 'بانر إعلاني',
                        'search_priority' => 'أولوية بحث',
                        default => 'إعلان'
                    };
                    $typeGradient = match($package->type) {
                        'featured_products' => 'from-amber-500 to-orange-600 shadow-amber-500/30',
                        'featured_store' => 'from-violet-500 to-purple-600 shadow-violet-500/30',
                        'banner' => 'from-sky-500 to-blue-600 shadow-sky-500/30',
                        'search_priority' => 'from-emerald-500 to-teal-600 shadow-emerald-500/30',
                        default => 'from-indigo-500 to-purple-600 shadow-indigo-500/30'
                    };
                    $typeBadgeColor = match($package->type) {
                        'featured_products' => 'bg-amber-50 text-amber-700 ring-amber-200/50',
                        'featured_store' => 'bg-violet-50 text-violet-700 ring-violet-200/50',
                        'banner' => 'bg-sky-50 text-sky-700 ring-sky-200/50',
                        'search_priority' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/50',
                        default => 'bg-indigo-50 text-indigo-700 ring-indigo-200/50'
                    };

                    $isUnlimitedProducts = is_null($package->max_products) || $package->max_products == 0;
                    $isUnlimitedBanners = is_null($package->max_banners) || $package->max_banners == 0;

                    $allowedPlacements = $package->features['placements'] ?? [];
                    $searchBoost = $package->features['search_boost'] ?? null;
                @endphp

                <div class="group bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-xl hover:-translate-y-1 hover:border-indigo-200 transition-all duration-300 overflow-hidden flex flex-col">

                    {{-- Body --}}
                    <div class="p-5 sm:p-6 flex-1">

                        {{-- Icon + Badge --}}
                        <div class="flex items-start justify-between mb-4">
                            <div class="relative shrink-0">
                                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br {{ $typeGradient }} blur-md opacity-40"></div>
                                <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-br {{ $typeGradient }} shadow-lg flex items-center justify-center text-white group-hover:scale-110 transition-transform duration-300">
                                    <i class="fas {{ $typeIcon }} text-lg sm:text-2xl"></i>
                                </div>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold ring-1 {{ $typeBadgeColor }}">
                                {{ $typeLabel }}
                            </span>
                        </div>

                        {{-- Name + Description --}}
                        <h3 class="text-lg sm:text-xl font-bold text-slate-900 mb-1 truncate">{{ $package->name }}</h3>
                        @if($package->description)
                            <p class="text-xs sm:text-sm text-slate-500 mb-4 leading-relaxed line-clamp-2">{{ $package->description }}</p>
                        @endif

                        {{-- Details --}}
                        <div class="space-y-2 sm:space-y-2.5 text-xs sm:text-sm mb-4">

                            {{-- Duration --}}
                            <div class="flex justify-between items-center gap-2">
                                <span class="text-slate-500 font-bold inline-flex items-center gap-1.5">
                                    <i class="fas fa-clock text-[10px] text-slate-400"></i>
                                    <span>المدة</span>
                                </span>
                                <span class="font-bold text-slate-800 tabular-nums">{{ $package->duration_days }} يوم</span>
                            </div>

                            {{-- Products --}}
                            @if(in_array($package->type, ['featured_products', 'search_priority']))
                            <div class="flex justify-between items-center gap-2">
                                <span class="text-slate-500 font-bold inline-flex items-center gap-1.5">
                                    <i class="fas fa-box text-[10px] text-slate-400"></i>
                                    <span>المنتجات</span>
                                </span>
                                <span @class([
                                    'font-bold tabular-nums',
                                    'text-emerald-600' => $isUnlimitedProducts,
                                    'text-slate-800' => !$isUnlimitedProducts,
                                ])>
                                    {{ $isUnlimitedProducts ? 'غير محدود' : $package->max_products }}
                                </span>
                            </div>
                            @endif

                            {{-- Banners --}}
                            @if($package->type === 'banner')
                            <div class="flex justify-between items-center gap-2">
                                <span class="text-slate-500 font-bold inline-flex items-center gap-1.5">
                                    <i class="fas fa-image text-[10px] text-slate-400"></i>
                                    <span>البانرات</span>
                                </span>
                                <span @class([
                                    'font-bold tabular-nums',
                                    'text-emerald-600' => $isUnlimitedBanners,
                                    'text-slate-800' => !$isUnlimitedBanners,
                                ])>
                                    {{ $isUnlimitedBanners ? 'غير محدود' : $package->max_banners }}
                                </span>
                            </div>
                            @endif

                            {{-- Placements --}}
                            @if($package->type === 'banner' && !empty($allowedPlacements))
                            <div>
                                <span class="text-slate-500 font-bold block mb-1.5 inline-flex items-center gap-1.5">
                                    <i class="fas fa-map-marker-alt text-[10px] text-slate-400"></i>
                                    <span>المواضع المسموحة</span>
                                </span>
                                <div class="flex flex-wrap gap-1">
                                    @foreach($allowedPlacements as $placement)
                                        <span class="px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full text-[10px] font-bold">{{ $placement }}</span>
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            {{-- Search Boost --}}
                            @if($package->type === 'search_priority' && $searchBoost)
                            <div class="flex justify-between items-center gap-2">
                                <span class="text-slate-500 font-bold inline-flex items-center gap-1.5">
                                    <i class="fas fa-search text-[10px] text-slate-400"></i>
                                    <span>قوة التعزيز</span>
                                </span>
                                <span class="font-bold text-indigo-600 tabular-nums">{{ $searchBoost }}%</span>
                            </div>
                            @endif
                        </div>

                        {{-- Price --}}
                        <div class="bg-gradient-to-br from-slate-50 to-indigo-50/50 border border-slate-200/60 rounded-xl p-3 text-center">
                            <p class="text-xl sm:text-2xl md:text-3xl font-bold text-indigo-600 tabular-nums">
                                {{ number_format($package->price, 2) }}
                                <span class="text-xs sm:text-sm font-normal text-slate-500">ر.س</span>
                            </p>
                        </div>
                    </div>

                    {{-- CTA --}}
                    <div class="p-5 sm:p-6 pt-0">
                        <a href="{{ route('branch.advertising.purchase', $package) }}"
                           class="group/btn w-full inline-flex items-center justify-center gap-2 min-h-[48px] px-4 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                            <i class="fas fa-shopping-cart text-xs group-hover/btn:scale-110 transition-transform"></i>
                            <span>شراء الباقة</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        @else
        <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
            <div class="w-20 h-20 sm:w-24 sm:h-24 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-4">
                <i class="fas fa-ad text-slate-400 text-3xl sm:text-4xl"></i>
            </div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-800 mb-1">لا توجد باقات إعلانية متاحة</h2>
            <p class="text-slate-500 text-xs sm:text-sm">عد لاحقاً أو تواصل مع الإدارة لمعرفة الباقات القادمة</p>
        </div>
        @endif
    </div>
</div>
@endsection