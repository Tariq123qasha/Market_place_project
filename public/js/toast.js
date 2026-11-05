/**
 * Toast Notification Handler
 * ✅ Per-toast timers (no shared interval)
 * ✅ CSS-driven progress bar (no setInterval)
 * ✅ Memory-safe cleanup
 */
function toastHandler() {
    return {
        toasts: [],
        timers: {},
        durations: {
            success: 1000,
            info:    1000,
            warning: 1500,
            error:   2000,
        },
        defaultDuration: 1000,
        maxVisible: 5,

        init() {
            // ✅ معالجة الرسائل المرسلة من السيرفر (session flash)
            const flashMessages = window.__toastFlash || [];
            flashMessages.forEach(({ message, type }) => {
                this.add(message, type);
            });
        },

        add(message, type = 'info', customDuration = null) {
            if (!message) return;

            const id = Date.now() + Math.random();
            const duration = customDuration ?? this.durations[type] ?? this.defaultDuration;

            this.toasts.push({ id, message, type, duration, show: true, paused: false });

            // ✅ قتل الأقدم إذا تجاوزنا الحد
            if (this.toasts.length > this.maxVisible) {
                this.remove(this.toasts[0].id);
            }

            // ✅ timer مستقل لكل toast
            this._startTimer(id, duration);
        },

        _startTimer(id, duration) {
            this.timers[id] = {
                start: Date.now(),
                remaining: duration,
                timeout: setTimeout(() => this.remove(id), duration),
            };
        },

        pause(id) {
            const t = this.timers[id];
            if (!t) return;

            clearTimeout(t.timeout);
            t.remaining = Math.max(0, t.remaining - (Date.now() - t.start));

            const toast = this.toasts.find(x => x.id === id);
            if (toast) toast.paused = true;
        },

        resume(id) {
            const t = this.timers[id];
            if (!t || t.remaining <= 0) return;

            const toast = this.toasts.find(x => x.id === id);
            if (toast) toast.paused = false;

            t.start = Date.now();
            t.timeout = setTimeout(() => this.remove(id), t.remaining);
        },

        remove(id) {
            const t = this.timers[id];
            if (t) {
                clearTimeout(t.timeout);
                delete this.timers[id];
            }

            const toast = this.toasts.find(x => x.id === id);
            if (!toast) return;

            toast.show = false;
            setTimeout(() => {
                this.toasts = this.toasts.filter(x => x.id !== id);
            }, 150);
        },

        clearAll() {
            [...this.toasts].forEach(t => this.remove(t.id));
        },
    };
}

// ✅ واجهة عامة للاستدعاء من أي مكان
window.Toast = {
    show(message, type = 'info', duration = null) {
        window.dispatchEvent(new CustomEvent('show-toast', {
            detail: { message, type, duration }
        }));
    },
    success(m, d = null) { this.show(m, 'success', d); },
    error(m, d = null)   { this.show(m, 'error', d);   },
    warning(m, d = null) { this.show(m, 'warning', d); },
    info(m, d = null)    { this.show(m, 'info', d);    },
};	
