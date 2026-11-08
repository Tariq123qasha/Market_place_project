{{-- resources/views/wishlist/index.blade.php --}}
@extends('layouts.app')
@section('title', 'قوائم الرغبات')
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

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-rose-400 to-pink-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-heart text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">قوائم الرغبات</h1>
                        <p class="text-[10px] sm:text-xs text-rose-200 mt-0.5" data-wishlists-total>{{ $wishlists->count() }} قوائم</p>
                    </div>
                </div>

                <button onclick="document.getElementById('createWishlistModal').classList.remove('hidden')"
                        class="shrink-0 inline-flex items-center gap-2 min-h-[44px] px-4 sm:px-5 bg-white/15 hover:bg-white/25 text-white border border-white/20 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all">
                    <i class="fas fa-plus text-[10px]"></i>
                    <span>قائمة جديدة</span>
                </button>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 💬 Flash Messages                                            --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        @if (session('success'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-emerald-50 to-teal-50 border border-emerald-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-check text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
        @endif
        @if (session('error'))
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-rose-50 to-red-50 border border-rose-200/60 p-4">
            <div class="relative flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 to-red-600 shadow-md flex items-center justify-center shrink-0">
                    <i class="fas fa-times text-white text-sm"></i>
                </div>
                <p class="flex-1 text-sm font-bold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 🎴 Wishlists Grid                                            --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        @if($wishlists->count() > 0)
        <div id="wishlistGrid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 md:gap-5">
            @foreach($wishlists as $wishlist)
            <div data-wishlist-card data-live-remove-row class="relative group">

                {{-- بطاقة القائمة (رابط للصفحة الداخلية) --}}
                <a href="{{ route('wishlist.show', $wishlist) }}"
                   class="block bg-white rounded-2xl md:rounded-3xl shadow-sm hover:shadow-lg hover:shadow-rose-500/5 hover:border-rose-200 border border-slate-200/70 transition-all duration-300 p-4 sm:p-6 text-center">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-rose-500 to-pink-600 shadow-lg shadow-rose-500/30 flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-heart text-white text-xl sm:text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-xs sm:text-sm mb-1 truncate">{{ $wishlist->name }}</h3>
                    <p class="text-[10px] sm:text-xs text-slate-500 mb-2 tabular-nums"
                       data-wishlist-items-count="{{ $wishlist->id }}">
                        {{ $wishlist->items_count }} منتج
                    </p>
                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                        @if($wishlist->is_default)
                        <span class="px-2 py-0.5 bg-indigo-100 text-indigo-700 rounded-full text-[9px] sm:text-[10px] font-bold">افتراضية</span>
                        @endif
                        @if($wishlist->is_public)
                        <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[9px] sm:text-[10px] font-bold">عامة</span>
                        @endif
                    </div>
                </a>

                {{-- ✅ زر الحذف — فقط للقوائم غير الافتراضية --}}
                @if(!$wishlist->is_default)
                <button type="button"
                        data-live-remove="{{ route('wishlist.destroy', $wishlist) }}"
                        data-confirm="هل تريد حذف القائمة «{{ $wishlist->name }}»؟ لا يمكن التراجع."
                        class="absolute top-2 end-2 z-10 w-8 h-8 rounded-full bg-white/95 backdrop-blur-sm shadow-md border border-slate-200/70 hover:border-red-200 flex items-center justify-center text-slate-400 hover:text-red-600 hover:bg-red-50 hover:scale-110 active:scale-95 transition-all duration-200 opacity-0 group-hover:opacity-100 focus:opacity-100"
                        title="حذف القائمة">
                    <i class="fas fa-trash text-[11px]"></i>
                </button>
                @endif
            </div>
            @endforeach
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 📭 Empty State (يظهر تلقائياً عند حذف كل القوائم)            --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div id="wishlistEmptyState"
             class="{{ $wishlists->count() > 0 ? 'hidden' : '' }} bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
            <div class="w-20 h-20 mx-auto mb-4 bg-gradient-to-br from-rose-100 to-pink-100 rounded-2xl flex items-center justify-center">
                <i class="fas fa-heart text-rose-400 text-3xl"></i>
            </div>
            <h3 class="text-base font-bold text-slate-800 mb-1">لا توجد قوائم رغبات</h3>
            <p class="text-slate-500 text-xs sm:text-sm mb-5">أنشئ قائمتك الأولى لحفظ المنتجات المفضلة</p>
            <button onclick="document.getElementById('createWishlistModal').classList.remove('hidden')"
                    class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-gradient-to-l from-rose-600 to-pink-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-95 transition-all">
                <i class="fas fa-plus text-xs"></i>
                قائمة جديدة
            </button>
        </div>

    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- ➕ Create Wishlist Modal                                        --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
<div id="createWishlistModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl md:rounded-3xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-slate-200/70">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">قائمة جديدة</h3>
            <button onclick="document.getElementById('createWishlistModal').classList.add('hidden')"
                    aria-label="إغلاق"
                    class="w-9 h-9 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-400 hover:text-slate-700 transition-colors">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <form action="{{ route('wishlist.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">اسم القائمة</label>
                <input type="text" name="name" required
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 focus:bg-white outline-none transition-all">
            </div>

            <div>
                <label class="block text-[10px] sm:text-xs font-bold text-slate-700 mb-1.5">الوصف (اختياري)</label>
                <input type="text" name="description"
                       class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-sm text-slate-900 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 focus:bg-white outline-none transition-all">
            </div>

            <label class="flex items-center gap-2 min-h-[44px] cursor-pointer">
                <input type="checkbox" name="is_public" value="1"
                       class="w-4 h-4 rounded accent-rose-600">
                <span class="text-xs sm:text-sm font-bold text-slate-700">قائمة عامة (يمكن مشاركتها)</span>
            </label>

            <button type="submit"
                    class="w-full min-h-[48px] py-3 bg-gradient-to-l from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-rose-500/30 active:scale-[0.98] transition-all">
                إنشاء القائمة
            </button>
        </form>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- 🔄 JS — معالجة الحالة الفارغة عند حذف كل القوائم              --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
(function () {
    'use strict';

    const grid   = document.getElementById('wishlistGrid');
    const empty  = document.getElementById('wishlistEmptyState');
    const totalEl = document.querySelector('[data-wishlists-total]');
    if (!grid || !empty) return;

    /**
     * يُحدّث حالة العرض بناءً على عدد البطاقات المتبقية
     */
    function syncEmptyState() {
        const count = grid.querySelectorAll('[data-wishlist-card]').length;

        grid.classList.toggle('hidden', count === 0);
        empty.classList.toggle('hidden', count > 0);

        if (totalEl) {
            totalEl.textContent = count + ' قوائم';
        }
    }

    // مراقبة إزالة البطاقات من الـ DOM (بواسطة LiveBadges)
    new MutationObserver(syncEmptyState)
        .observe(grid, { childList: true });

    // مزامنة أولية (احتياطاً)
    syncEmptyState();
})();
</script>
@endpush

@endsection