{{-- ═══════════════════════════════════════════════════════════════════
     Loading System v4.0 — Progress Bar + AJAX Overlay
     ─────────────────────────────────────────────────────────────────
     ✅ نطاق هذه النسخة:
       - #gl-bar           → شريط تقدم علوي (للتنقل بين الصفحات)
       - #gl-ajax-overlay  → overlay صغير لـ fetch/XHR الطويلة
       - .gl-btn-loading   → حالة الزر أثناء الإرسال

     ✅ ما تم نقله إلى layout:
       - Loading indicator منطقة المحتوى → #main-loader داخل <main>

     يُضمَّن في layouts/app.blade.php داخل <body>
═══════════════════════════════════════════════════════════════════ --}}

<style>
    /* ═══════════════════════════════════════════════════════════════
       A. TOP PROGRESS BAR — شريط تقدم علوي للتنقل
    ═══════════════════════════════════════════════════════════════ */
    #gl-bar {
        position: fixed;
        top: 0;
        inset-inline: 0;
        height: 3px;
        background: linear-gradient(90deg, #6366f1 0%, #8b5cf6 50%, #a855f7 100%);
        box-shadow: 0 0 10px rgba(99, 102, 241, 0.55);
        z-index: 99999;
        transform-origin: right center;
        transform: scaleX(0);
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.25s;
        opacity: 0;
        pointer-events: none;
        will-change: transform;
        backface-visibility: hidden;
    }
    #gl-bar.is-active { opacity: 1; }
    #gl-bar.is-done {
        transform: scaleX(1) !important;
        opacity: 0;
        transition: transform 0.18s ease-out, opacity 0.25s 0.18s;
    }

    /* ═══════════════════════════════════════════════════════════════
       B. AJAX OVERLAY — لعمليات fetch/XHR الطويلة
    ═══════════════════════════════════════════════════════════════ */
    #gl-ajax-overlay {
        position: fixed;
        inset: 0;
        z-index: 99997;
        background: rgba(15, 23, 42, 0.25);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s ease;
    }
    #gl-ajax-overlay.is-active {
        opacity: 1;
        pointer-events: auto;
    }

    .gl-ajax-box {
        background: #ffffff;
        border-radius: 16px;
        padding: 18px 28px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15),
                    0 0 0 1px rgba(99, 102, 241, 0.08);
        display: flex;
        align-items: center;
        gap: 12px;
        font-family: 'Tajawal', sans-serif;
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
        animation: gl-pop 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        will-change: transform;
        transform: translateZ(0);
    }
    @keyframes gl-pop {
        from { transform: scale(0.9); opacity: 0; }
        to   { transform: scale(1);   opacity: 1; }
    }

    .gl-ajax-spinner {
        width: 20px;
        height: 20px;
        border: 2.5px solid #e0e7ff;
        border-top-color: #6366f1;
        border-radius: 50%;
        animation: gl-ajax-spin 0.7s linear infinite;
        flex-shrink: 0;
    }
    @keyframes gl-ajax-spin { to { transform: rotate(360deg); } }

    /* ═══════════════════════════════════════════════════════════════
       C. BUTTON LOADING — عند إرسال نموذج
    ═══════════════════════════════════════════════════════════════ */
    .gl-btn-loading {
        position: relative;
        color: transparent !important;
        pointer-events: none;
        cursor: not-allowed;
    }
    .gl-btn-loading::after {
        content: '';
        position: absolute;
        inset: 0;
        margin: auto;
        width: 18px;
        height: 18px;
        border: 2px solid rgba(255, 255, 255, 0.35);
        border-top-color: #ffffff;
        border-radius: 50%;
        animation: gl-ajax-spin 0.7s linear infinite;
    }

    /* ═══════════════════════════════════════════════════════════════
       D. منع التفاعل أثناء التنقل
    ═══════════════════════════════════════════════════════════════ */
    body.gl-navigating {
        cursor: progress;
    }
    body.gl-navigating a,
    body.gl-navigating button {
        pointer-events: none;
    }

    /* ═══════════════════════════════════════════════════════════════
       E. VIEW TRANSITIONS
    ═══════════════════════════════════════════════════════════════ */
    ::view-transition-old(root),
    ::view-transition-new(root) {
        animation-duration: 0.3s;
        animation-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* ═══════════════════════════════════════════════════════════════
       F. DARK MODE (للـ AJAX overlay فقط)
    ═══════════════════════════════════════════════════════════════ */
    @media (prefers-color-scheme: dark) {
        #gl-ajax-overlay { background: rgba(0, 0, 0, 0.45); }
        .gl-ajax-box {
            background: #1e293b;
            color: #e2e8f0;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4),
                        0 0 0 1px rgba(99, 102, 241, 0.15);
        }
        .gl-ajax-spinner {
            border-color: #334155;
            border-top-color: #818cf8;
        }
    }

    /* ═══════════════════════════════════════════════════════════════
       G. ACCESSIBILITY
    ═══════════════════════════════════════════════════════════════ */
    @media (prefers-reduced-motion: reduce) {
        .gl-ajax-spinner,
        .gl-btn-loading::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
        }
        #gl-bar,
        #gl-ajax-overlay {
            transition-duration: 0.01ms !important;
        }
    }
</style>

{{-- ═══════════════════════════════════════════════════════════════════
     HTML
═══════════════════════════════════════════════════════════════════ --}}

{{-- A. شريط التقدم العلوي --}}
<div id="gl-bar" role="progressbar" aria-hidden="true"></div>

{{-- B. Overlay AJAX — يظهر عند fetch/XHR الطويلة --}}
<div id="gl-ajax-overlay" role="status" aria-live="polite">
    <div class="gl-ajax-box">
        <div class="gl-ajax-spinner"></div>
        <span id="gl-ajax-text">جارٍ المعالجة…</span>
    </div>
</div>