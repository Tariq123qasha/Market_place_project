/**
 * ═══════════════════════════════════════════════════════════════
 *  🔍 SmartSearch — Alpine.js Component (Optimized)
 *  - Debounced API calls + AbortController (no race conditions)
 *  - In-memory cache with TTL (repeated queries = ~1ms)
 *  - Preloaded history/popular from Blade (0 requests on focus)
 *  - Non-blocking analytics (keepalive)
 *  - Keyboard navigation with working scroll
 *  - RTL-aware
 * ═══════════════════════════════════════════════════════════════
 */

window.smartSearch = function (config = {}) {
    return {
        // ═══════════════════════════════════════════════════════════
        // State
        // ═══════════════════════════════════════════════════════════
        query: config.initialQuery || '',
        isOpen: false,
        isLoading: false,
        isFocused: false,

        results: {
            products: [],
            categories: [],
            brands: [],
            did_you_mean: null,
        },

        // ✅ من Blade (0 طلبات)
        recentSearches: config.recentSearches || [],
        popularSearches: config.popularSearches || [],

        highlightedIndex: -1,

        // ═══════════════════════════════════════════════════════════
        // Internal
        // ═══════════════════════════════════════════════════════════
        _debounceTimer: null,
        _abortController: null,           // ✅ إلغاء الطلبات القديمة
        _cache: new Map(),                // ✅ cache النتائج
        _cacheTTL: 60_000,                // 60 ثانية
        _cacheMaxSize: 100,               // حد أقصى للذاكرة
        _debounceMs: 280,
        _minChars: 2,
        _historyLoaded: false,
        _popularLoaded: false,

        // ═══════════════════════════════════════════════════════════
        // Lifecycle
        // ═══════════════════════════════════════════════════════════
        init() {
            // ✅ preloaded من Blade — لا طلب عند focus
            this._historyLoaded = Array.isArray(config.recentSearches);
            this._popularLoaded = Array.isArray(config.popularSearches);

            // مراقبة نص البحث
            this.$watch('query', (val) => this.onQueryChange(val));

            // استرجاع آخر استعلام
           // if (!this.query) {
            //    try {
            //        const saved = localStorage.getItem('last_search_query');
                //    if (saved) this.query = saved;
               // } catch (e) {}
            //}
        },

        // ═══════════════════════════════════════════════════════════
        // Handlers
        // ═══════════════════════════════════════════════════════════
        onQueryChange(value) {
            clearTimeout(this._debounceTimer);

            if (!value || value.trim().length < this._minChars) {
                this.results = { products: [], categories: [], brands: [], did_you_mean: null };
                this.highlightedIndex = -1;
                return;
            }

            this._debounceTimer = setTimeout(() => {
                this.fetchSuggestions(value.trim());
            }, this._debounceMs);
        },

        onFocus() {
            this.isFocused = true;
            this.isOpen = true;

            // ✅ fallback فقط لو لم تُمرّر من Blade
            if (!this._historyLoaded) {
                this._historyLoaded = true;
                this.loadHistory();
            }
            if (!this._popularLoaded) {
                this._popularLoaded = true;
                this.loadPopular();
            }
        },

        onBlur() {
            setTimeout(() => {
                this.isFocused = false;
                this.isOpen = false;
                this.highlightedIndex = -1;
            }, 200);
        },

        // ═══════════════════════════════════════════════════════════
        // API Calls
        // ═══════════════════════════════════════════════════════════
        async fetchSuggestions(q) {
            const key = q.toLowerCase();

            // ✅ 1) In-memory cache
            const cached = this._cache.get(key);
            if (cached && Date.now() - cached.time < this._cacheTTL) {
                this.results = cached.data;
                this.highlightedIndex = -1;
                return;
            }

            // ✅ 2) Abort السابق — منع السباقات
            if (this._abortController) {
                try { this._abortController.abort(); } catch (e) {}
            }
            this._abortController = new AbortController();

            this.isLoading = true;

            try {
                const response = await fetch(
                    `/api/search/suggest?q=${encodeURIComponent(q)}`,
                    {
                        signal: this._abortController.signal,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    }
                );

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const data = await response.json();
                const normalized = {
                    products:     data.products     || [],
                    categories:   data.categories   || [],
                    brands:       data.brands       || [],
                    did_you_mean: data.did_you_mean || null,
                };

                this.results = normalized;
                this.highlightedIndex = -1;

                // ✅ 3) خزّن مع حد أقصى للحجم
                if (this._cache.size >= this._cacheMaxSize) {
                    const firstKey = this._cache.keys().next().value;
                    this._cache.delete(firstKey);
                }
                this._cache.set(key, { data: normalized, time: Date.now() });

            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('[SmartSearch] fetch failed:', error);
                    this.results = { products: [], categories: [], brands: [], did_you_mean: null };
                }
            } finally {
                this.isLoading = false;
            }
        },

        async loadHistory() {
            try {
                const res = await fetch('/api/search/history', {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.recentSearches = data.history || [];
            } catch (e) {
                this.recentSearches = [];
            }
        },

        async loadPopular() {
            try {
                const res = await fetch('/api/search/popular', {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.popularSearches = data.popular || [];
            } catch (e) {
                this.popularSearches = [];
            }
        },

      async clearHistory() {
    if (!confirm('هل تريد مسح سجل البحث؟')) return;

    try {
        const response = await fetch('/api/search/history', {
            method: 'DELETE',
            keepalive: true,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                'Accept': 'application/json',
            },
        });

        // ✅ الحل: التحقق من نجاح الطلب قبل مسح الواجهة
        if (!response.ok) {
            throw new Error(`HTTP Error: ${response.status}`);
        }

        // مسح الواجهة فقط إذا تم الحذف من السيرفر بنجاح
        this.recentSearches = [];
        
        // (اختياري) إظهار إشعار للمستخدم بالنجاح
        
    } catch (e) {
        console.error('[SmartSearch] clearHistory failed:', e);
        // إظهار رسالة خطأ للمستخدم بدلاً من مسح الواجهة وهمياً
        alert('حدث خطأ أثناء محاولة مسح السجل. يرجى المحاولة مرة أخرى.'); 
    }
},

        // ✅ 4) Analytics غير حاجب + يعمل حتى بعد مغادرة الصفحة
        recordSearch(query, resultsCount = 0) {
            const payload = JSON.stringify({
                q: query,
                results_count: resultsCount,
                source: config.source || 'navbar',
            });

            const token = document.querySelector('meta[name="csrf-token"]')?.content;

            try {
                // keepalive يُكمل الطلب حتى بعد مغادرة الصفحة
                fetch('/api/search/record', {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: payload,
                }).catch(() => {}); // fire-and-forget
            } catch (e) {
                // silent
            }
        },

        // ═══════════════════════════════════════════════════════════
        // Navigation
        // ═══════════════════════════════════════════════════════════
        submit() {
            const q = this.query.trim();
            if (q.length < this._minChars) return;

            try { localStorage.setItem('last_search_query', q); } catch (e) {}

            // ✅ لا await — التنقل فوري
            this.recordSearch(q, this.getAllResults().length);

            const url = new URL(config.searchUrl || '/products', window.location.origin);
            url.searchParams.set('search', q);
            window.location.href = url.toString();
        },

        selectItem(item) {
            if (!item || !item.url) return;
            // ✅ لا await
            this.recordSearch(this.query.trim(), 0);
            window.location.href = item.url;
        },

        searchFor(query) {
            this.query = query;
            this.submit();
        },

        // ═══════════════════════════════════════════════════════════
        // Keyboard Navigation
        // ═══════════════════════════════════════════════════════════
        onKeyDown(event) {
            const items = this.getFlattenedResults();

            switch (event.key) {
                case 'ArrowDown':
                    event.preventDefault();
                    this.highlightedIndex = Math.min(this.highlightedIndex + 1, items.length - 1);
                    this.scrollToHighlighted();
                    break;

                case 'ArrowUp':
                    event.preventDefault();
                    this.highlightedIndex = Math.max(this.highlightedIndex - 1, -1);
                    this.scrollToHighlighted();
                    break;

                case 'Enter':
                    event.preventDefault();
                    if (this.highlightedIndex >= 0 && items[this.highlightedIndex]) {
                        this.selectItem(items[this.highlightedIndex]);
                    } else {
                        this.submit();
                    }
                    break;

                case 'Escape':
                    this.isOpen = false;
                    this.isFocused = false;
                    event.target.blur();
                    break;
            }
        },

        // ✅ 5) إصلاح: ابحث بـ data-attribute بدل class مفقود
        scrollToHighlighted() {
            this.$nextTick(() => {
                const root = this.$el?.parentElement || document;
                const items = root.querySelectorAll('[data-search-item]');
                const el = items[this.highlightedIndex];
                if (el) el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });
        },

        // ═══════════════════════════════════════════════════════════
        // Helpers
        // ═══════════════════════════════════════════════════════════
        getFlattenedResults() {
            return [
                ...this.results.categories.map(c => ({ ...c, _type: 'category' })),
                ...this.results.brands.map(b => ({ ...b, _type: 'brand' })),
                ...this.results.products.map(p => ({ ...p, _type: 'product' })),
            ];
        },

        getAllResults() { return this.getFlattenedResults(); },

        hasResults() {
            return this.results.products.length > 0
                || this.results.categories.length > 0
                || this.results.brands.length > 0;
        },

        showEmpty() {
            return this.query.length >= this._minChars
                && !this.isLoading
                && !this.hasResults();
        },

        showHistory() {
            return !this.query || this.query.length < this._minChars;
        },

        isHighlighted(index) {
            return this.highlightedIndex === index;
        },
    };
};