/* ═══════════════════════════════════════════════════════════════════
   Loading.js v4.0 — Main Loader + Progress Bar + AJAX Overlay
   ─────────────────────────────────────────────────────────────────
   • Main Loader — spinner في منطقة المحتوى فقط (ليس fullscreen)
   • شريط تقدم علوي (links / forms / fetch / XHR)
   • Overlay AJAX صغير
   • Button loader
   • Prefetch on hover
   • Skeleton system (18 نوع)
   • bfcache aware (زر الرجوع)
═══════════════════════════════════════════════════════════════════ */
(function (window, document) {
    'use strict';

    // ═══════════════════════════════════════════════════════════════
    // 🛡️ منع التحميل المزدوج
    // ═══════════════════════════════════════════════════════════════
    if (window.GLoader && window.GLoader.__version) {
        console.warn('[Loading] v' + window.GLoader.__version + ' already loaded');
        return;
    }

    const VERSION = '4.0.0';
    const $ = (sel, root = document) => root.querySelector(sel);

    // ═══════════════════════════════════════════════════════════════
    // 0) UTILS
    // ═══════════════════════════════════════════════════════════════
    function isSameOrigin(url) {
        try {
            return new URL(url, window.location.href).origin === window.location.origin;
        } catch { return false; }
    }

    function isSkippableLink(el) {
        if (!el || !el.href) return true;
        if (el.target === '_blank') return true;
        if (el.hasAttribute('download')) return true;
        if (el.dataset.noLoader === '1') return true;
        const href = el.getAttribute('href') || '';
        if (!href) return true;
        if (href.startsWith('#')) return true;
        if (href.startsWith('javascript:')) return true;
        if (href.startsWith('mailto:')) return true;
        if (href.startsWith('tel:')) return true;
        if (!isSameOrigin(el.href)) return true;
        return false;
    }

    function headersToObject(headers) {
        const out = {};
        if (!headers) return out;
        if (typeof Headers !== 'undefined' && headers instanceof Headers) {
            headers.forEach((v, k) => { out[String(k).toLowerCase()] = v; });
            return out;
        }
        if (Array.isArray(headers)) {
            headers.forEach(([k, v]) => { out[String(k).toLowerCase()] = v; });
            return out;
        }
        if (typeof headers === 'object') {
            for (const k in headers) out[String(k).toLowerCase()] = headers[k];
            return out;
        }
        return out;
    }

    function hasNoLoaderHeader(headers) {
        const h = headersToObject(headers);
        return h['x-no-loader'] === '1' || h['x-no-loader'] === 'true';
    }

    function prefersReducedMotion() {
        try {
            return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        } catch { return false; }
    }

    // ═══════════════════════════════════════════════════════════════
    // 1) TOP PROGRESS BAR
    // ═══════════════════════════════════════════════════════════════
    const bar = (() => {
        let node = null;
        let progress = 0;
        let timer = null;
        let isRunning = false;

        function el() {
            if (!node) node = $('#gl-bar');
            return node;
        }

        function set(value) {
            const n = el();
            if (!n) return;
            progress = Math.min(100, Math.max(0, value));
            n.style.transform = `scaleX(${progress / 100})`;
        }

        function tick() {
            if (progress < 30)      progress += Math.random() * 8 + 4;
            else if (progress < 60) progress += Math.random() * 4 + 2;
            else if (progress < 85) progress += Math.random() * 2 + 0.6;
            else if (progress < 96) progress += Math.random() * 0.5;
            set(progress);
        }

        return {
            start() {
                const n = el();
                if (!n) return;
                if (isRunning) { set(12); return; }
                isRunning = true;
                clearInterval(timer);
                n.classList.remove('is-done');
                n.classList.add('is-active');
                progress = 0;
                set(0);
                requestAnimationFrame(() => {
                    set(12);
                    timer = setInterval(tick, 300);
                });
            },
            done() {
                const n = el();
                if (!n) return;
                clearInterval(timer);
                isRunning = false;
                set(100);
                n.classList.add('is-done');
                setTimeout(() => {
                    n.classList.remove('is-active', 'is-done');
                    progress = 0;
                    set(0);
                }, 500);
            },
            set(value) { set(value); },
            get isRunning() { return isRunning; },
        };
    })();

    // ═══════════════════════════════════════════════════════════════
    // 2) MAIN LOADER — v4.0
    // ═══════════════════════════════════════════════════════════════
    //
    // 💡 المبدأ:
    //   - الـ spinner موجود داخل <main> (في layout)
    //   - CSS: يظهر افتراضياً في #main-loader
    //   - عند إضافة body.gl-ready → CSS يُخفيه (opacity: 0)
    //   - بعد 300ms → نُزيله من DOM
    //
    //   لا حاجة لأي View Transitions — spinner بسيط.
    //
    let initialOverlayHidden = false;

    /**
     * ✅ يُفعّل gl-ready + يُزيل #main-loader من DOM
     * آمن للاستدعاء المتكرر
     */
    function hideInitialOverlay() {
        if (initialOverlayHidden) return;
        initialOverlayHidden = true;

        // ✅ إظهار المحتوى (يُخفي #main-loader عبر CSS)
        if (document.body) {
            document.body.classList.add('gl-ready');
            document.body.dataset.glState = 'ready';
        }

        // ✅ إزالة #main-loader من DOM بعد fade-out
        const mainLoader = document.getElementById('main-loader');
        if (mainLoader) {
            setTimeout(() => {
                if (mainLoader.parentNode) mainLoader.remove();
            }, 300);
        }
    }

    // ✅ Fallback JS — يعمل بالتوازي مع CSS fallback
    setTimeout(hideInitialOverlay, 5000);

    // ═══════════════════════════════════════════════════════════════
    // 3) AJAX OVERLAY
    // ═══════════════════════════════════════════════════════════════
    const ajax = (() => {
        let counter = 0;
        let node = null;

        function el() {
            if (!node) node = $('#gl-ajax-overlay');
            return node;
        }

        return {
            show(text = 'جارٍ المعالجة…') {
                counter++;
                const n = el();
                if (!n) return;
                const t = $('#gl-ajax-text');
                if (t) t.textContent = text;
                n.classList.add('is-active');
            },
            hide() {
                counter = Math.max(0, counter - 1);
                if (counter > 0) return;
                const n = el();
                if (n) n.classList.remove('is-active');
            },
            setText(text) {
                const t = $('#gl-ajax-text');
                if (t) t.textContent = text;
            },
            get isActive() { return counter > 0; },
        };
    })();

    // ═══════════════════════════════════════════════════════════════
    // 4) BUTTON LOADER
    // ═══════════════════════════════════════════════════════════════
    const button = {
        load(btn) {
            if (!btn || btn.dataset.glLoading === '1') return;
            btn.dataset.glLoading = '1';
            btn.classList.add('gl-btn-loading');
            btn.setAttribute('aria-busy', 'true');
            if ('disabled' in btn) btn.disabled = true;
        },
        unload(btn) {
            if (!btn) return;
            btn.dataset.glLoading = '';
            btn.classList.remove('gl-btn-loading');
            btn.removeAttribute('aria-busy');
            if ('disabled' in btn) btn.disabled = false;
        },
    };

    // ═══════════════════════════════════════════════════════════════
    // 5) PREFETCH ON HOVER
    // ═══════════════════════════════════════════════════════════════
    const prefetch = (() => {
        const prefetched = new Set();
        let hoverTimer = null;
        let lastLink = null;

        function prefetchUrl(url) {
            if (prefetched.has(url)) return;
            if (!isSameOrigin(url)) return;
            prefetched.add(url);

            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = url;
            link.as = 'document';
            document.head.appendChild(link);
        }

        function handleMouseOver(e) {
            const link = e.target.closest('a[href]');
            if (!link || isSkippableLink(link)) return;
            if (link.dataset.noPrefetch === '1') return;
            if (lastLink === link) return;
            lastLink = link;

            clearTimeout(hoverTimer);
            hoverTimer = setTimeout(() => prefetchUrl(link.href), 80);
        }

        return { handleMouseOver, prefetchUrl };
    })();

    // ═══════════════════════════════════════════════════════════════
    // 6) INTERCEPT: Links
    // ═══════════════════════════════════════════════════════════════
    function interceptLinks() {
        document.addEventListener('click', (e) => {
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            const link = e.target.closest('a[href]');
            if (!link || isSkippableLink(link)) return;
            bar.start();
            document.body.classList.add('gl-navigating');
        }, true);

        document.addEventListener('mouseover', prefetch.handleMouseOver, { passive: true });
    }

    // ═══════════════════════════════════════════════════════════════
    // 7) INTERCEPT: Forms
    // ═══════════════════════════════════════════════════════════════
    function interceptForms() {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.dataset.noLoader === '1') return;
            bar.start();
            document.body.classList.add('gl-navigating');
            const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn) button.load(submitBtn);
        }, true);
    }

    // ═══════════════════════════════════════════════════════════════
    // 8) INTERCEPT: fetch
    // ═══════════════════════════════════════════════════════════════
    function interceptFetch() {
        const _fetch = window.fetch;
        if (!_fetch || _fetch.__glWrapped) return;

        const wrapped = function (...args) {
            const opts = args[1] || {};
            if (hasNoLoaderHeader(opts.headers)) return _fetch.apply(this, args);

            const method = (opts.method || 'GET').toUpperCase();
            if (method === 'HEAD' || method === 'OPTIONS') return _fetch.apply(this, args);

            bar.start();
            return _fetch.apply(this, args).finally(() => bar.done());
        };
        wrapped.__glWrapped = true;
        window.fetch = wrapped;
    }

    // ═══════════════════════════════════════════════════════════════
    // 9) INTERCEPT: XHR
    // ═══════════════════════════════════════════════════════════════
    function interceptXHR() {
        if (XMLHttpRequest.prototype.__glWrapped) return;

        const _open = XMLHttpRequest.prototype.open;
        const _send = XMLHttpRequest.prototype.send;
        const _setHeader = XMLHttpRequest.prototype.setRequestHeader;

        XMLHttpRequest.prototype.open = function (method, url, ...rest) {
            this.__glURL    = url;
            this.__glMethod = (method || 'GET').toUpperCase();
            this.__glSkip   = false;
            return _open.call(this, method, url, ...rest);
        };

        XMLHttpRequest.prototype.setRequestHeader = function (key, value) {
            if (String(key).toLowerCase() === 'x-no-loader' && String(value) === '1') {
                this.__glSkip = true;
            }
            return _setHeader.call(this, key, value);
        };

        XMLHttpRequest.prototype.send = function (...args) {
            if (this.__glSkip) return _send.apply(this, args);
            if (this.__glMethod === 'HEAD' || this.__glMethod === 'OPTIONS') {
                return _send.apply(this, args);
            }
            bar.start();
            this.addEventListener('loadend', () => bar.done(), { once: true });
            return _send.apply(this, args);
        };

        XMLHttpRequest.prototype.__glWrapped = true;
    }

    // ═══════════════════════════════════════════════════════════════
    // 10) PAGE SHOW (bfcache)
    // ═══════════════════════════════════════════════════════════════
    function handlePageShow() {
        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                // ✅ زر الرجوع — الصفحة عادت من bfcache
                if (document.body) {
                    document.body.classList.add('gl-ready');
                    document.body.dataset.glState = 'bfcache';
                }
                bar.done();
                if (document.body) document.body.classList.remove('gl-navigating');
                initialOverlayHidden = true;
            }
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // 11) SKELETON SYSTEM
    // ═══════════════════════════════════════════════════════════════
    const skeleton = (() => {
        const tplCache = new Map();
        let observer = null;

        function getTemplate(type) {
            if (tplCache.has(type)) return tplCache.get(type);
            const tpl = document.getElementById(`gl-tpl-${type}`);
            if (!tpl) {
                console.warn(`[Skeleton] template not found: gl-tpl-${type}`);
                tplCache.set(type, null);
                return null;
            }
            tplCache.set(type, tpl);
            return tpl;
        }

        function resolveEl(target) {
            if (!target) return null;
            if (typeof target === 'string') return document.querySelector(target);
            return target;
        }

        function shouldFill(el) {
            if (!el) return false;
            if (el.dataset.glSkeletonActive === '1') return false;
            if (el.children.length > 0) return false;
            const text = (el.textContent || '').trim();
            if (text.length > 0) return false;
            return true;
        }

        return {
            fill(target, typeOrOpts, count = 4) {
                const el = resolveEl(target);
                if (!el) return;
                let type = 'product-card';
                if (typeof typeOrOpts === 'string') type = typeOrOpts;
                else if (typeOrOpts && typeof typeOrOpts === 'object') {
                    type  = typeOrOpts.type  ?? type;
                    count = typeOrOpts.count ?? count;
                }
                const tpl = getTemplate(type);
                if (!tpl) return;
                el.innerHTML = '';
                el.dataset.glSkeletonActive = '1';
                const frag = document.createDocumentFragment();
                for (let i = 0; i < count; i++) frag.appendChild(tpl.content.cloneNode(true));
                el.appendChild(frag);
            },
            clear(target) {
                const el = resolveEl(target);
                if (!el) return;
                el.innerHTML = '';
                delete el.dataset.glSkeletonActive;
            },
            setContent(target, html) {
                const el = resolveEl(target);
                if (!el) return;
                el.innerHTML = html;
                el.classList.add('gl-fade-in');
                setTimeout(() => el.classList.remove('gl-fade-in'), 400);
                delete el.dataset.glSkeletonActive;
            },
            async with(target, asyncFn, options = {}) {
                const el = resolveEl(target);
                if (!el) return;
                this.fill(el, {
                    type:  options.type  ?? el.dataset.glSkeleton ?? 'product-card',
                    count: options.count ?? parseInt(el.dataset.glCount, 10) || 4,
                });
                try { return await asyncFn(el); }
                catch (e) { this.clear(el); throw e; }
            },
            mountAll(root = document) {
                root.querySelectorAll('[data-gl-skeleton]').forEach((el) => {
                    if (!shouldFill(el)) return;
                    const type  = el.dataset.glSkeleton;
                    const count = parseInt(el.dataset.glCount, 10) || 4;
                    this.fill(el, type, count);
                });
            },
            observe() {
                if (!window.MutationObserver || observer) return;
                observer = new MutationObserver((mutations) => {
                    let needsMount = false;
                    for (const m of mutations) {
                        for (const node of m.addedNodes) {
                            if (node.nodeType !== 1) continue;
                            if (node.matches?.('[data-gl-skeleton]')) needsMount = true;
                            else if (node.querySelector?.('[data-gl-skeleton]')) needsMount = true;
                        }
                        if (m.type === 'childList' && m.removedNodes.length > 0) {
                            const target = m.target;
                            if (target?.nodeType === 1 && target.dataset?.glSkeleton) {
                                queueMicrotask(() => {
                                    if (shouldFill(target)) {
                                        this.fill(
                                            target,
                                            target.dataset.glSkeleton,
                                            parseInt(target.dataset.glCount, 10) || 4
                                        );
                                    }
                                });
                            }
                        }
                    }
                    if (needsMount) this.mountAll();
                });
                observer.observe(document.body, { childList: true, subtree: true });
            },
            disconnect() {
                if (observer) { observer.disconnect(); observer = null; }
            },
        };
    })();

    // ═══════════════════════════════════════════════════════════════
    // 12) PUBLIC API
    // ═══════════════════════════════════════════════════════════════
    async function withLoader(asyncFn, {
        text = 'جارٍ المعالجة…',
        overlay: useOverlay = false,
        btn = null,
        bar: useBar = true,
    } = {}) {
        if (useOverlay) ajax.show(text);
        if (btn) button.load(btn);
        if (useBar) bar.start();
        try { return await asyncFn(); }
        finally {
            if (btn) button.unload(btn);
            if (useBar) bar.done();
            if (useOverlay) ajax.hide();
        }
    }

    function reset() {
        bar.done();
        if (document.body) {
            document.body.classList.remove('gl-navigating');
        }
        while (ajax.isActive) ajax.hide();
    }

    async function transition(fn) {
        if (!document.startViewTransition || prefersReducedMotion()) {
            return await fn();
        }
        return document.startViewTransition(fn).finished;
    }

    window.GLoader = {
        __version: VERSION,
        bar,
        ajax,
        button,
        skeleton,
        prefetch,
        with: withLoader,
        reset,
        transition,
        hideInitial: hideInitialOverlay,
        get isReady() { return initialOverlayHidden; },
    };

    // ═══════════════════════════════════════════════════════════════
    // 13) AUTO-INIT — v4.0
    // ═══════════════════════════════════════════════════════════════
    //
    // 💡 ملاحظة مهمة:
    //   السكربت يُحمَّل بـ `defer` → يُنفَّذ بعد `readystatechange=interactive`
    //   أي أن `document.readyState` = "interactive" بالفعل.
    //   لذا: نُبسّط المنطق — لا حاجة لمراقبة readystatechange.
    //
  // ═══════════════════════════════════════════════════════════════
