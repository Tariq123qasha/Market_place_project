@extends('layouts.app')
@section('title', $wishlist->name)
@section('content')

<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 🎨 Hero                                                      --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-rose-950 to-slate-900 shadow-xl shadow-rose-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-rose-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-pink-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4">
                    <div class="flex items-center gap-3 sm:gap-4 min-w-0 flex-1">
                        <div class="relative shrink-0">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-rose-400 to-pink-500 blur-md opacity-60"></div>
                            <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                                <i class="fas fa-heart text-white text-base sm:text-xl"></i>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">{{ $wishlist->name }}</h1>
                            <div class="flex items-center gap-2 mt-1 text-[10px] sm:text-xs text-rose-200 flex-wrap">
                                {{-- ✅ عداد حيّ — يُحدَّث عند الحذف --}}
                                <span class="tabular-nums" data-wishlist-items-total>{{ $items->total() }} منتج</span>
                                @if($wishlist->is_public)
                                <span class="opacity-50">•</span>
                                <span class="inline-flex items-center gap-1">
                                    <i class="fas fa-link text-[9px]"></i>
                                    قائمة عامة — يمكن مشاركتها
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('wishlist.index') }}"
                           class="inline-flex items-center gap-1.5 min-h-[44px] px-4 bg-white/15 hover:bg-white/25 text-white border border-white/20 rounded-xl text-xs font-bold backdrop-blur-md transition-all">
                            <i class="fas fa-arrow-right rtl:rotate-180 text-[10px]"></i>
                            <span>كل القوائم</span>
                        </a>

                        @if(!$wishlist->is_default)
                        {{-- ⚠️ حذف القائمة كاملة — تقليدي (لأنه يوجّه لـ index) --}}
                        <form action="{{ route('wishlist.destroy', $wishlist) }}" method="POST"
                              onsubmit="return confirm('حذف هذه القائمة؟')" class="inline-flex">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 min-h-[44px] px-4 bg-rose-500/20 hover:bg-rose-500/30 text-rose-100 border border-rose-400/30 rounded-xl text-xs font-bold backdrop-blur-md transition-all">
                                <i class="fas fa-trash text-[10px]"></i>
                                <span>حذف</span>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 📦 Items Grid                                                --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div id="wishlistItemsGrid"
             class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4 {{ $items->count() > 0 ? '' : 'hidden' }}">

            @foreach($items as $item)
            {{-- ✅ data-live-remove-row — LiveBadges سيزيل هذا الـ div بعد الحذف --}}
            <div data-live-remove-row
                 class="group bg-white rounded-2xl border border-slate-200/70 shadow-sm hover:shadow-lg hover:border-rose-200 hover:-translate-y-0.5 transition-all duration-300 overflow-hidden">

                <a href="{{ route('products.show', $item->product) }}" class="block">
                    <div class="aspect-square bg-slate-100 overflow-hidden">
                        <img src="{{ $item->product->primary_image_url }}"
                             alt="{{ $item->product->name }}"
                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                    </div>
                </a>

                <div class="p-3 sm:p-4">
                    <a href="{{ route('products.show', $item->product) }}" class="block">
                        <h3 class="font-bold text-slate-900 text-xs sm:text-sm truncate hover:text-rose-600 transition-colors">{{ $item->product->name }}</h3>
                    </a>

                    <div class="flex items-center justify-between gap-2 mt-2">
                        <span class="font-bold text-slate-900 text-xs sm:text-sm tabular-nums">
                            {{ number_format($item->current_price ?? $item->product->price, 2) }}
                            <span class="text-[10px] text-slate-500 font-bold">ر.س</span>
                        </span>

                        {{-- ✅ زر الحذف AJAX — LiveBadges يعالجه تلقائياً --}}
                        <button type="button"
                                data-live-remove="{{ route('wishlist.remove', $item) }}"
                                data-confirm="هل تريد إزالة هذا المنتج من المفضلة؟"
                                aria-label="إزالة من القائمة"
                                class="w-9 h-9 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-100 hover:border-rose-200 flex items-center justify-center active:scale-95 transition-all">
                            <i class="fas fa-trash text-[10px]"></i>
                        </button>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 📄 Pagination                                                --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        @if($items->count() > 0)
        <div id="wishlistPagination" class="mt-6">{{ $items->links() }}</div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 📭 Empty State — يظهر تلقائياً عند حذف آخر منتج              --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div id="wishlistEmptyState"
             class="{{ $items->count() > 0 ? 'hidden' : '' }} bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
            <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-rose-100 to-pink-100 rounded-2xl flex items-center justify-center">
                <i class="fas fa-heart text-rose-400 text-3xl"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800 mb-1">هذه القائمة فارغة</h3>
            <p class="text-slate-500 text-xs sm:text-sm mb-5">ابدأ بإضافة المنتجات المفضلة إليها</p>
            <a href="{{ route('products.index') }}"
               class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all">
                <i class="fas fa-shopping-bag text-xs"></i>
                تصفح المنتجات
            </a>
        </div>

    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- 🔄 JS — مزامنة العداد + Empty State بعد حذف العناصر            --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
