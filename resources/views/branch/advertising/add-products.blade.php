@extends('layouts.app')

@section('title', 'إضافة منتجات إلى الباقة')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6 md:space-y-8">

        {{-- Hero --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex items-center gap-3 sm:gap-4">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-plus-circle text-white text-base sm:text-xl"></i>
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">
                        إضافة منتجات إلى {{ $purchase->package->name }}
                    </h1>
                    <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2 flex-wrap">
                        <i class="fas fa-info-circle text-[9px]"></i>
                        <span>اختر المنتجات التي تريد {{ $purchase->package->type === 'search_priority' ? 'تعزيزها في البحث' : 'تمييزها' }}</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Errors --}}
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

        <form action="{{ route('branch.advertising.add-products', $purchase) }}" method="POST" class="max-w-4xl mx-auto w-full space-y-4 sm:space-y-6">
            @csrf

            <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
                {{-- Header --}}
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50 flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-box text-white text-[10px]"></i>
                        </div>
                        <h2 class="font-bold text-slate-900 text-sm sm:text-base">المنتجات المتاحة</h2>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-600 text-[10px] font-bold rounded-full tabular-nums">
                        {{ $products->count() }} منتج
                    </span>
                </div>

                {{-- Products --}}
                <div class="divide-y divide-slate-100">
                    @forelse($products as $product)
                    <label class="group flex items-center gap-3 sm:gap-4 p-4 hover:bg-indigo-50/40 transition-colors cursor-pointer">
                        <input type="checkbox" name="product_ids[]" value="{{ $product->id }}"
                               class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer shrink-0">

                        <div class="relative shrink-0 w-14 h-14 rounded-xl bg-slate-100 border border-slate-200/60 overflow-hidden">
                            <img src="{{ $product->primary_image_url ?? 'https://placehold.co/50x50' }}"
                                 alt="{{ $product->name }}"
                                 class="w-full h-full object-cover"
                                 decoding="async"
                                 fetchpriority="high"
                                 onerror="this.onerror=null;this.src='https://placehold.co/50x50?text=؟';">
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $product->name }}</p>
                            <p class="text-[11px] text-slate-500 font-bold mt-0.5 tabular-nums">
                                {{ number_format($product->price, 2) }} <span class="text-slate-400">ر.س</span>
                            </p>
                        </div>

                        <div class="w-8 h-8 rounded-lg bg-slate-100 group-hover:bg-indigo-100 flex items-center justify-center shrink-0 transition-colors">
                            <i class="fas fa-plus text-slate-400 group-hover:text-indigo-600 text-[10px] transition-colors"></i>
                        </div>
                    </label>
                    @empty
                    <div class="p-8 sm:p-12 text-center">
                        <div class="w-16 h-16 mx-auto mb-3 bg-slate-100 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-box text-slate-400 text-2xl"></i>
                        </div>
                        <p class="text-slate-700 font-bold text-sm">لا توجد منتجات نشطة</p>
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- Submit --}}
            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[52px] px-6 py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-indigo-500/30 active:scale-[0.98] transition-all">
                <i class="fas fa-check text-xs"></i>
                <span>إضافة المنتجات المحددة</span>
            </button>
        </form>
    </div>
</div>
@endsection