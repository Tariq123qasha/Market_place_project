@extends('layouts.app')

@section('title', 'مشترياتي الإعلانية')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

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
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">مشترياتي الإعلانية</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>تابع حالة باقاتك الإعلانية وأداءها</span>
                        </p>
                    </div>
                </div>

                <a href="{{ route('branch.advertising.packages') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-white/10 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-300">
                    <i class="fas fa-plus text-xs group-hover:rotate-90 transition-transform duration-300"></i>
                    <span>شراء باقة جديدة</span>
                </a>
            </div>
        </div>

        {{-- Alerts --}}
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

        @if(session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-[11px] sm:text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- Purchases List --}}
        <div class="space-y-4 sm:space-y-5">
            @forelse($purchases as $purchase)
                @php
                    $typeIcon = match($purchase->package->type) {
                        'featured_products' => 'fas fa-star',
                        'featured_store' => 'fas fa-store',
                        'banner' => 'fas fa-image',
                        'search_priority' => 'fas fa-search',
                        default => 'fas fa-ad'
                    };
                    $typeLabel = match($purchase->package->type) {
                        'featured_products' => 'تمييز منتجات',
                        'featured_store' => 'تمييز متجر',
                        'banner' => 'بانر إعلاني',
                        'search_priority' => 'أولوية بحث',
                        default => 'باقة إعلانية'
                    };
                    $typeGradient = match($purchase->package->type) {
                        'featured_products' => 'from-amber-500 to-orange-600',
                        'featured_store' => 'from-violet-500 to-purple-600',
                        'banner' => 'from-sky-500 to-blue-600',
                        'search_priority' => 'from-emerald-500 to-teal-600',
                        default => 'from-indigo-500 to-purple-600'
                    };
                    $isBannerPackage = $purchase->package->type === 'banner';
                    $isProductPackage = in_array($purchase->package->type, ['featured_products', 'search_priority']);

                    $currentProductCount = is_array($purchase->products_data) ? count($purchase->products_data) : 0;
                    $maxProducts = $purchase->package->max_products;

                    $statusConfig = match($purchase->status) {
                        'active' => ['bg-emerald-100 text-emerald-700 ring-emerald-200/50', 'نشط', 'fa-check-circle'],
                        'expired' => ['bg-slate-100 text-slate-600 ring-slate-200/50', 'منتهي', 'fa-clock'],
                        'refunded' => ['bg-sky-100 text-sky-700 ring-sky-200/50', 'مسترجع', 'fa-undo'],
                        'cancelled' => ['bg-amber-100 text-amber-700 ring-amber-200/50', 'ملغي', 'fa-ban'],
                        default => ['bg-slate-100 text-slate-600 ring-slate-200/50', $purchase->status, 'fa-circle'],
                    };
                @endphp

                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 overflow-hidden">
                    <div class="p-4 sm:p-5 md:p-6">
                        {{-- Header --}}
                        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                            <div class="flex items-start gap-3 sm:gap-4 flex-1 min-w-0">
                                <div class="relative shrink-0">
                                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br {{ $typeGradient }} blur-md opacity-40"></div>
                                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-gradient-to-br {{ $typeGradient }} shadow-lg flex items-center justify-center text-white">
                                        <i class="{{ $typeIcon }} text-lg sm:text-xl"></i>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-bold text-slate-900 text-sm sm:text-base md:text-lg truncate">{{ $purchase->package->name }}</h3>
                                    <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">{{ $typeLabel }}</p>
                                </div>
                            </div>

                            <div class="flex flex-row md:flex-col md:items-end items-center gap-2 md:gap-2 shrink-0">
                                <p class="text-xl sm:text-2xl font-bold text-indigo-600 tabular-nums">
                                    {{ number_format($purchase->amount, 2) }}
                                    <span class="text-xs font-normal text-slate-500">ر.س</span>
                                </p>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] sm:text-[11px] font-bold ring-1 {{ $statusConfig[0] }}">
                                    <i class="fas {{ $statusConfig[2] }} text-[9px]"></i>
                                    <span>{{ $statusConfig[1] }}</span>
                                </span>
                            </div>
                        </div>

                        {{-- Dates --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3 mt-4 sm:mt-5">
                            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3 flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center shrink-0">
                                    <i class="fas fa-calendar-check text-emerald-600 text-[10px]"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] text-slate-500 font-bold">تاريخ البدء</p>
                                    <p class="font-bold text-slate-800 text-xs tabular-nums">{{ $purchase->starts_at ? $purchase->starts_at->format('Y-m-d') : 'فوري' }}</p>
                                </div>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3 flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center shrink-0">
                                    <i class="fas fa-calendar-times text-rose-600 text-[10px]"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] text-slate-500 font-bold">تاريخ الانتهاء</p>
                                    <p class="font-bold text-slate-800 text-xs tabular-nums">{{ $purchase->expires_at->format('Y-m-d') }}</p>
                                </div>
                            </div>
                        </div>

                        {{-- Product Count --}}
                        @if($isProductPackage)
                        <div class="mt-3 flex items-center justify-between bg-indigo-50 border border-indigo-200/60 rounded-xl p-3">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center shrink-0">
                                    <i class="fas fa-box text-indigo-600 text-[10px]"></i>
                                </div>
                                <span class="text-xs font-bold text-indigo-900">المنتجات المستخدمة</span>
                            </div>
                            <span class="font-bold text-indigo-700 text-sm tabular-nums">
                                {{ $currentProductCount }}
                                @if($maxProducts)
                                    <span class="text-slate-500 font-normal text-xs">/ {{ $maxProducts }}</span>
                                @else
                                    <span class="text-slate-500 font-normal text-xs">(غير محدود)</span>
                                @endif
                            </span>
                        </div>
                        @endif

                        {{-- Products List --}}
                        @if($purchase->products_data && $currentProductCount > 0)
                        <div class="mt-4 pt-4 border-t border-slate-100">
                            <p class="text-xs font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                                <i class="fas fa-list-ul text-slate-400 text-[10px]"></i>
                                <span>المنتجات المشمولة</span>
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($purchase->products_data as $productId)
                                    @php $product = \App\Models\Product::find($productId); @endphp
                                    @if($product)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-full text-[10px] font-bold transition-colors">
                                        <i class="fas fa-cube text-[8px]"></i>
                                        <span>{{ $product->name }}</span>
                                    </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        @endif

                        {{-- Actions --}}
                        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap gap-2">
                            @if($purchase->status === 'active')
                                @if($isBannerPackage)
                                <a href="{{ route('branch.banners.create', $purchase) }}"
                                   class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-gradient-to-l from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white font-bold text-xs rounded-xl shadow-md shadow-sky-500/30 active:scale-95 transition-all">
                                    <i class="fas fa-plus-circle text-[10px]"></i>
                                    <span>إنشاء بانر</span>
                                </a>
                                @endif

                                @if($isProductPackage)
                                <a href="{{ route('branch.advertising.add-products.form', $purchase) }}"
                                   class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-gradient-to-l from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs rounded-xl shadow-md shadow-emerald-500/30 active:scale-95 transition-all">
                                    <i class="fas fa-plus-circle text-[10px]"></i>
                                    <span>إضافة منتجات</span>
                                </a>
                                @endif
                            @elseif(in_array($purchase->status, ['expired', 'cancelled']))
                                <a href="{{ route('branch.advertising.purchase', $purchase->package) }}"
                                   class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-gradient-to-l from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 text-white font-bold text-xs rounded-xl shadow-md shadow-indigo-500/30 active:scale-95 transition-all">
                                    <i class="fas fa-shopping-cart text-[10px]"></i>
                                    <span>شراء جديد</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
                    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-slate-100 rounded-2xl mx-auto flex items-center justify-center mb-4">
                        <i class="fas fa-ad text-slate-400 text-3xl sm:text-4xl"></i>
                    </div>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-800 mb-1">لا توجد مشتريات إعلانية</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mb-6">ابدأ بترويج متجرك ومنتجاتك من خلال الباقات الإعلانية</p>
                    <a href="{{ route('branch.advertising.packages') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-95 transition-all">
                        <i class="fas fa-search text-xs"></i>
                        <span>تصفح الباقات</span>
                    </a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($purchases->hasPages())
        <div class="mt-4 sm:mt-6">
            {{ $purchases->links() }}
        </div>
        @endif
    </div>
</div>
@endsection