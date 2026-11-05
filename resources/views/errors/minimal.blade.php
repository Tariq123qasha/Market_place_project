<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">

    <title>@yield('title')</title>

    <style>
        /* ═══════════════════════════════════════════════════════════════ */
        /* Reset + Base                                                    */
        /* ═══════════════════════════════════════════════════════════════ */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        /* ═══════════════════════════════════════════════════════════════ */
        /* Design Tokens — Light / Dark                                    */
        /* ═══════════════════════════════════════════════════════════════ */
        :root {
            --bg-base:          #f8fafc;
            --bg-card:          #ffffff;
            --bg-accent:        #eef2ff;
            --text-primary:     #0f172a;
            --text-secondary:   #475569;
            --text-muted:       #94a3b8;
            --border-color:     rgba(226, 232, 240, 0.8);
            --border-subtle:    rgba(226, 232, 240, 0.5);
            --accent:           #6366f1;
            --accent-2:         #a855f7;
            --accent-shadow:    rgba(99, 102, 241, 0.4);
            --card-shadow-sm:   rgba(15, 23, 42, 0.06);
            --card-shadow-lg:   rgba(15, 23, 42, 0.12);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg-base:          #0f172a;
                --bg-card:          #1e293b;
                --bg-accent:        #312e81;
                --text-primary:     #f1f5f9;
                --text-secondary:   #cbd5e1;
                --text-muted:       #64748b;
                --border-color:     rgba(51, 65, 85, 0.8);
                --border-subtle:    rgba(51, 65, 85, 0.5);
                --accent:           #818cf8;
                --accent-2:         #c084fc;
                --accent-shadow:    rgba(129, 140, 248, 0.3);
                --card-shadow-sm:   rgba(0, 0, 0, 0.3);
                --card-shadow-lg:   rgba(0, 0, 0, 0.5);
            }
        }

        /* ═══════════════════════════════════════════════════════════════ */
        /* Page Layout                                                     */
        /* ═══════════════════════════════════════════════════════════════ */
        html, body {
            height: 100%;
        }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont,
                         'Noto Sans Arabic', 'Tahoma', 'Arial', sans-serif;
            background: var(--bg-base);
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }

        /* ═══════════════════════════════════════════════════════════════ */
        /* Background Decoration — Orbs + Dotted Pattern                   */
        /* ═══════════════════════════════════════════════════════════════ */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.35;
            pointer-events: none;
            z-index: 0;
        }

        .orb-1 {
            top: -15%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, var(--accent) 0%, transparent 70%);
        }

        .orb-2 {
            bottom: -20%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, var(--accent-2) 0%, transparent 70%);
        }

        .dotted-bg {
            position: fixed;
            inset: 0;
            background-image: radial-gradient(circle at 1px 1px, var(--text-muted) 1px, transparent 0);
            background-size: 32px 32px;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
        }

        /* ═══════════════════════════════════════════════════════════════ */
        /* Error Card — Glassmorphism + Soft UI                            */
        /* ═══════════════════════════════════════════════════════════════ */
        .error-card {
            position: relative;
            z-index: 1;
            max-width: 520px;
            width: 100%;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 48px 32px;
            text-align: center;
            box-shadow:
                0 1px 3px var(--card-shadow-sm),
                0 20px 40px -10px var(--card-shadow-lg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        @media (min-width: 640px) {
            .error-card {
                padding: 64px 48px;
                border-radius: 32px;
            }
        }

        /* ───────────── Icon ───────────── */
        .error-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 80px;
            height: 80px;
            margin-bottom: 24px;
            border-radius: 24px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
            box-shadow: 0 12px 24px -4px var(--accent-shadow);
            position: relative;
        }

        @media (min-width: 640px) {
            .error-icon {
                width: 96px;
                height: 96px;
                border-radius: 28px;
            }
        }

        .error-icon::before {
            content: '';
            position: absolute;
            inset: -8px;
            border-radius: inherit;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
            opacity: 0.3;
            filter: blur(16px);
            z-index: -1;
        }

        .error-icon svg {
            width: 40px;
            height: 40px;
            stroke: #ffffff;
            stroke-width: 2.25;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        @media (min-width: 640px) {
            .error-icon svg {
                width: 48px;
                height: 48px;
            }
        }

        /* ───────────── Code ───────────── */
        .error-code {
            font-size: 80px;
            font-weight: 900;
            line-height: 1;
            letter-spacing: -0.03em;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
            font-variant-numeric: tabular-nums;
            direction: ltr;
            display: inline-block;
        }

        @media (min-width: 640px) {
            .error-code {
                font-size: 120px;
            }
        }

        /* ───────────── Divider ───────────── */
        .error-divider {
            width: 60px;
            height: 4px;
            margin: 20px auto 24px;
            border-radius: 4px;
            background: linear-gradient(90deg, var(--accent) 0%, var(--accent-2) 100%);
            opacity: 0.6;
        }

        /* ───────────── Message ───────────── */
        .error-message {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            line-height: 1.6;
            padding: 0 8px;
            word-break: break-word;
        }

        @media (min-width: 640px) {
            .error-message {
                font-size: 18px;
            }
        }

        /* ───────────── Hint ───────────── */
        .error-hint {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px dashed var(--border-color);
            font-size: 12px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .error-hint-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent);
            animation: pulse 2s ease-in-out infinite;
            flex-shrink: 0;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%      { opacity: 0.4; transform: scale(0.85); }
        }

        /* ═══════════════════════════════════════════════════════════════ */
        /* Accessibility + Fallbacks                                       */
        /* ═══════════════════════════════════════════════════════════════ */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
        }

        @media print {
            .orb, .dotted-bg, .error-hint { display: none; }
            body { background: #ffffff; color: #000000; padding: 0; }
            .error-card {
                box-shadow: none;
                border: 1px solid #e2e8f0;
                max-width: 100%;
            }
            .error-code {
                -webkit-text-fill-color: #6366f1;
                color: #6366f1;
            }
        }

        /* Fallback when backdrop-filter is not supported */
        @supports not (backdrop-filter: blur(20px)) {
            .error-card { background: var(--bg-card); }
        }

        /* Focus ring for keyboard users */
        a:focus-visible, button:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 3px;
            border-radius: 6px;
        }
    </style>
</head>
<body>
    {{-- Background decoration --}}
    <div class="orb orb-1" aria-hidden="true"></div>
    <div class="orb orb-2" aria-hidden="true"></div>
    <div class="dotted-bg" aria-hidden="true"></div>

    {{-- Main error card --}}
    <main class="error-card" role="main">
        {{-- Icon (warning triangle) --}}
        <div class="error-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="M12 9v4m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4.99c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
            </svg>
        </div>

        {{-- Error code --}}
        <div class="error-code">@yield('code')</div>

        {{-- Divider --}}
        <div class="error-divider" aria-hidden="true"></div>

        {{-- Error message --}}
        <div class="error-message">@yield('message')</div>

        {{-- Hint --}}
        <div class="error-hint">
            <span class="error-hint-dot" aria-hidden="true"></span>
            <span>إذا استمرت المشكلة، يرجى التواصل مع الدعم الفني</span>
        </div>
    </main>
</body>
</html>