{{-- resources/views/products/index.blade.php --}}
@extends('layouts.app')

@section('title', $searchQuery ? 'نتائج البحث عن: ' . $searchQuery : 'جميع المنتجات')
@section('meta_description', $searchQuery
    ? 'نتائج البحث عن "' . $searchQuery . '" في ' . config('app.name')
    : 'تصفح جميع المنتجات من أفضل المتاجر')

@php
    $hasActiveFilters = request()->hasAny(['category_id', 'brand_id', 'min_price', 'max_price', 'sort']);
    $activeCategory   = request('category_id') ? $categories->firstWhere('id', request('category_id')) : null;
    $activeBrand      = request('brand_id')    ? $brands->firstWhere('id', request('brand_id'))       : null;
@endphp

@section('content')
<div class="bg-slate-50/70 min-h-screen" x-data="{ filtersOpen: false }">

    {{-- ═══════════════════════════════════════════════════════════════
         1. HERO — SEARCH (2 Orbs بدل 3)
    ═══════════════════════════════════════════════════════════════ --}}
  <section class="relative z-30 bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900">
        <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-500/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-500/15 rounded-full blur-3xl"></div>

        <div class="absolute inset-0 opacity-[0.03]"
             style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

        <div class="relative max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-6 sm:py-10 md:py-12 lg:py-14">

            <div class="flex items-center gap-3 sm:gap-4 mb-5 sm:mb-6">
                <div class="relative shrink-0">
                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                    <div class="relative w-11 h-11 sm:w-12 sm:h-12 md:w-14 md:h-14 rounded-xl md:rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/20 flex items-center justify-center">
                        <i class="fas fa-search text-white text-base sm:text-lg"></i>
                    </div>
                </div>

                <div class="text-white min-w-0 flex-1">
                    <h1 class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold tracking-tight truncate">
                        @if($searchQuery)
                            نتائج البحث
                        @elseif($activeCategory)
                            {{ $activeCategory->name }}
                        @else
                            تصفح المنتجات
                        @endif
                    </h1>
                    <p class="text-[11px] sm:text-xs md:text-sm text-slate-300 mt-0.5 truncate">
                        @if($searchQuery)
                            عن: "<span class="font-bold text-white">{{ $searchQuery }}</span>"
                        @elseif($activeCategory)
                            <i class="fas fa-folder text-[10px] text-indigo-300"></i>
                            تصفح منتجات قسم {{ $activeCategory->name }}
                        @else
                            <i class="fas fa-magic text-[10px] text-indigo-300"></i>
                            استخدم البحث الذكي للعثور على ما تريد
                        @endif
                    </p>
                </div>
            </div>

            <div class="max-w-3xl">
                @include('partials.search-dropdown', [
                    'variant'      => 'full',
                    'source'       => 'products_page',
                    'placeholder'  => 'اكتب اسم منتج، ماركة، أو تصنيف...',
                    'initialQuery' => $searchQuery,
                ])
            </div>
        </div>
    </section>

   <div class="relative z-10 max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 space-y-4 sm:space-y-6">

        {{-- 2. SEARCH INFO --}}
    {{-- ✅ إخفاء قسم بحثك الأخير عند وجود عملية بحث نشطة --}}
@if(!$searchQuery)
    @include('frontend.products.partials.search-info', [
        'searchQuery'     => $searchQuery,
        'correctedQuery'  => $correctedQuery ?? null,
        'recentSearches'  => $recentSearches ?? collect(),
        'popularSearches' => $popularSearches ?? collect(),
    ])
