@extends('layouts.app')

@section('title', 'مقارنة المنتجات')

@section('content')
<div class="bg-slate-50/70 min-h-screen">
    <div class="max-w-[90rem] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 lg:py-10 space-y-4 sm:space-y-6">

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 🎨 Hero                                                      --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden rounded-2xl md:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 shadow-xl shadow-indigo-950/10 p-5 sm:p-6">
            <div class="absolute -top-24 -end-24 w-72 h-72 bg-indigo-500/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -start-24 w-72 h-72 bg-purple-500/15 rounded-full blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>

            <div class="relative flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-400 to-purple-500 blur-md opacity-60"></div>
                        <div class="relative w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/15 backdrop-blur-sm ring-1 ring-white/20 flex items-center justify-center">
                            <i class="fas fa-exchange-alt text-white text-base sm:text-xl"></i>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-bold text-white tracking-tight truncate">مقارنة المنتجات</h1>
                        <p class="text-[10px] sm:text-xs text-indigo-200 mt-0.5 flex items-center gap-2">
                            <i class="fas fa-info-circle text-[9px]"></i>
                            <span data-compare-total>{{ $products->count() }} منتجات للمقارنة</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    @if($products->count() > 0)
                    {{-- ✅ مسح المقارنة — AJAX --}}
                    <form action="{{ route('compare.clear') }}" method="POST"
                          data-compare-clear-form
                          data-confirm="هل تريد مسح المقارنة بالكامل؟"
                          class="inline-flex">
                        @csrf
                        <button type="submit"
                                class="min-h-[44px] inline-flex items-center gap-2 px-4 bg-rose-500/20 hover:bg-rose-500/30 text-rose-100 border border-rose-400/30 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all active:scale-95 disabled:opacity-60 disabled:cursor-wait">
                            <i class="fas fa-trash text-[10px]"></i>
                            <span>مسح المقارنة</span>
                        </button>
                    </form>
                    @endif
                    <a href="{{ route('products.index') }}" class="min-h-[44px] inline-flex items-center gap-2 px-4 bg-white/10 hover:bg-white/20 text-white border border-white/20 rounded-xl text-xs sm:text-sm font-bold backdrop-blur-md transition-all">
                        <i class="fas fa-arrow-right rtl:rotate-180 text-[10px]"></i>
                        <span>متابعة التسوق</span>
                    </a>
                </div>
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
        {{-- 📊 Comparison Table                                          --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div id="compareContainer"
             class="{{ $products->count() > 0 ? '' : 'hidden' }} bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-100 bg-gradient-to-l from-slate-50 via-white to-slate-50">
                            <th class="p-3 sm:p-4 text-start text-xs sm:text-sm font-bold text-slate-600 min-w-[100px] sm:min-w-[120px]">المنتج</th>
                            @foreach($products as $product)
                            {{-- ✅ data-compare-column — للتحكم في الحذف --}}
                            <th data-compare-column="{{ $product->id }}"
                                class="p-3 sm:p-4 text-center min-w-[160px] sm:min-w-[200px]">
                                <div class="flex flex-col items-center gap-2">
                                    <img src="{{ $product->primary_image_url }}"
                                         alt="{{ $product->name }}"
                                         class="w-16 h-16 sm:w-20 sm:h-20 object-cover rounded-xl bg-slate-100 ring-1 ring-slate-200">
                                    <a href="{{ route('products.show', $product) }}"
                                       class="text-xs sm:text-sm font-bold text-slate-800 hover:text-indigo-600 transition-colors line-clamp-2">
                                        {{ $product->name }}
                                    </a>
                                    <span class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums">
                                        {{ number_format($product->price, 2) }} ر.س
                                    </span>

                                    {{-- ✅ زر الإزالة — AJAX عبر data-live-remove --}}
                                    {{-- ✅ زر الإزالة — AJAX مخصص (بدون LiveBadges) --}}
<button type="button"
        data-compare-remove="{{ route('compare.remove', $product) }}"
        data-product-id="{{ $product->id }}"
        data-product-name="{{ $product->name }}"
        aria-label="إزالة"
        class="inline-flex items-center gap-1 text-[10px] sm:text-xs text-rose-500 hover:text-rose-700 hover:bg-rose-50 font-bold transition-colors min-h-[32px] px-2 py-1 rounded-lg active:scale-95 disabled:opacity-60 disabled:cursor-wait">
    <i class="fas fa-times"></i> إزالة
</button>
                                </div>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        {{-- 💰 السعر --}}
                        <tr class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors">
                            <td class="p-3 sm:p-4 font-bold text-slate-700 text-xs sm:text-sm">
                                <i class="fas fa-tag text-slate-400 me-1.5 text-[10px]"></i> السعر
                            </td>
                            @foreach($products as $product)
                            <td data-compare-column="{{ $product->id }}"
                                class="p-3 sm:p-4 text-center text-xs sm:text-sm font-bold text-slate-900 tabular-nums">
                                {{ number_format($product->price, 2) }} ر.س
                            </td>
                            @endforeach
                        </tr>

                        {{-- ⭐ التقييم --}}
                        <tr class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors">
                            <td class="p-3 sm:p-4 font-bold text-slate-700 text-xs sm:text-sm">
                                <i class="fas fa-star text-slate-400 me-1.5 text-[10px]"></i> التقييم
                            </td>
                            @foreach($products as $product)
                            <td data-compare-column="{{ $product->id }}"
                                class="p-3 sm:p-4 text-center text-xs sm:text-sm font-bold text-slate-900 tabular-nums">
                                <span class="text-amber-500">⭐</span> {{ number_format($product->average_rating, 1) }}
                            </td>
                            @endforeach
                        </tr>

                        {{-- 🏷️ الخصائص --}}
                        @foreach($attributes as $attributeName)
                        <tr class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors">
                            <td class="p-3 sm:p-4 font-bold text-slate-700 text-xs sm:text-sm">{{ $attributeName }}</td>
                            @foreach($products as $product)
                            <td data-compare-column="{{ $product->id }}"
                                class="p-3 sm:p-4 text-center text-xs sm:text-sm text-slate-700">
                                @php
                                    $pav = $product->attributeValues->where('attribute.name', $attributeName)->first();
                                @endphp
                                @if($pav)
                                    @if($pav->attributeValue)
                                        {{ $pav->attributeValue->value }}
                                    @else
                                        {{ $pav->custom_value }}
                                    @endif
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                        @endforeach

                        {{-- 🛒 إضافة للسلة --}}
                        <tr>
                            <td class="p-3 sm:p-4"></td>
                            @foreach($products as $product)
                            <td data-compare-column="{{ $product->id }}" class="p-3 sm:p-4 text-center">
                                @if(!$product->has_variants)
                                <form action="{{ route('cart.add', $product) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="variant_id" value="{{ $product->variants->first()?->id }}">
                                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 py-2 bg-gradient-to-br from-indigo-600 to-purple-600 text-white rounded-xl text-xs sm:text-sm font-bold hover:shadow-lg hover:shadow-indigo-500/30 active:scale-95 transition-all">
                                        <i class="fas fa-cart-plus text-[10px]"></i> للسلة
                                    </button>
                                </form>
                                @else
                                <a href="{{ route('products.show', $product) }}" class="inline-flex items-center gap-1 text-xs sm:text-sm text-indigo-600 hover:text-indigo-700 font-bold hover:underline">
                                    اختر متغير
                                    <i class="fas fa-arrow-left rtl:rotate-180 text-[10px]"></i>
                                </a>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════ --}}
        {{-- 📭 Empty State                                               --}}
        {{-- ═══════════════════════════════════════════════════════════ --}}
        <div id="compareEmptyState"
             class="{{ $products->count() > 0 ? 'hidden' : '' }} bg-white rounded-2xl md:rounded-3xl border border-slate-200/70 shadow-sm p-8 sm:p-16 text-center">
            <div class="w-20 h-20 sm:w-24 sm:h-24 mx-auto mb-4 sm:mb-6 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-2xl md:rounded-3xl flex items-center justify-center">
                <i class="fas fa-exchange-alt text-indigo-400 text-3xl sm:text-4xl"></i>
            </div>
            <h3 class="text-base sm:text-xl font-bold text-slate-800 mb-2">لا توجد منتجات للمقارنة</h3>
            <p class="text-slate-500 text-xs sm:text-sm mb-4 sm:mb-6">أضف منتجات لتراها جنباً إلى جنب</p>
            <a href="{{ route('products.index') }}"
               class="inline-flex items-center gap-2 min-h-[48px] px-6 py-3 bg-gradient-to-br from-indigo-600 to-purple-600 text-white font-bold text-sm rounded-xl hover:shadow-lg hover:shadow-indigo-500/30 active:scale-95 transition-all">
                <i class="fas fa-shopping-bag"></i>
                تصفح المنتجات
            </a>
        </div>

    </div>