(function () {
    'use strict';

    const grid     = document.getElementById('wishlistItemsGrid');
    const empty    = document.getElementById('wishlistEmptyState');
    const paginate = document.getElementById('wishlistPagination');
    const totalEl  = document.querySelector('[data-wishlist-items-total]');

    if (!grid || !empty) return;

    // ═══════════════════════════════════════════════════════════
    // 🔢 استخراج العدد الحقيقي من نص العداد (احتياطاً)
    // ═══════════════════════════════════════════════════════════
    let currentTotal = parseInt(totalEl?.textContent) || 0;

    /**
     * مزامنة حالة الصفحة:
     * - إظهار/إخفاء Grid
     * - إظهار/إخفاء Empty State
     * - إخفاء Pagination عند الحاجة
     * - تحديث عداد Hero
     */
    function syncEmptyState() {
        const remainingInGrid = grid.querySelectorAll('[data-live-remove-row]').length;

        // ═══ إذا كانت الصفحة الحالية فارغة تماماً ═══
        if (remainingInGrid === 0) {
            grid.classList.add('hidden');
            empty.classList.remove('hidden');
            paginate?.classList.add('hidden');

            // ✅ تصفير العداد في Hero
            if (totalEl) {
                currentTotal = 0;
                totalEl.textContent = '0 منتج';
            }
        } else {
            grid.classList.remove('hidden');
            empty.classList.add('hidden');
            paginate?.classList.remove('hidden');

            // ✅ تحديث عداد Hero
            if (totalEl) {
                // نقص العدد الكلي بمقدار ما أُزيل
                const removed = Math.max(0, (parseInt(totalEl.dataset.lastCount) || currentTotal) - remainingInGrid);
                currentTotal = Math.max(0, currentTotal - removed);
                totalEl.dataset.lastCount = remainingInGrid;
                totalEl.textContent = currentTotal + ' منتج';
            }
        }
    }

    // ═══════════════════════════════════════════════════════════
    // 🔍 مراقبة إزالة البطاقات من قِبَل LiveBadges
    // ═══════════════════════════════════════════════════════════
    let lastGridCount = grid.querySelectorAll('[data-live-remove-row]').length;
    if (totalEl) totalEl.dataset.lastCount = lastGridCount;

    new MutationObserver(() => {
        const newCount = grid.querySelectorAll('[data-live-remove-row]').length;

        // ✅ إن أُزيل عنصر → نقص العداد بمقدار 1
        if (newCount < lastGridCount && totalEl) {
            const diff = lastGridCount - newCount;
            currentTotal = Math.max(0, currentTotal - diff);
            totalEl.textContent = currentTotal + ' منتج';
            totalEl.dataset.lastCount = newCount;
        }

        lastGridCount = newCount;
        syncEmptyState();
    }).observe(grid, { childList: true });

    // مزامنة أولية
    syncEmptyState();
})();
</script>
@endpush

@endsection