@endif

        {{-- 3. BREADCRUMB --}}
        <nav aria-label="مسار التنقل" class="flex items-center gap-1.5 sm:gap-2 text-[10px] sm:text-xs md:text-sm text-slate-500 flex-wrap">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1 hover:text-indigo-600 transition-colors duration-150 shrink-0">
                <i class="fas fa-home text-[9px] sm:text-[10px]"></i>
                <span>الرئيسية</span>
            </a>
            <i class="fas fa-chevron-left text-[7px] text-slate-300 shrink-0"></i>

            @if($activeCategory)
                @php
                    $breadcrumbs = [];
                    $current = $activeCategory;
                    while ($current) {
                        array_unshift($breadcrumbs, $current);
                        $current = $current->parent;
                    }
                @endphp

                @foreach($breadcrumbs as $bc)
                    @if(!$loop->last)
                        <a href="{{ route('products.index', ['category_id' => $bc->id]) }}" class="hover:text-indigo-600 transition-colors duration-150 shrink-0">
                            {{ $bc->name }}
                        </a>
                        <i class="fas fa-chevron-left text-[7px] text-slate-300 shrink-0"></i>
                    @else
                        <span class="text-slate-900 font-semibold truncate">{{ $bc->name }}</span>
                    @endif
                @endforeach
            @else
                <span class="text-slate-900 font-semibold truncate">
                    @if($searchQuery) نتائج البحث @else المنتجات @endif
                </span>
            @endif
        </nav>

        {{-- 4. MAIN LAYOUT --}}
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 sm:gap-5 md:gap-6">

            {{-- Sidebar Filters --}}
            <aside class="lg:col-span-1">

                {{-- Mobile Toggle --}}
                <button type="button" @click="filtersOpen = !filtersOpen"
                        :aria-expanded="filtersOpen"
                        class="lg:hidden w-full min-h-[52px] px-4 bg-white hover:bg-slate-50 border border-slate-200/70 rounded-2xl flex items-center justify-between transition-colors duration-150">
                    <span class="inline-flex items-center gap-2 font-bold text-slate-800 text-xs sm:text-sm">
                        <i class="fas fa-sliders-h text-indigo-500"></i>
                        <span>الفلاتر</span>
                        @if($hasActiveFilters)
                        <span class="relative flex w-2 h-2">
                            <span class="absolute inline-flex w-full h-full rounded-full bg-rose-500 opacity-75 animate-ping"></span>
                            <span class="relative inline-flex rounded-full w-2 h-2 bg-rose-500"></span>
                        </span>
                        @endif
                    </span>
                    <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform duration-150" :class="filtersOpen && 'rotate-180'"></i>
                </button>

                {{-- Filter Form (Alpine mobile + CSS desktop) --}}
                <form method="GET" action="{{ route('products.index') }}"
                      x-show="filtersOpen"
                      x-cloak
                      class="lg:!block bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-4 sm:p-5 lg:sticky lg:top-20 space-y-4 sm:space-y-5 mt-3 lg:mt-0">

                    @if($searchQuery)
                    <input type="hidden" name="search" value="{{ $searchQuery }}">
                    @endif

                    {{-- Header --}}
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                                <i class="fas fa-sliders-h text-white text-xs"></i>
                            </div>
                            <h3 class="font-bold text-slate-900 text-xs sm:text-sm">الفلاتر</h3>
                        </div>
                        @if($hasActiveFilters)
                        <a href="{{ route('products.index', $searchQuery ? ['search' => $searchQuery] : []) }}"
                           class="group inline-flex items-center gap-1 min-h-[36px] px-2 -mx-2 text-[10px] sm:text-xs font-bold text-rose-600 hover:text-rose-700 transition-colors duration-150">
                            <i class="fas fa-times-circle text-[10px] group-hover:rotate-90 transition-transform duration-200"></i>
                            <span>مسح</span>
                        </a>
                        @endif
                    </div>

                    {{-- Category --}}
                    <div>
                        <label class="flex items-center gap-1.5 text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-2">
                            <i class="fas fa-folder text-indigo-500 text-[10px]"></i>
                            <span>التصنيف</span>
                        </label>
                        <select name="category_id" class="w-full px-3 py-3 min-h-[44px] bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-colors duration-150">
                            <option value="">كل التصنيفات</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>
                                {{ str_repeat('— ', $cat->depth ?? 0) }}{{ $cat->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Brand --}}
                    @if($brands->count() > 0)
                    <div>
                        <label class="flex items-center gap-1.5 text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-2">
                            <i class="fas fa-tag text-pink-500 text-[10px]"></i>
                            <span>الماركة</span>
                        </label>
                        <select name="brand_id" class="w-full px-3 py-3 min-h-[44px] bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-colors duration-150">
                            <option value="">كل الماركات</option>
                            @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>
                                {{ $brand->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    {{-- Price --}}
                    <div>
                        <label class="flex items-center gap-1.5 text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-2">
                            <i class="fas fa-money-bill-wave text-emerald-500 text-[10px]"></i>
                            <span>نطاق السعر (ر.س)</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="من" min="0" inputmode="numeric"
                                   class="w-full px-3 py-3 min-h-[44px] bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 tabular-nums focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-colors duration-150">
                            <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="إلى" min="0" inputmode="numeric"
                                   class="w-full px-3 py-3 min-h-[44px] bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 tabular-nums focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-colors duration-150">
                        </div>
                    </div>

                    {{-- Sort --}}
                    <div>
                        <label class="flex items-center gap-1.5 text-[10px] sm:text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-2">
                            <i class="fas fa-sort text-purple-500 text-[10px]"></i>
                            <span>ترتيب حسب</span>
                        </label>
                        <select name="sort" class="w-full px-3 py-3 min-h-[44px] bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-colors duration-150">
                            <option value="relevance"   @selected(request('sort', 'relevance') === 'relevance')>الأكثر صلة</option>
                            <option value="latest"      @selected(request('sort') === 'latest')>الأحدث</option>
                            <option value="price_asc"   @selected(request('sort') === 'price_asc')>السعر: الأقل أولاً</option>
                            <option value="price_desc"  @selected(request('sort') === 'price_desc')>السعر: الأعلى أولاً</option>
                            <option value="top_rated"   @selected(request('sort') === 'top_rated')>الأعلى تقييماً</option>
                            <option value="bestselling" @selected(request('sort') === 'bestselling')>الأكثر مبيعاً</option>
                        </select>
                    </div>

                    {{-- Actions --}}
                    <div class="flex gap-2 pt-3 border-t border-slate-100">
                        <button type="submit" class="group flex-1 inline-flex items-center justify-center gap-2 min-h-[48px] py-3 bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-indigo-500/25 hover:shadow-xl active:scale-[0.98] transition-all duration-200">
                            <i class="fas fa-check text-xs"></i>
                            <span>تطبيق</span>
                        </button>

                        @if($hasActiveFilters)
                        <a href="{{ route('products.index', $searchQuery ? ['search' => $searchQuery] : []) }}" title="إعادة تعيين الفلاتر"
                           class="group inline-flex items-center justify-center w-12 min-h-[48px] bg-slate-100 hover:bg-rose-50 border border-slate-200 hover:border-rose-200 text-slate-600 hover:text-rose-600 rounded-xl active:scale-95 transition-all duration-200">
                            <i class="fas fa-redo text-sm group-hover:rotate-180 transition-transform duration-300"></i>
                        </a>
                        @endif
                    </div>
                </form>
            </aside>

            {{-- Products Grid --}}
            <div class="lg:col-span-3 space-y-4 sm:space-y-5">

                {{-- Toolbar --}}
                <div class="bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-3.5 sm:p-4 flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-md shadow-indigo-500/30 flex items-center justify-center shrink-0">
                            <i class="fas fa-box text-white text-xs sm:text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] sm:text-[11px] text-slate-500 font-semibold uppercase tracking-wider">النتائج</p>
                            <p class="font-bold text-slate-900 text-xs sm:text-sm md:text-base tabular-nums truncate">
                                {{ number_format($products->total()) }} منتج
                                @if($searchQuery)
                                <span class="text-indigo-600">"{{ Str::limit($searchQuery, 20) }}"</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    @if($products->count() > 0)
                    <div class="shrink-0 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 bg-slate-50 border border-slate-200/70 rounded-lg text-[10px] sm:text-xs text-slate-600">
                        <i class="fas fa-file-alt text-slate-400 text-[10px]"></i>
                        <span>صفحة</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ $products->currentPage() }}</span>
                        <span>من</span>
                        <span class="font-bold text-slate-900 tabular-nums">{{ $products->lastPage() }}</span>
                    </div>
                    @endif
                </div>

                {{-- Products --}}
                @if($products->count() > 0)
                <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-2.5 sm:gap-3 md:gap-4 lg:gap-5">
                    @foreach($products as $product)
                        @include('frontend.partials.product-card', ['product' => $product])
                    @endforeach
                </div>

                @if($products->hasPages())
                <div class="mt-6 sm:mt-8">{{ $products->links() }}</div>
                @endif

                @else
                {{-- Empty State --}}
                <div class="relative overflow-hidden bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-12 md:p-16 text-center">
                    <div class="absolute -top-32 -end-32 w-96 h-96 bg-indigo-100/50 rounded-full blur-3xl"></div>
                    <div class="absolute -bottom-32 -start-32 w-96 h-96 bg-purple-100/50 rounded-full blur-3xl"></div>
                    <div class="relative">
                        <div class="relative inline-block mb-5 sm:mb-6">
                            <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-xl opacity-50"></div>
                            <div class="relative w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 rounded-3xl bg-gradient-to-br from-indigo-500 to-purple-600 shadow-2xl shadow-indigo-500/30 flex items-center justify-center">
                                <i class="fas fa-search text-white text-3xl sm:text-4xl md:text-5xl"></i>
                            </div>
                        </div>
                        <h3 class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900 tracking-tight mb-2">
                            @if($searchQuery) لا توجد نتائج مطابقة @else لا توجد منتجات @endif
                        </h3>
                        @if($searchQuery)
                        <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-2 max-w-md mx-auto leading-relaxed">
                            لم نجد أي منتجات تطابق "<span class="font-bold text-slate-700">{{ $searchQuery }}</span>"
                        </p>
                        <p class="text-[11px] sm:text-xs text-slate-400 mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                            جرّب استخدام كلمات أقل، أو تحقق من الإملاء، أو استخدم الكلمات الأكثر شيوعاً.
                        </p>
                        @else
                        <p class="text-slate-500 text-xs sm:text-sm md:text-base mb-6 sm:mb-8 max-w-md mx-auto leading-relaxed">
                            لا توجد منتجات في هذا القسم حالياً
                        </p>
                        @endif

                        @if($hasActiveFilters)
                        <div class="mb-6">
                            <p class="text-[11px] sm:text-xs text-slate-500 mb-3"><i class="fas fa-info-circle text-indigo-500 text-[10px]"></i> هناك فلاتر مُطبّقة — جرّب إزالتها:</p>
                            <div class="flex flex-wrap gap-2 justify-center">
                                @if($activeCategory)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-full text-[11px] sm:text-xs font-bold"><i class="fas fa-folder text-[10px]"></i> {{ $activeCategory->name }}</span>
                                @endif
                                @if($activeBrand)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-pink-50 border border-pink-100 text-pink-700 rounded-full text-[11px] sm:text-xs font-bold"><i class="fas fa-tag text-[10px]"></i> {{ $activeBrand->name }}</span>
                                @endif
                                @if(request('min_price') || request('max_price'))
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-full text-[11px] sm:text-xs font-bold tabular-nums"><i class="fas fa-money-bill text-[10px]"></i> {{ request('min_price', 0) }} — {{ request('max_price', '∞') }} ر.س</span>
                                @endif
                            </div>
                        </div>
                        @endif

                        <div class="flex flex-wrap gap-2 sm:gap-3 justify-center">
                            @if($hasActiveFilters)
                            <a href="{{ route('products.index', $searchQuery ? ['search' => $searchQuery] : []) }}"
                               class="group inline-flex items-center gap-2 px-5 sm:px-6 py-3 min-h-[48px] bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-indigo-500/25 hover:shadow-xl active:scale-[0.98] transition-all duration-200">
                                <i class="fas fa-redo text-xs group-hover:rotate-180 transition-transform duration-300"></i>
                                <span>إزالة الفلاتر</span>
                            </a>
                            @else
                            <a href="{{ route('products.index') }}"
                               class="group inline-flex items-center gap-2 px-5 sm:px-6 py-3 min-h-[48px] bg-gradient-to-l from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-lg shadow-indigo-500/25 hover:shadow-xl active:scale-[0.98] transition-all duration-200">
                                <i class="fas fa-shopping-bag text-xs"></i>
                                <span>تصفح كل المنتجات</span>
                            </a>
                            @endif
                            <a href="{{ route('home') }}"
                               class="group inline-flex items-center gap-2 px-5 sm:px-6 py-3 min-h-[48px] bg-white border-2 border-slate-200 hover:border-indigo-300 text-slate-700 hover:text-indigo-600 font-bold text-xs sm:text-sm rounded-xl active:scale-[0.98] transition-colors duration-200">
                                <i class="fas fa-home text-xs"></i>
                                <span>الرئيسية</span>
                            </a>
                        </div>

                        @if($popularSearches->count() > 0)
                        <div class="mt-8 sm:mt-10 pt-6 border-t border-slate-100">
                            <p class="text-[11px] sm:text-xs text-slate-500 mb-3 inline-flex items-center gap-1.5"><i class="fas fa-fire text-orange-500"></i> <span>قد تبحث عن:</span></p>
                            <div class="flex flex-wrap gap-2 justify-center">
                                @foreach($popularSearches->take(6) as $item)
                                <a href="{{ route('products.index', ['search' => $item->query]) }}"
                                   class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 min-h-[40px] bg-slate-50 hover:bg-indigo-50 border border-slate-200/70 hover:border-indigo-200 text-slate-700 hover:text-indigo-700 rounded-full text-[11px] sm:text-xs font-bold transition-colors duration-150">
                                    <i class="fas fa-search text-[9px]"></i>
                                    <span class="truncate max-w-[120px]">{{ $item->query }}</span>
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- 5. BACK TO TOP --}}
        @if($products->count() > 0)
        <div class="text-center pt-2 sm:pt-4">
            <button type="button" onclick="window.scrollTo({top: 0, behavior: 'smooth'})"
                    class="group inline-flex items-center gap-2 px-4 sm:px-5 py-2.5 min-h-[44px] bg-white border border-slate-200/70 hover:border-indigo-300 text-slate-700 hover:text-indigo-600 rounded-xl text-[11px] sm:text-xs md:text-sm font-bold hover:shadow-md active:scale-95 transition-all duration-200">
                <i class="fas fa-arrow-up text-indigo-500 text-xs group-hover:-translate-y-0.5 transition-transform duration-200"></i>
                <span>العودة للأعلى</span>
            </button>
        </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
</style>
@endpush