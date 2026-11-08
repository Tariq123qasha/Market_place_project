{{-- resources/views/partials/live-badges.blade.php --}}
@once
@push('scripts')
<script>
(function () {
    'use strict';
    if (window.LiveBadges) return;

    const ENDPOINT = @json(route('api.badge-counts'));
    const CSRF     = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    /* ─────────── 🔔 Toast ─────────── */
    function showToast(message, type = 'success') {
        document.getElementById('live-toast')?.remove();
        const colors = { success: 'bg-emerald-500', error: 'bg-red-500', info: 'bg-blue-500' };
        const icons  = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
        const toast = document.createElement('div');
        toast.id = 'live-toast';
        toast.className = `fixed top-5 left-1/2 -translate-x-1/2 z-[99999] ${colors[type] || colors.success} text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-3 text-sm font-semibold`;
        toast.style.cssText = 'transition: opacity .3s, transform .3s; opacity: 1;';
        toast.innerHTML = `<i class="fas ${icons[type] || icons.success} text-lg"></i><span>${message}</span>`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translate(-50%, -20px)';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }

    /* ─────────── 🧮 تحديث Badge ─────────── */
    function setBadge(el, count) {
        if (!el) return;
        const n = Math.max(0, parseInt(count, 10) || 0);
        const wasHidden = el.classList.contains('hidden');
        el.textContent = n > 99 ? '99+' : n;
        el.classList.toggle('hidden', n <= 0);
        if (n > 0 && wasHidden) {
            el.classList.add('animate-bounce');
            setTimeout(() => el.classList.remove('animate-bounce'), 600);
        }
    }

    /* ─────────── 🧮 تطبيق العدادات ─────────── */
    function apply(counts) {
        if (!counts) return;
        document.querySelectorAll('[data-cart-count]').forEach(el => setBadge(el, counts.cart));
        document.querySelectorAll('[data-wishlist-count]').forEach(el => setBadge(el, counts.wishlist));
        document.querySelectorAll('[data-compare-count]').forEach(el => setBadge(el, counts.compare));
        document.querySelectorAll('[data-unread-count]').forEach(el => setBadge(el, counts.unread));
        document.querySelectorAll('[data-messages-count]').forEach(el => setBadge(el, counts.messages));
        document.querySelectorAll('[data-shipments-count]').forEach(el => setBadge(el, counts.shipments));
    }

    /* ─────────── 🔄 جلب العدادات ─────────── */
    let abortCtrl = null;
    async function refresh() {
        try {
            abortCtrl?.abort();
            abortCtrl = new AbortController();
            const res = await fetch(ENDPOINT, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: abortCtrl.signal,
            });
            if (!res.ok) return;
            apply(await res.json());
        } catch (err) {
            if (err.name !== 'AbortError') console.warn('[LiveBadges]', err);
        } finally {
            abortCtrl = null;
        }
    }

    /* ─────────── 📩 إرسال toggle ─────────── */
/* ─────────── 📩 إرسال toggle ─────────── */
async function submitForm(form, button) {
    const original = button ? { html: button.innerHTML, cls: button.className } : null;
    if (button) {
        button.disabled = true;
        button.classList.add('opacity-60', 'cursor-wait');
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }

    try {
        const res = await fetch(form.action, {
            method: form.method || 'POST',
            body: new FormData(form),
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF(),
            },
            credentials: 'same-origin',
        });
        const data = await res.json().catch(() => ({}));

        if (res.ok && data.success) {
            showToast(data.message || 'تمت العملية', 'success');

            // ✅ أطلق الحدث — كل شيء يستمع
            if (window.BadgeBus) {
                if (data.counts) window.BadgeBus.emit(data.counts);
                else window.BadgeBus.invalidate();
            } else if (data.counts) {
                apply(data.counts);
            } else {
                refresh();
            }

            // تبديل الأيقونة
            if (data.in_wishlist !== undefined && data.in_wishlist !== null && button) {
                const icon = button.querySelector('i');
                if (icon) {
                    icon.className = data.in_wishlist
                        ? 'fas fa-heart text-[11px] sm:text-xs lg:text-sm'
                        : 'far fa-heart text-[11px] sm:text-xs lg:text-sm';
                }
                button.classList.toggle('!text-red-500', !!data.in_wishlist);
                button.classList.toggle('!bg-red-50', !!data.in_wishlist);
            }
            if (data.in_compare !== undefined && data.in_compare !== null && button) {
                button.classList.toggle('!text-indigo-600', !!data.in_compare);
                button.classList.toggle('!bg-indigo-50', !!data.in_compare);
            }
        } else {
            showToast(data.message || 'فشلت العملية', 'error');
        }
    } catch (err) {
        console.error('[LiveBadges]', err);
        showToast('تعذر الاتصال بالخادم', 'error');
    } finally {
        if (button && original) {
            button.disabled = false;
            button.className = original.cls;
            button.innerHTML = original.html;
        }
    }
}

/* ─────────── 🚀 Init ─────────── */
function init() {
    bindForms();
    bindRemoveButtons();
    refresh();

    // ✅ الاستماع للـ Hook (مثل useEffect)
    if (window.BadgeBus) {
        window.BadgeBus.subscribe((patch) => {
            if (patch) apply(patch);
            else refresh();
        });
    }

    // للتوافق القديم
    window.addEventListener('badges:refresh', refresh);

    new MutationObserver(() => {
        bindForms();
        bindRemoveButtons();
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refresh();
    });
}

    /* ─────────── 🔗 ربط نماذج toggle ─────────── */
    function bindForms() {
        const patterns = ['/wishlist/toggle', '/compare/toggle', '/compare/clear'];
        document.querySelectorAll('form').forEach(form => {
            if (form.dataset.liveBound === '1') return;
            if (form.dataset.cartBound === '1') return;
            if (!patterns.some(p => form.action.includes(p))) return;
            form.dataset.liveBound = '1';
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const btn = form.querySelector('button[type="submit"]')
                    || document.querySelector(`button[form="${form.id}"]`);
                submitForm(form, btn);
            });
        });
    }

    /* ─────────── 🔗 ربط أزرار الحذف (DELETE) ─────────── */
    function bindRemoveButtons() {
        document.querySelectorAll('[data-live-remove]').forEach(btn => {
            if (btn.dataset.liveRemoveBound === '1') return;
            btn.dataset.liveRemoveBound = '1';
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                const url = btn.dataset.liveRemove;
                const confirmMsg = btn.dataset.confirm || 'هل تريد الإزالة؟';
                if (confirmMsg && !confirm(confirmMsg)) return;

                const original = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin text-xs"></i>';

                try {
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': CSRF(),
                        },
                        credentials: 'same-origin',
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.success) {
                        showToast(data.message || 'تمت الإزالة', 'success');
                        if (data.counts) apply(data.counts); else refresh();
                        const row = btn.closest('[data-live-remove-row]');
                        if (row) {
                            row.style.transition = 'opacity .3s, transform .3s';
                            row.style.opacity = '0';
                            row.style.transform = 'scale(0.9)';
                            setTimeout(() => row.remove(), 300);
                        }
                    } else {
                        showToast(data.message || 'فشلت الإزالة', 'error');
                        btn.disabled = false;
                        btn.innerHTML = original;
                    }
                } catch (err) {
                    console.error('[LiveBadges]', err);
                    showToast('تعذر الاتصال', 'error');
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            });
        });
    }


    window.LiveBadges = { refresh, apply, showToast };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
@endpush
@endonce