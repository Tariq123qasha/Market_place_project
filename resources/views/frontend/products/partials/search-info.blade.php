{{-- resources/views/frontend/products/partials/search-info.blade.php --}}

@php
    $hasCorrectedQuery = !empty($correctedQuery);
    $hasRecentSearches = isset($recentSearches) && $recentSearches->count() > 0;
    $hasPopularSearches = isset($popularSearches) && $popularSearches->count() > 0;
    $showRecentAndPopular = empty($searchQuery) && ($hasRecentSearches || $hasPopularSearches);
@endphp

{{-- ═══════════════════════════════════════════════════════════════
     Did You Mean (بسيط وخفيف — بدون gradient/glow)
═══════════════════════════════════════════════════════════════ --}}
@if($hasCorrectedQuery)
<div class="rounded-2xl bg-amber-50 border border-amber-200/70 p-3.5 sm:p-4 md:p-5 mb-4 sm:mb-5">
    <div class="flex items-start gap-3 sm:gap-4">

        <div class="shrink-0 w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-amber-500 flex items-center justify-center">
            <i class="fas fa-lightbulb text-white text-sm sm:text-base"></i>
        </div>

        <div class="flex-1 min-w-0">
            <p class="text-xs sm:text-sm font-bold text-amber-900 mb-1 flex items-center gap-1.5">
                <i class="fas fa-sparkles text-[10px]"></i>
                <span>هل تقصد؟</span>
            </p>
            <p class="text-[11px] sm:text-xs md:text-sm text-amber-800 leading-relaxed mb-3">
                لم نجد نتائج لـ
                "<span class="font-bold text-amber-900">{{ $searchQuery }}</span>"
                — ربما كنت تقصد:
            </p>

            <a href="{{ route('products.index', array_merge(request()->except('search'), ['search' => $correctedQuery])) }}"
               class="inline-flex items-center gap-2 min-h-[40px] px-3 sm:px-4 py-2
                      bg-white hover:bg-amber-100 border border-amber-200 hover:border-amber-300
                      text-amber-800 rounded-xl text-[11px] sm:text-xs md:text-sm font-bold
                      transition-colors duration-150">
                <i class="fas fa-search text-xs"></i>
                <span class="truncate max-w-[180px] sm:max-w-[300px]">{{ $correctedQuery }}</span>
                <i class="fas fa-arrow-left text-[10px]"></i>
            </a>
        </div>

        <a href="{{ route('products.index', request()->except(['search'])) }}"
           title="إغلاق"
           aria-label="إغلاق"
           class="shrink-0 w-9 h-9 sm:w-10 sm:h-10 rounded-lg
                  hover:bg-amber-100 text-amber-600 hover:text-amber-800
                  flex items-center justify-center transition-colors duration-150">
            <i class="fas fa-times text-xs"></i>
        </a>
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════════════════════════════
     Recent + Popular — خفيف بدون gradients داخلية
═══════════════════════════════════════════════════════════════ --}}
@if($showRecentAndPopular)
<div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4 md:gap-5 mb-4 sm:mb-5 md:mb-6">

    {{-- ═══ Recent Searches ═══ --}}
    @if($hasRecentSearches)
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">

        <div class="flex items-center justify-between gap-3 mb-3.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-indigo-500 flex items-center justify-center shrink-0">
                    <i class="fas fa-history text-white text-xs"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-slate-900 text-xs sm:text-sm tracking-tight">بحثك الأخير</h3>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">{{ $recentSearches->count() }} عنصر</p>
                </div>
            </div>

            <button type="button"
                    onclick="clearSearchHistory()"
                    title="مسح الكل"
                    aria-label="مسح سجل البحث"
                    class="shrink-0 inline-flex items-center gap-1.5 min-h-[36px] px-2.5
                           bg-slate-50 hover:bg-rose-50
                           border border-slate-200/70 hover:border-rose-200
                           text-slate-600 hover:text-rose-600
                           rounded-lg text-[10px] sm:text-[11px] font-bold
                           transition-colors duration-150">
                <i class="fas fa-trash-alt text-[10px]"></i>
                <span class="hidden sm:inline">مسح الكل</span>
            </button>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach($recentSearches as $item)
            <a href="{{ route('products.index', ['search' => $item->query]) }}"
               class="inline-flex items-center gap-1.5 min-h-[32px] px-3 py-1.5
                      bg-slate-50 hover:bg-indigo-50
                      border border-slate-200/70 hover:border-indigo-200
                      text-slate-700 hover:text-indigo-700
                      rounded-full text-[11px] sm:text-xs font-medium
                      transition-colors duration-150">
                <i class="fas fa-search text-slate-400 text-[9px]"></i>
                <span class="truncate max-w-[140px]">{{ $item->query }}</span>
            </a>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ═══ Popular Searches ═══ --}}
    @if($hasPopularSearches)
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-sm p-4 sm:p-5">

        <div class="flex items-center gap-2.5 mb-3.5">
            <div class="w-9 h-9 rounded-lg bg-amber-500 flex items-center justify-center shrink-0">
                <i class="fas fa-fire text-white text-xs"></i>
            </div>
            <div class="min-w-0">
                <h3 class="font-bold text-slate-900 text-xs sm:text-sm tracking-tight">الأكثر بحثاً</h3>
                <p class="text-[10px] sm:text-[11px] text-slate-500 mt-0.5 tabular-nums">{{ $popularSearches->count() }} كلمة رائجة</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach($popularSearches as $item)
            <a href="{{ route('products.index', ['search' => $item->query]) }}"
               class="inline-flex items-center gap-1.5 min-h-[32px] px-3 py-1.5
                      bg-amber-50 hover:bg-amber-100
                      border border-amber-200/70 hover:border-amber-300
                      text-amber-900
                      rounded-full text-[11px] sm:text-xs font-bold
                      transition-colors duration-150">
                <i class="fas fa-fire text-amber-500 text-[9px]"></i>
                <span class="truncate max-w-[120px]">{{ $item->query }}</span>
                @if(!empty($item->search_count))
                <span class="shrink-0 px-1.5 py-0.5 bg-amber-500 text-white rounded-full text-[9px] font-bold tabular-nums">
                    {{ $item->search_count }}
                </span>
                @endif
            </a>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endif

@push('scripts')
<script>
    async function clearSearchHistory() {
        if (!confirm('هل تريد مسح سجل البحث؟')) return;

        try {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            await fetch('/api/search/history', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfMeta ? csrfMeta.content : '',
                    'Accept': 'application/json',
                },
            });
            window.location.reload();
        } catch (e) {
            alert('فشل مسح السجل');
        }
    }
</script>
@endpush