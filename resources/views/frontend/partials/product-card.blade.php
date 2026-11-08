{{-- ═══════════════════════════════════════════════════════════════════
    🎴 Product Card Partial — أزرار المفضلة والمقارنة ظاهرة دائماً
    ✅ محدّث: أزرار Wishlist/Compare/Cart تعمل مع LiveBadges + CartAjax
    ═══════════════════════════════════════════════════════════════════ --}}

@php
    // ═══════════════════════════════════════════════════════════
    // 📊 القيم الأساسية
    // ═══════════════════════════════════════════════════════════
    $productId  = $product->id;
    $productUrl = route('products.show', $product->slug ?? $product->id);

    // المخزون — سيُحسب لاحقاً بعد معرفة المتغيرات
    $totalStock   = (int) ($product->current_stock ?? ($product->variants->sum('quantity') ?? 0));
    $isOutOfStock = $totalStock <= 0;
    $isLowStock   = !$isOutOfStock && $totalStock <= 5;

    // المبيعات
    $soldCount     = (int) ($product->total_sold ?? 0);
    $totalIncoming = (int) ($product->total_incoming ?? ($soldCount + $totalStock));
    $soldPercent   = (int) ($product->sold_percentage ?? ($totalIncoming > 0 ? round(($soldCount / $totalIncoming) * 100) : 0));
    $soldPercent   = max(0, min(100, $soldPercent));

    // الخصم
    $discount    = (int) ($product->discount_percentage ?? 0);
    $hasDiscount = $discount > 0;

    // ═══════════════════════════════════════════════════════════
    // 🖼️ رابط الصورة
    // ═══════════════════════════════════════════════════════════
    $placeholder  = asset('images/placeholder-product.png');
    $primaryImage = $placeholder;

    if ($product->relationLoaded('images') && $product->images->count() > 0) {
        $primary = $product->images->firstWhere('is_primary', true)
            ?? $product->images->first();

        if ($primary) {
            $raw = $primary->medium_url
                ?: $primary->original_url
                ?: $primary->thumbnail_url
                ?: $primary->large_url
                ?: '';

            $raw = trim((string) $raw);

            if ($raw !== '') {
                if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                    $primaryImage = $raw;
                } elseif (str_starts_with($raw, 'storage/') || str_starts_with($raw, '/storage/')) {
                    $primaryImage = asset(ltrim($raw, '/'));
                } elseif (str_starts_with($raw, 'products_images/') || str_starts_with($raw, '/products_images/')) {
                    $primaryImage = asset(ltrim($raw, '/'));
                } else {
                    $primaryImage = asset('products_images/' . basename($raw));
                }
            }
        }
    }

    // ═══════════════════════════════════════════════════════════
    // ✅ اختيار أول متغير صالح (نشط + كمية > 0)
    // ═══════════════════════════════════════════════════════════
    $firstVariant = null;

    // الحالة 1: المنتج بدون متغيرات (منتج بسيط)
    if (!$product->has_variants) {
        $firstVariant = null;
    }
    // الحالة 2: المتغيرات محمّلة مسبقاً (eager loaded)
    elseif ($product->relationLoaded('variants') && $product->variants) {
        $firstVariant = $product->variants->first(function ($v) {
            return (bool) $v->is_active
                && (int) $v->quantity > 0;
        });
    }
    // الحالة 3: المتغيرات غير محمّلة → استعلام مباشر من DB
    else {
        $firstVariant = $product->variants()
            ->where('is_active', true)
            ->where('quantity', '>', 0)
            ->first();
    }

    // ═══════════════════════════════════════════════════════════
    // 📊 حساب المخزون الكلي (من المتغيرات النشطة فقط)
    // ═══════════════════════════════════════════════════════════
    if ($product->has_variants) {
        $activeVariants = $product->relationLoaded('variants')
            ? $product->variants->filter(fn($v) => (bool) $v->is_active)
            : $product->variants()->where('is_active', true)->get();

        $totalStock = (int) $activeVariants->sum(fn($v) => (int) $v->quantity);
    } else {
        $totalStock = (int) ($product->current_stock ?? $product->quantity ?? 0);
    }

    $isOutOfStock = $totalStock <= 0;
    $isLowStock   = !$isOutOfStock && $totalStock <= 5;

    // المتجر
    $storeName = $product->branch->store->name ?? ($product->branch->name ?? 'متجر');

    // التقييمات
    $rating       = (float) ($product->average_rating ?? 0);
    $reviewsCount = (int) ($product->total_reviews ?? 0);

    // السعر
    $price        = (float) $product->price;
    $comparePrice = (float) ($product->compare_at_price ?? 0);
    $showCompare  = $comparePrice > $price;