</div>
@endsection

{{-- ═══════════════════════════════════════════════════════════════ --}}
{{-- 🔄 JS — معالج مسح المقارنة + Empty State الديناميكي            --}}
{{-- ═══════════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
(function () {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

    /* ═══════════════════════════════════════════════════════════
       🔔 Toast — يستخدم LiveBadges إن وُجد، وإلا احتياطي محلي
    ═══════════════════════════════════════════════════════════ */
    function showToast(message, type = 'success') {
        if (window.LiveBadges?.showToast) {
            return window.LiveBadges.showToast(message, type);
        }
        document.getElementById('cmp-toast')?.remove();
        const colors = { success: 'bg-emerald-500', error: 'bg-red-500', info: 'bg-blue-500' };
        const icons  = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
        const t = document.createElement('div');
        t.id = 'cmp-toast';
        t.className = `fixed top-5 left-1/2 -translate-x-1/2 z-[99999] ${colors[type]} text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-3 text-sm font-semibold`;
        t.style.cssText = 'transition: opacity .3s, transform .3s; opacity: 1;';
        t.innerHTML = `<i class="fas ${icons[type]} text-lg"></i><span>${message}</span>`;
        document.body.appendChild(t);
        setTimeout(() => {
            t.style.opacity = '0';
            t.style.transform = 'translate(-50%, -20px)';
            setTimeout(() => t.remove(), 300);
        }, 2500);
    }

    /* ═══════════════════════════════════════════════════════════
       🧮 تحديث حالة الصفحة (عدد المنتجات + Empty State)
    ═══════════════════════════════════════════════════════════ */
    function updatePageState(remainingCount) {
        const container = document.getElementById('compareContainer');
        const empty     = document.getElementById('compareEmptyState');
        const totalEl   = document.querySelector('[data-compare-total]');
        const clearForm = document.querySelector('[data-compare-clear-form]');

        if (totalEl) {
            totalEl.textContent = remainingCount + ' منتجات للمقارنة';
        }

        if (remainingCount === 0) {
            container?.classList.add('hidden');
            empty?.classList.remove('hidden');
            clearForm?.classList.add('hidden');
        } else {
            container?.classList.remove('hidden');
            empty?.classList.add('hidden');
            clearForm?.classList.remove('hidden');
        }
    }

    /* ═══════════════════════════════════════════════════════════
       🧮 عدّ الأعمدة الحالية في الجدول
    ═══════════════════════════════════════════════════════════ */
    function countCurrentColumns() {
        return new Set(
            Array.from(document.querySelectorAll('[data-compare-column]'))
                .map(el => el.dataset.compareColumn)
        ).size;
    }

    /* ═══════════════════════════════════════════════════════════
       🗑️ إزالة عمود كامل (كل الـ th + td لنفس المنتج)
    ═══════════════════════════════════════════════════════════ */
    function removeCompareColumn(productId) {
        const cells = document.querySelectorAll(`[data-compare-column="${productId}"]`);
        if (!cells.length) return;

        // أنيميشن: تصغير العرض ثم الإزالة
        cells.forEach(el => {
            el.style.transition = 'opacity .25s ease, transform .25s ease';
            el.style.opacity = '0';
            el.style.transform = 'scale(0.9)';
        });

        // بعد انتهاء الأنيميشن → إزالة من DOM
        setTimeout(() => {
            cells.forEach(el => {
                el.style.width = '0';
                el.style.padding = '0';
                el.style.overflow = 'hidden';
                el.style.border = '0';
            });
            setTimeout(() => cells.forEach(el => el.remove()), 150);
        }, 250);
    }

    /* ═══════════════════════════════════════════════════════════
       ⚡ معالج الإزالة — AJAX مخصص (بدون LiveBadges)
    ═══════════════════════════════════════════════════════════ */
    function handleRemove(btn) {
        const url         = btn.dataset.compareRemove;
        const productId   = btn.dataset.productId;
        const productName = btn.dataset.productName || 'المنتج';
        const original    = btn.innerHTML;

        // ═══ 1) تأكيد ═══
        if (!confirm(`إزالة «${productName}» من المقارنة؟`)) return;

        // ═══ 2) Spinner + تعطيل ═══
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        // ═══ 3) إرسال الطلب ═══
        fetch(url, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN':     CSRF,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept':           'application/json',
            },
        })
        .then(async (res) => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'فشل الحذف');
            }
            return data;
        })
        .then((data) => {
            // ═══ 4) نجاح — إزالة العمود بحركة ═══
            removeCompareColumn(productId);

            // ═══ 5) تحديث العدادات (بعد اكتمال الحركة) ═══
            setTimeout(() => {
                if (window.BadgeBus && data.counts) {
                    window.BadgeBus.emit(data.counts);
                }

                // ═══ 6) تحديث عدد المنتجات + Empty State ═══
                const remaining = countCurrentColumns();
                updatePageState(remaining);

                // ═══ 7) Toast ═══
                showToast(data.message || 'تمت الإزالة', 'success');
            }, 350);
        })
        .catch((err) => {
            // ═══ فشل — استعادة الزر ═══
            console.error('[CompareRemove]', err);
            btn.disabled = false;
            btn.innerHTML = original;
            showToast(err.message || 'حدث خطأ', 'error');
        });
    }

    /* ═══════════════════════════════════════════════════════════
       🔗 ربط أزرار الإزالة (مع MutationObserver للأعمدة الجديدة)
    ═══════════════════════════════════════════════════════════ */
    function bindRemoveButtons() {
        document.querySelectorAll('[data-compare-remove]').forEach(btn => {
            if (btn.dataset.compareRemoveBound === '1') return;
            btn.dataset.compareRemoveBound = '1';

            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                handleRemove(btn);
            });
        });
    }

    /* ═══════════════════════════════════════════════════════════
       🧹 مسح المقارنة بالكامل — AJAX
    ═══════════════════════════════════════════════════════════ */
    document.querySelectorAll('form[data-compare-clear-form]').forEach(form => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (!confirm(form.dataset.confirm || 'مسح المقارنة بالكامل؟')) return;

            const btn = form.querySelector('button[type="submit"]');
            const original = btn?.innerHTML;
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري المسح...';
            }

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN':     CSRF,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                    body: new FormData(form),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'فشل المسح');
                }

                // ✅ إزالة كل الأعمدة بحركة
                document.querySelectorAll('[data-compare-column]').forEach(el => {
                    el.style.transition = 'opacity .3s ease';
                    el.style.opacity = '0';
                });
                setTimeout(() => {
                    document.querySelectorAll('[data-compare-column]').forEach(el => el.remove());
                }, 300);

                // ✅ تحديث العدادات
                if (window.BadgeBus && data.counts) {
                    window.BadgeBus.emit(data.counts);
                }

                // ✅ إظهار Empty State
                setTimeout(() => updatePageState(0), 350);

                showToast(data.message || 'تم مسح المقارنة', 'success');

            } catch (err) {
                showToast(err.message || 'حدث خطأ', 'error');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            }
        });
    });

    /* ═══════════════════════════════════════════════════════════
       🚀 Init + مراقبة DOM الجديد
    ═══════════════════════════════════════════════════════════ */
    function init() {
        bindRemoveButtons();

        // إعادة الربط لو أُضيفت أعمدة جديدة
        new MutationObserver(() => bindRemoveButtons())
            .observe(document.body, { childList: true, subtree: true });

        // مزامنة الحالة الأولية
        updatePageState(countCurrentColumns());
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
@endpush