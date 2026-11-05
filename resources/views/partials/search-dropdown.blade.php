
{{--
    ═══════════════════════════════════════════════════════════════
    🔍 Smart Search Dropdown — Shared Partial

    Parameters:
        $variant       : 'navbar' (compact) | 'full' (products page)
        $initialQuery  : string (optional)
        $source        : 'navbar' | 'products_page'
        $placeholder   : string (optional)
    ═══════════════════════════════════════════════════════════════
--}}
@php
    $variant       = $variant       ?? 'navbar';
    $initialQuery  = $initialQuery  ?? '';
    $source        = $source        ?? 'navbar';
    $placeholder   = $placeholder   ?? 'ابحث عن منتج، تصنيف، أو ماركة...';
    $isFull        = $variant === 'full';
@endphp

<div
    x-data="smartSearch({
        initialQuery: @js($initialQuery),
        source: @js($source),
        searchUrl: @js(route('products.index'))
    })"
    class="relative w-full"
    @click.outside="isOpen = false"
>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- INPUT                                                       --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="relative group">
        {{-- Icon right --}}
        <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none z-10">
            <template x-if="isLoading">
                <div class="w-4 h-4 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            </template>
            <template x-if="!isLoading">
                <i class="fas fa-search text-gray-400 group-focus-within:text-indigo-500 transition-colors"
                   :class="{{ $isFull ? "'text-lg'" : "'text-sm'" }}"></i>
            </template>
        </div>

        <input
            type="text"
            x-model="query"
            @focus="onFocus()"
            @blur="onBlur()"
            @keydown="onKeyDown($event)"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            @if($isFull)
                class="w-full pr-12 pl-12 py-4 bg-white border-2 border-gray-200 rounded-2xl text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-50 outline-none transition-all text-base"
            @else
                class="w-full pr-10 pl-10 py-2.5 bg-gray-100 hover:bg-gray-50 border border-transparent focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-50 outline-none rounded-xl text-sm transition-all"
            @endif
            dir="auto"
        >

        {{-- Clear button --}}
        <template x-if="query.length > 0">
            <button
                type="button"
                @click="query = ''; $nextTick(() => $refs.input?.focus())"
                class="absolute left-3 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center text-gray-500 transition z-10"
                aria-label="مسح"
            >
                <i class="fas fa-times text-xs"></i>
            </button>
        </template>
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- DROPDOWN                                                    --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div
        x-show="isOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="absolute top-full right-0 left-0 mt-2 bg-white rounded-2xl shadow-2xl border border-gray-100 overflow-hidden z-50 max-h-[80vh] overflow-y-auto"
    >

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- LOADING                                                     --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <template x-if="isLoading && !hasResults()">
            <div class="p-6 text-center">
                <div class="w-8 h-8 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
                <p class="text-sm text-gray-500">جارٍ البحث...</p>
            </div>
        </template>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- DID YOU MEAN                                                --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <template x-if="results.did_you_mean && hasResults()">
            <div class="px-4 py-3 bg-amber-50 border-b border-amber-100 flex items-center gap-2">
                <i class="fas fa-lightbulb text-amber-500"></i>
                <span class="text-sm text-amber-800">
                    هل تقصد:
                    <button
                        type="button"
                        @click="searchFor(results.did_you_mean)"
                        class="font-bold text-amber-900 underline hover:no-underline"
                        x-text="results.did_you_mean"
                    ></button>
                </span>
            </div>
        </template>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- NO RESULTS + HISTORY                                        --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <template x-if="showEmpty()">
            <div class="p-8 text-center">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-search text-gray-300 text-2xl"></i>
                </div>
                <p class="font-medium text-gray-700 mb-1">لا توجد نتائج</p>
                <p class="text-xs text-gray-500">جرّب كلمات أخرى أو تحقق من الإملاء</p>
            </div>
        </template>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- RECENT + POPULAR (فقط عند عدم الكتابة)                      --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <template x-if="showHistory()">
            <div>
                {{-- Recent Searches --}}
                <template x-if="recentSearches.length > 0">
                    <div class="p-3 border-b border-gray-100">
                        <div class="flex items-center justify-between px-2 mb-2">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">
                                <i class="fas fa-history ml-1"></i>
                                بحثك الأخير
                            </p>
                            <button
                                type="button"
                                @click="clearHistory()"
                                class="text-xs text-red-500 hover:text-red-700 font-medium"
                            >
                                مسح الكل
                            </button>
                        </div>
                        <div class="space-y-0.5">
                            <template x-for="item in recentSearches" :key="item.query">
                                <button
                                    type="button"
                                    @click="searchFor(item.query)"
                                    class="w-full text-right px-3 py-2 rounded-lg hover:bg-gray-50 flex items-center gap-3 transition group"
                                >
                                    <i class="fas fa-clock-rotate-left text-gray-300 text-xs group-hover:text-indigo-500"></i>
                                    <span class="flex-1 text-sm text-gray-700 truncate" x-text="item.query"></span>
                                    <i class="fas fa-arrow-left text-gray-300 text-xs group-hover:text-indigo-500 group-hover:-translate-x-1 transition"></i>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Popular Searches --}}
                <template x-if="popularSearches.length > 0">
                    <div class="p-3">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider px-2 mb-2">
                            <i class="fas fa-fire text-orange-500 ml-1"></i>
                            الأكثر بحثاً
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="item in popularSearches" :key="item.query">
                                <button
                                    type="button"
                                    @click="searchFor(item.query)"
                                    class="px-3 py-1.5 bg-gray-100 hover:bg-indigo-100 hover:text-indigo-700 text-gray-700 rounded-full text-xs font-medium transition"
                                >
                                    <span x-text="item.query"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Empty state --}}
                <template x-if="recentSearches.length === 0 && popularSearches.length === 0">
                    <div class="p-6 text-center">
                        <i class="fas fa-search text-gray-200 text-3xl mb-2"></i>
                        <p class="text-xs text-gray-400">ابدأ بكتابة اسم منتج، تصنيف، أو ماركة</p>
                    </div>
                </template>
            </div>
        </template>

        {{-- ═══════════════════════════════════════════════════════ --}}
        {{-- RESULTS                                                     --}}
        {{-- ═══════════════════════════════════════════════════════ --}}
        <template x-if="hasResults() && !isLoading">
            <div>

                {{-- ─── Categories ─── --}}
                <template x-if="results.categories.length > 0">
                    <div class="p-2 border-b border-gray-100">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider px-3 py-2">
                            <i class="fas fa-folder text-indigo-500 ml-1"></i>
                            التصنيفات
                        </p>
                        <template x-for="(item, idx) in results.categories" :key="'cat-' + item.id">
                            <a
                                :href="item.url"
                                data-search-item
                                @mouseenter="highlightedIndex = idx"
                                :class="isHighlighted(idx) ? 'bg-indigo-50' : ''"
                                class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-indigo-50 transition cursor-pointer"
                            >
                                <div class="w-9 h-9 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0 flex items-center justify-center">
                                    <template x-if="item.image">
                                        <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!item.image">
                                        <i class="fas fa-folder text-gray-400 text-sm"></i>
                                    </template>
                                </div>
                                <span class="flex-1 text-sm font-medium text-gray-800 truncate" x-text="item.name"></span>
                                <i class="fas fa-arrow-left text-gray-300 text-xs"></i>
                            </a>
                        </template>
                    </div>
                </template>

                {{-- ─── Brands ─── --}}
                <template x-if="results.brands.length > 0">
                    <div class="p-2 border-b border-gray-100">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider px-3 py-2">
                            <i class="fas fa-tag text-pink-500 ml-1"></i>
                            الماركات
                        </p>
                        <template x-for="item in results.brands" :key="'brand-' + item.id">
                            <a
                                :href="item.url"
                                data-search-item
                                class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-pink-50 transition cursor-pointer"
                            >
                                <div class="w-9 h-9 rounded-lg bg-white border border-gray-100 overflow-hidden flex-shrink-0 flex items-center justify-center p-1">
                                    <template x-if="item.image">
                                        <img :src="item.image" :alt="item.name" class="w-full h-full object-contain">
                                    </template>
                                    <template x-if="!item.image">
                                        <i class="fas fa-tag text-gray-400 text-sm"></i>
                                    </template>
                                </div>
                                <span class="flex-1 text-sm font-medium text-gray-800 truncate" x-text="item.name"></span>
                                <i class="fas fa-arrow-left text-gray-300 text-xs"></i>
                            </a>
                        </template>
                    </div>
                </template>

                {{-- ─── Products ─── --}}
                <template x-if="results.products.length > 0">
                    <div class="p-2">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider px-3 py-2">
                            <i class="fas fa-box text-emerald-500 ml-1"></i>
                            المنتجات
                        </p>
                        <template x-for="item in results.products" :key="'prod-' + item.id">
                            <a
                                :href="item.url"
                                data-search-item
                                class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-emerald-50 transition cursor-pointer"
                            >
                                <div class="w-12 h-12 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0">
                                    <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-800 truncate" x-text="item.name"></p>
                                    <p class="text-xs font-bold text-indigo-600 mt-0.5">
                                        <span x-text="item.price"></span> ر.س
                                    </p>
                                </div>
                                <i class="fas fa-arrow-left text-gray-300 text-xs"></i>
                            </a>
                        </template>
                    </div>
                </template>

                {{-- ─── Footer: Search all ─── --}}
                <div class="p-3 bg-gray-50 border-t border-gray-100">
                    <button
                        type="button"
                        @click="submit()"
                        class="w-full text-center py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-medium transition flex items-center justify-center gap-2"
                    >
                        <i class="fas fa-search"></i>
                        عرض كل النتائج عن "<span x-text="query"></span>"
                        <i class="fas fa-arrow-left text-xs"></i>
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>