@endphp

<div class="group relative bg-white rounded-lg sm:rounded-xl lg:rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:border-transparent sm:hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col">

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 🖼️ IMAGE BLOCK                                              --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden bg-gray-100 h-[140px] sm:h-[200px] lg:h-[260px] w-full">

        <a href="{{ $productUrl }}" class="block w-full h-full">
            <img src="{{ $primaryImage }}"
                 alt="{{ $product->name }}"
                 width="400"
                 height="400"
                 style="display: block; width: 100%; height: 100%; object-fit: cover;"
                 loading="eager"
                 decoding="sync"
                 fetchpriority="high"
                 onerror="this.onerror=null; this.src='{{ $placeholder }}';">
        </a>

        {{-- ═══ Badges (top-right) ═══ --}}
        <div class="absolute top-1.5 right-1.5 sm:top-2.5 sm:right-2.5 lg:top-3 lg:right-3 z-10 flex flex-col gap-1 sm:gap-1.5 pointer-events-none">

            @if($hasDiscount)
                <span class="px-1.5 py-0.5 sm:px-2 sm:py-1 bg-red-500 text-white text-[8px] sm:text-[10px] lg:text-xs font-bold rounded sm:rounded-md lg:rounded-lg shadow">
                    -{{ $discount }}%
                </span>
            @endif

            @if($product->is_featured ?? false)
                <span class="px-1.5 py-0.5 sm:px-2 sm:py-1 bg-gradient-to-l from-amber-400 to-amber-500 text-white text-[8px] sm:text-[10px] lg:text-[11px] font-bold rounded sm:rounded-md lg:rounded-lg shadow flex items-center gap-0.5">
                    <i class="fas fa-crown text-[7px] sm:text-[9px] lg:text-[10px]"></i>
                    <span class="hidden sm:inline">مميز</span>
                </span>
            @endif

            @if($isOutOfStock)
                <span class="px-1.5 py-0.5 sm:px-2 sm:py-1 bg-gray-800 text-white text-[8px] sm:text-[10px] lg:text-[11px] font-bold rounded sm:rounded-md lg:rounded-lg shadow">
                    نفد
                </span>
            @endif
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- ⭐ Action Buttons — ظاهرة دائماً على كل الأجهزة            --}}
        {{-- ✅ محدّث: type="submit" + form="..." ليعمل مع LiveBadges   --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="absolute top-1.5 left-1.5 sm:top-2.5 sm:left-2.5 lg:top-3 lg:left-3 z-20 flex flex-col gap-1 sm:gap-1.5 lg:gap-2">

            {{-- ❤️ زر المفضلة --}}
            <button type="submit"
                    form="wishlist-form-{{ $productId }}"
                    class="w-7 h-7 sm:w-8 sm:h-8 lg:w-9 lg:h-9 rounded-full bg-white/95 backdrop-blur-sm shadow-md border border-gray-100 flex items-center justify-center text-gray-600 hover:text-red-500 hover:bg-red-50 hover:scale-110 active:scale-95 transition"
                    title="إضافة للمفضلة">
                <i class="far fa-heart text-[11px] sm:text-xs lg:text-sm"></i>
            </button>
            <form id="wishlist-form-{{ $productId }}"
                  action="{{ route('wishlist.toggle', $product) }}"
                  method="POST"
                  class="hidden">
                @csrf
                @if($firstVariant)
                    <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                @endif
            </form>

            {{-- 🔄 زر المقارنة --}}
            <button type="submit"
                    form="compare-form-{{ $productId }}"
                    class="w-7 h-7 sm:w-8 sm:h-8 lg:w-9 lg:h-9 rounded-full bg-white/95 backdrop-blur-sm shadow-md border border-gray-100 flex items-center justify-center text-gray-600 hover:text-indigo-600 hover:bg-indigo-50 hover:scale-110 active:scale-95 transition"
                    title="إضافة للمقارنة">
                <i class="fas fa-exchange-alt text-[10px] sm:text-xs lg:text-sm"></i>
            </button>
            <form id="compare-form-{{ $productId }}"
                  action="{{ route('compare.toggle', $product) }}"
                  method="POST"
                  class="hidden">
                @csrf
            </form>

            {{-- 🛒 زر السلة السريع — على الجوال فقط --}}
            @if(!$isOutOfStock)
                <button type="submit"
                        form="cart-quick-form-{{ $productId }}"
                        class="w-7 h-7 sm:w-8 sm:h-8 lg:hidden rounded-full bg-indigo-600 text-white shadow-md flex items-center justify-center hover:bg-indigo-700 hover:scale-110 active:scale-95 transition"
                        title="أضف للسلة">
                    <i class="fas fa-cart-plus text-[11px] sm:text-xs"></i>
                </button>
                <form id="cart-quick-form-{{ $productId }}"
                      action="{{ route('cart.add', $product) }}"
                      method="POST"
                      class="hidden">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    @if($firstVariant)
                        <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                    @endif
                </form>
            @endif
        </div>

        {{-- ═══ Out of stock overlay ═══ --}}
        @if($isOutOfStock)
            <div class="absolute inset-0 bg-white/70 z-10 flex items-center justify-center p-2 pointer-events-none">
                <div class="px-2 py-1 sm:px-3 sm:py-1.5 lg:px-4 lg:py-2 bg-red-500 text-white text-[9px] sm:text-xs lg:text-sm font-bold rounded-md sm:rounded-lg lg:rounded-xl shadow-lg flex items-center gap-1 lg:gap-2">
                    <i class="fas fa-times-circle text-[8px] sm:text-xs"></i>
                    نفد المخزون
                </div>
            </div>
        @endif

        {{-- ═══ Quick Add — Desktop فقط ═══ --}}
        @if(!$isOutOfStock)
            <div class="hidden lg:block absolute bottom-0 left-0 right-0 p-3 opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 z-20">
                <form action="{{ route('cart.add', $product) }}" method="POST">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    @if($firstVariant)
                        <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                    @endif
                    <button type="submit"
                            class="w-full py-2.5 bg-gradient-to-l from-indigo-600 to-purple-600 text-white text-sm font-bold rounded-xl shadow-lg flex items-center justify-center gap-2 transition">
                        <i class="fas fa-cart-plus"></i>
                        <span>أضف للسلة</span>
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{-- 📝 CONTENT BLOCK                                              --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div class="p-2 sm:p-3 lg:p-4 flex flex-col flex-1">

        {{-- Store name --}}
        <div class="flex items-center gap-1 mb-1 sm:mb-1.5">
            <i class="fas fa-store text-[8px] sm:text-[9px] lg:text-[10px] text-gray-400"></i>
            <p class="text-[9px] sm:text-[10px] lg:text-xs text-gray-400 truncate">{{ $storeName }}</p>
        </div>

        {{-- Product name --}}
        <a href="{{ $productUrl }}" class="block mb-1.5 sm:mb-2">
            <h3 class="font-medium text-gray-800 text-[11px] sm:text-xs lg:text-sm leading-snug line-clamp-2 min-h-[1.8rem] sm:min-h-[2rem] lg:min-h-[2.5rem] group-hover:text-indigo-600 transition">
                {{ $product->name }}
            </h3>
        </a>

        {{-- ═══ Rating ═══ --}}
        <div class="flex items-center gap-1 sm:gap-1.5 mb-1.5 sm:mb-2.5">
            <div class="flex items-center gap-0.5">
                @for($i = 1; $i <= 5; $i++)
                    <i class="fas fa-star text-[7px] sm:text-[9px] lg:text-[10px] {{ $i <= round($rating) ? 'text-yellow-400' : 'text-gray-200' }}"></i>
                @endfor
            </div>
            <span class="text-[9px] sm:text-[10px] lg:text-[11px] text-gray-500">
                {{ number_format($rating, 1) }}
                @if($reviewsCount > 0)
                    <span class="text-gray-300">•</span>
                    ({{ $reviewsCount }})
                @endif
            </span>
        </div>

        {{-- ═══ Sold Progress ═══ --}}
        @if($totalIncoming > 0 && ($soldCount > 0 || $isLowStock))
            <div class="mb-2 sm:mb-3">
                <div class="flex items-center justify-between text-[8px] sm:text-[9px] lg:text-[10px] mb-1 sm:mb-1.5">
                    <span class="font-medium {{ $soldPercent >= 80 ? 'text-red-600' : 'text-gray-600' }}">
                        <i class="fas fa-fire text-[7px] sm:text-[8px] lg:text-[10px] {{ $soldPercent >= 80 ? 'text-red-500' : 'text-orange-400' }}"></i>
                        مباع <strong>{{ number_format($soldCount) }}</strong>
                    </span>

                    <span class="font-medium {{ $isLowStock ? 'text-red-600' : 'text-gray-500' }}">
                        @if($isLowStock)
                            <i class="fas fa-exclamation-triangle text-[7px] sm:text-[8px]"></i>
                        @endif
                        @if($isOutOfStock)
                            نفد
                        @else
                            متبقي {{ $totalStock }}
                        @endif
                    </span>
                </div>

                <div class="h-0.5 sm:h-1 lg:h-1.5 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-500
                        {{ $isOutOfStock
                            ? 'bg-gray-300'
                            : ($soldPercent >= 80
                                ? 'bg-gradient-to-l from-red-500 to-rose-600'
                                : ($soldPercent >= 50
                                    ? 'bg-gradient-to-l from-amber-400 to-orange-500'
                                    : 'bg-gradient-to-l from-indigo-400 to-purple-500')) }}"
                         style="width: {{ max(3, $soldPercent) }}%"></div>
                </div>

                @if($soldPercent >= 80 && !$isOutOfStock)
                    <p class="hidden sm:block text-[9px] text-red-600 mt-1 font-semibold">
                        <i class="fas fa-bolt"></i> الكمية تنفد بسرعة!
                    </p>
                @endif
            </div>
        @endif

        {{-- ═══ Price + Cart (bottom) ═══ --}}
        <div class="mt-auto flex items-end justify-between gap-1 sm:gap-2 pt-2 sm:pt-3 border-t border-gray-50">

            <div class="flex flex-col min-w-0">
                <span class="text-xs sm:text-base lg:text-lg font-black text-gray-900 leading-none">
                    {{ number_format($price, $price == floor($price) ? 0 : 2) }}
                    <span class="text-[9px] sm:text-[11px] lg:text-xs font-medium text-gray-500">ر.س</span>
                </span>
                @if($showCompare)
                    <span class="text-[9px] sm:text-[10px] lg:text-xs text-gray-400 line-through mt-0.5">
                        {{ number_format($comparePrice, $comparePrice == floor($comparePrice) ? 0 : 2) }}
                    </span>
                @endif
            </div>

            @if(!$isOutOfStock)
                <form action="{{ route('cart.add', $product) }}" method="POST">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    @if($firstVariant)
                        <input type="hidden" name="variant_id" value="{{ $firstVariant->id }}">
                    @endif
                    <button type="submit"
                            class="w-7 h-7 sm:w-8 sm:h-8 lg:w-9 lg:h-9 rounded-md sm:rounded-lg lg:rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white shadow-md flex items-center justify-center transition active:scale-95">
                        <i class="fas fa-cart-plus text-[9px] sm:text-[10px] lg:text-xs"></i>
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     🛒 AJAX Add-to-Cart — يُحمَّل مرة واحدة فقط لكل صفحة
     ✅ محدّث: يُطلق LiveBadges.refresh() بعد كل إضافة ناجحة
     ═══════════════════════════════════════════════════════════════ --}}
@once
@push('scripts')
<script>
(function () {
    'use strict';

    // حماية مزدوجة: لا تُعيد التهيئة إن كانت محمّلة مسبقاً
    if (window.CartAjaxLoaded) return;
    window.CartAjaxLoaded = true;

    /* ─────────────────────────────────────────────────────
       🔔 Toast — رسالة عائمة بدون reload
       ───────────────────────────────────────────────────── */
    function showToast(message, type = 'success') {
        const existing = document.getElementById('global-toast');
        if (existing) existing.remove();

        const colors = { success: 'bg-emerald-500', error: 'bg-red-500', info: 'bg-blue-500' };
        const icons  = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };

        const toast = document.createElement('div');
        toast.id = 'global-toast';
        toast.className = `fixed top-5 left-1/2 -translate-x-1/2 z-[99999] ${colors[type]} text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-3 text-sm font-semibold`;
        toast.style.cssText += 'transition: opacity .3s, transform .3s; opacity: 1;';
        toast.innerHTML = `<i class="fas ${icons[type]} text-lg"></i><span>${message}</span>`;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translate(-50%, -20px)';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }

    /* ─────────────────────────────────────────────────────
       🧮 تحديث عداد السلة في الهيدر
       ───────────────────────────────────────────────────── */
    function updateCartCounter(cart) {
        if (!cart) return;
        document.querySelectorAll('[data-cart-count]').forEach(el => {
            const count = cart.items_count ?? 0;
            el.textContent = count > 99 ? '99+' : count;
            el.classList.toggle('hidden', count <= 0);
            el.classList.add('animate-bounce');
            setTimeout(() => el.classList.remove('animate-bounce'), 600);
        });
    }

    /* ─────────────────────────────────────────────────────
       📦 معالج نموذج الإضافة
       ───────────────────────────────────────────────────── */
    async function handleCartSubmit(form) {
        const btn = form.querySelector('button[type="submit"]')
                 || document.querySelector(`button[form="${form.id}"]`);
        const original    = btn ? btn.innerHTML : '';
        const originalCls = btn ? btn.className : '';

        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body:   new FormData(form),
                headers: {
                    'Accept':           'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN':     document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });

            const data = await res.json();

  if (res.ok && data.success) {
    showToast(data.message || 'تمت الإضافة بنجاح', 'success');

    // ✅ Hook مركزي — كل شيء يستمع
    if (window.BadgeBus) {
        if (data.counts) window.BadgeBus.emit(data.counts);
        else window.BadgeBus.invalidate();
    } else if (window.LiveBadges?.refresh) {
        window.LiveBadges.refresh();
    }
}
        } catch (err) {
            console.error('Cart AJAX error:', err);
            showToast('تعذّر الاتصال بالخادم', 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('opacity-70', 'cursor-not-allowed');
                btn.className = originalCls;
                btn.innerHTML = original;
            }
        }
    }

    /* ─────────────────────────────────────────────────────
       🔗 ربط النماذج (مرة واحدة لكل نموذج)
       ───────────────────────────────────────────────────── */
    function bindCartForms() {
        document.querySelectorAll('form[action*="/cart/add"]').forEach(form => {
            if (form.dataset.cartBound === '1') return;
            form.dataset.cartBound = '1';

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                e.stopPropagation();
                handleCartSubmit(form);
            });
        });
    }

    // التشغيل الأولي
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindCartForms);
    } else {
        bindCartForms();
    }

    // إعادة الربط للمنتجات المحمّلة ديناميكياً (filters / infinite scroll)
    new MutationObserver(() => bindCartForms())
        .observe(document.body, { childList: true, subtree: true });

    // إتاحة خارجية
    window.CartAjax = { showToast, updateCartCounter, bindCartForms };
})();
</script>
@endpush
@endonce