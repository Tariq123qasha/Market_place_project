/**
 * ═══════════════════════════════════════════════════════════════
 *  🎯 BadgeBus — نظام Hook مركزي للعدادات (مثل Redux/Context)
 *  الاستخدام:
 *    BadgeBus.emit({ cart: 5, wishlist: 2 })   // تحديث مباشر
 *    BadgeBus.invalidate()                     // جلب من السيرفر
 *    BadgeBus.subscribe((patch) => { ... })    // استماع
 * ═══════════════════════════════════════════════════════════════
 */
(function () {
    'use strict';

    if (window.BadgeBus) return;

    const listeners = new Set();

    window.BadgeBus = {
        /* ───────── الاستماع (useEffect) ───────── */
        subscribe(fn) {
            if (typeof fn !== 'function') return () => {};
            listeners.add(fn);
            return () => listeners.delete(fn);
        },

        /* ───────── تحديث مباشر (dispatch) ───────── */
        emit(patch) {
            if (!patch || typeof patch !== 'object') return;
            const clean = {};
            Object.keys(patch).forEach(k => {
                if (patch[k] !== undefined && patch[k] !== null) {
                    clean[k] = patch[k];
                }
            });
            if (Object.keys(clean).length === 0) return;

            listeners.forEach(fn => {
                try { fn(clean); } catch (e) { console.error('[BadgeBus.emit]', e); }
            });
        },

        /* ───────── جلب من السيرفر (refetch) ───────── */
        invalidate() {
            listeners.forEach(fn => {
                try { fn(null); } catch (e) { console.error('[BadgeBus.invalidate]', e); }
            });
        },
    };
})();