// 13) AUTO-INIT — v4.1 (في انتظار window.load)
// ═══════════════════════════════════════════════════════════════
function init() {
    interceptLinks();
    interceptForms();
    interceptFetch();
    interceptXHR();
    handlePageShow();

    // ✅ Skeleton — في وقت الخمول (لا يُعطّل TTI)
    const mountSkeletons = () => {
        try {
            GLoader.skeleton.mountAll();
            GLoader.skeleton.observe();
        } catch (e) {
            console.warn('[Loading] skeleton init failed', e);
        }
    };
    if ('requestIdleCallback' in window) {
        requestIdleCallback(mountSkeletons, { timeout: 200 });
    } else {
        setTimeout(mountSkeletons, 0);
    }

    // ✅✅✅ الأهم: لا نُخفي الـ loader إلا بعد اكتمال التحميل
    //    window.load = كل الموارد (CSS + fonts + images + scripts)
    if (document.readyState === 'complete') {
        // الصفحة محمّلة مسبقاً (cache كامل)
        hideInitialOverlay();
    } else {
        // ننتظر load — يشمل كل الموارد
        window.addEventListener('load', () => {
            // تأخير بسيط لضمان أول paint حقيقي
            requestAnimationFrame(() => {
                requestAnimationFrame(hideInitialOverlay);
            });
            bar.done();
            if (document.body) document.body.classList.remove('gl-navigating');
        }, { once: true });
    }

    // ✅ Safety net: أخفِ الـ loader بعد 15s كحد أقصى
    //    (لأن بعض الصفحات قد تحتوي صور بطيئة جداً)
}

    // ✅ نقطة البداية
    if (document.readyState === 'loading') {
        // حالة نادرة (سكربت مُضمّن inline) — ننتظر DOMContentLoaded
        window.__glStart = performance.now();
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        // ✅ الحالة الطبيعية: defer → readyState = "interactive"
        //    ننفّذ init فوراً بدون انتظار DOMContentLoaded
        window.__glStart = window.__glStart || performance.now();
        init();
    }

    // ✅ Console log للتشخيص
    if (window.console && console.log) {
        console.log(
            '%c[Loading] v' + VERSION + ' ready%c' + (document.readyState === 'loading' ? ' (waiting DOM)' : ' (immediate)'),
            'color:#6366f1;font-weight:bold;',
            'color:#94a3b8;'
        );
    }

})(window, document);