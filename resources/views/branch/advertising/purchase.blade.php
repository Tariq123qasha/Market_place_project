@extends('layouts.app')

@section('title', 'شراء باقة إعلانية')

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
                            <i class="fas fa-shopping-cart text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">تأكيد شراء الباقة</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span>راجع التفاصيل قبل تأكيد الشراء</span>
                        </p>
                    </div>
                </div>

                <a href="{{ route('branch.advertising.packages') }}"
                   class="group shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/10 hover:bg-white/20 text-white ring-1 ring-white/20 hover:ring-white/40 backdrop-blur-sm font-bold text-xs sm:text-sm rounded-xl transition-all duration-300">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                    <span>العودة للباقات</span>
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

        @if ($errors->any())
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-3.5 sm:p-4">
            <div class="relative flex items-start gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="text-[11px] sm:text-sm font-bold text-rose-900 mb-1">يرجى تصحيح الأخطاء التالية:</p>
                    <ul class="list-disc list-inside text-[11px] sm:text-xs text-rose-700 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        <form action="{{ route('branch.advertising.purchase.store', $package) }}" method="POST" class="max-w-4xl mx-auto w-full space-y-4 sm:space-y-6">
            @csrf

            {{-- Package Details --}}
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                        <i class="fas fa-info-circle text-white text-[10px]"></i>
                    </div>
                    <h2 class="font-bold text-slate-900 text-sm sm:text-base">تفاصيل الباقة</h2>
                </div>

                <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                        <p class="text-[10px] text-slate-500 font-bold mb-0.5">اسم الباقة</p>
                        <p class="font-bold text-slate-900 text-sm">{{ $package->name }}</p>
                    </div>

                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                        <p class="text-[10px] text-slate-500 font-bold mb-0.5">النوع</p>
                        <p class="font-bold text-slate-900 text-sm">
                            @if($package->type === 'featured_products')
                                تمييز منتجات
                            @elseif($package->type === 'featured_store')
                                تمييز متجر
                            @elseif($package->type === 'banner')
                                بنر إعلاني
                            @elseif($package->type === 'search_priority')
                                أولوية بحث
                            @endif
                        </p>
                    </div>

                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                        <p class="text-[10px] text-slate-500 font-bold mb-0.5">المدة</p>
                        <p class="font-bold text-slate-900 text-sm tabular-nums">{{ $package->duration_days }} يوم</p>
                    </div>

                    <div class="bg-emerald-50 border border-emerald-200/60 rounded-xl p-3">
                        <p class="text-[10px] text-emerald-700 font-bold mb-0.5">السعر</p>
                        <p class="font-bold text-emerald-700 text-sm tabular-nums">{{ number_format($package->price, 2) }} ر.س</p>
                    </div>

                    @if($package->max_products)
                    <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                        <p class="text-[10px] text-slate-500 font-bold mb-0.5">الحد الأقصى للمنتجات</p>
                        <p class="font-bold text-slate-900 text-sm tabular-nums">{{ $package->max_products }} منتج</p>
                    </div>
                    @endif

                    @if($package->type === 'search_priority' && isset($package->features['search_boost']))
                    <div class="bg-violet-50 border border-violet-200/60 rounded-xl p-3">
                        <p class="text-[10px] text-violet-700 font-bold mb-0.5">قوة التعزيز في البحث</p>
                        <p class="font-bold text-violet-700 text-sm tabular-nums">{{ $package->features['search_boost'] }}%</p>
                    </div>
                    @endif

                    @if($package->description)
                    <div class="sm:col-span-2 bg-slate-50 border border-slate-200/60 rounded-xl p-3">
                        <p class="text-[10px] text-slate-500 font-bold mb-0.5">الوصف</p>
                        <p class="text-slate-700 text-sm leading-relaxed">{{ $package->description }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Wallet Balance --}}
            @php
                $wallet = auth()->user()->wallet;
            @endphp
            @if($wallet)
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-sky-50 to-blue-50 border border-sky-200/60 shadow-sm p-4">
                <div class="absolute -top-8 -end-8 w-32 h-32 bg-sky-200/30 rounded-full blur-2xl"></div>
                <div class="relative flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 shadow-md shadow-sky-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-wallet text-white text-xs"></i>
                        </div>
                        <span class="text-xs sm:text-sm font-bold text-sky-900">رصيد محفظتك</span>
                    </div>
                    <span class="font-bold text-sky-900 text-sm sm:text-base tabular-nums">
                        {{ number_format($wallet->available_balance, 2) }} <span class="text-xs font-normal text-slate-500">ر.س</span>
                    </span>
                </div>
            </div>
            @endif

            {{-- Products Selection --}}
            @if(in_array($package->type, ['featured_products', 'search_priority']))
            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-indigo-50 via-white to-indigo-50/30 flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-box text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">
                            {{ $package->type === 'search_priority' ? 'اختر المنتجات المراد تعزيزها في البحث' : 'اختر المنتجات المراد تمييزها' }}
                        </h2>
                    </div>
                    @if($products->count() > 0)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full tabular-nums">
                        {{ $products->count() }} منتج
                    </span>
                    @endif
                </div>

                <div class="p-4 sm:p-5">
                    @if($products->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3">
                        @foreach($products as $product)
                        <label class="group flex items-center gap-3 p-3 bg-slate-50 border-2 border-slate-200/60 rounded-xl hover:bg-indigo-50/50 hover:border-indigo-300 transition-all cursor-pointer">
                            <input type="checkbox" name="product_ids[]" value="{{ $product->id }}"
                                   class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer shrink-0">

                            <div class="relative shrink-0 w-12 h-12 rounded-lg bg-slate-100 border border-slate-200/60 overflow-hidden">
                                <img src="{{ $product->primary_image_url ?? 'https://placehold.co/50x50' }}"
                                     alt="{{ $product->name }}"
                                     class="w-full h-full object-cover"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='https://placehold.co/50x50?text=؟';">
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-900 text-sm truncate">{{ $product->name }}</p>
                                <p class="text-[11px] text-slate-500 font-bold mt-0.5 tabular-nums">
                                    {{ number_format($product->price, 2) }} <span class="text-slate-400">ر.س</span>
                                </p>
                            </div>
                        </label>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-8 sm:py-12">
                        <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-box-open text-slate-400 text-2xl"></i>
                        </div>
                        <p class="text-slate-700 font-bold text-sm mb-3">لا توجد منتجات نشطة في متجرك</p>
                        <a href="{{ route('branch.products.create') }}"
                           class="inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md active:scale-95 transition-all">
                            <i class="fas fa-plus text-[10px]"></i>
                            <span>أضف منتجاً</span>
                        </a>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            {{-- Submit --}}
            <button type="submit"
                    @if(in_array($package->type, ['featured_products', 'search_priority']) && $products->count() === 0) disabled @endif
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[56px] px-6 py-4 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 disabled:from-slate-300 disabled:to-slate-400 disabled:cursor-not-allowed text-white font-bold text-base rounded-2xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                <i class="fas fa-check-circle text-lg"></i>
                <span>تأكيد الشراء</span>
            </button>
        </form>
    </div>
</div>
@endsection