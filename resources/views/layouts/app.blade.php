<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#6366f1">
    <meta name="color-scheme" content="light">

    @livewireStyles

    @php
        /* ✅ Cache الإعدادات — يمنع 3 استعلامات DB في كل طلب */
        $settingsService = app(\App\Services\SettingsService::class);
        $siteName = cache()->rememberForever(
            'setting.general.site_name',
            fn () => $settingsService->get('general', 'site_name', 'منصتي')
        );
        $siteDescription = cache()->rememberForever(
            'setting.general.site_description',
            fn () => $settingsService->get('general', 'site_description', 'منصة تجارة إلكترونية')
        );
        $siteFavicon = cache()->rememberForever(
            'setting.general.site_favicon',
            fn () => $settingsService->get('general', 'site_favicon')
        );
    @endphp

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- ✅ Critical CSS — base + typography + images (inline للسرعة)  --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <style>
        /* Base */
        html, body { background-color: #f9fafc; -webkit-tap-highlight-color: transparent; }
        html, body { overflow-x: hidden; max-width: 100vw; }

        /* Logo */
        nav img[alt="{{ $siteName ?? '' }}"] {
            max-width: 100%; max-height: 100%; object-fit: contain;
        }

        /* Stable thumbs */
        .thumb-stable { position: relative; overflow: hidden; transform: translateZ(0); }
        .thumb-stable img {
            position: absolute; inset: 0;
            width: 100%; height: 100%; object-fit: cover;
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
        }

        /* Typography */
        body {
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        ::selection { background-color: rgba(99,102,241,.2); color: #312e81; }
        :focus-visible { outline: 2px solid #6366f1; outline-offset: 2px; border-radius: 4px; }

        @media (min-width: 1024px) {
            ::-webkit-scrollbar { width: 10px; height: 10px; }
            ::-webkit-scrollbar-track { background: #f1f5f9; }
            ::-webkit-scrollbar-thumb {
                background: #cbd5e1; border-radius: 5px; border: 2px solid #f1f5f9;
            }
            ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        }

        /* Accessibility */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }

        /* Alpine cloak — يمنع وميض x-show قبل التهيئة */
        [x-cloak] { display: none !important; }
    </style>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Meta                                                          --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <title>@yield('title', $siteName) - {{ $siteName }}</title>
    <meta name="description" content="@yield('meta_description', $siteDescription)">

    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    @if($siteFavicon)
        <link rel="icon" href="{{ $siteFavicon }}" type="image/x-icon">
    @endif

    <meta property="og:title" content="@yield('title') - {{ config('app.name') }}">
    <meta property="og:description" content="@yield('meta_description')">
    <meta property="og:type" content="website">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Preconnect — فقط للنطاقات المستخدمة فعلاً                     --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Fonts: وزنَين فقط (400 + 700) — توفير ~200KB                  --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <link rel="preload" as="style"
          href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap">
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap">

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Font Awesome — non-blocking (media=print trick)               --}}
    {{-- ⚠️  للإنتاج: استبدلها بـ SVG sprite أو subset لتوفير ~300KB     --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <link rel="preload" as="style"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet"
              href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    </noscript>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- smartSearch — قبل Alpine.start()                              --}}
    {{-- ⚠️  لا تنقله إلى نهاية <body> — يعتمد على 'alpine:init'        --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    <script src="{{ asset('js/search-component.js') }}" defer></script>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- Vite (Tailwind + Alpine + Custom bundle)                     --}}
    {{-- ✅ production: Vite فقط — لا CDN fallback                     --}}
    {{-- ✅ dev: Vite إن وُجد، وإلا CDN للتطوير السريع                 --}}
    {{-- ⚠️  Alpine يُبدأ تلقائياً بواسطة Livewire — لا تستدعِ start()   --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @elseif (app()->environment('local', 'development', 'testing'))
        {{-- Fallback للتطوير فقط — بدون Alpine CDN (Livewire يتولى ذلك) --}}
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: { 'sans': ['Tajawal', 'sans-serif'] },
                        colors: {
                            primary: {
                                50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe',
                                300: '#a5b4fc', 400: '#818cf8', 500: '#6366f1',
                                600: '#4f46e5', 700: '#4338ca', 800: '#3730a3', 900: '#312e81'
                            },
                        },
                        boxShadow: {
                            'glow-sm': '0 0 12px rgba(99, 102, 241, 0.15)',
                            'glow-md': '0 0 20px rgba(99, 102, 241, 0.25)',
                        },
                        animation: {
                            'fade-in': 'fadeIn 0.3s ease-out',
                            'slide-up': 'slideUp 0.3s ease-out',
                        },
                        keyframes: {
                            fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                            slideUp: {
                                '0%': { opacity: '0', transform: 'translateY(8px)' },
                                '100%': { opacity: '1', transform: 'translateY(0)' },
                            },
                        },
                    }
                }
            }
        </script>
    @else
        {{-- Production بدون build — لا نُسقط المستخدمين على CDN البطيء --}}
        {{ \Illuminate\Support\Facades\Log::error('Vite manifest missing in production. Run: npm run build') }}
    @endif

    {{-- custom.css — non-blocking لتفادي تأخير FCP --}}
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset('css/custom.css') }}"></noscript>

    @stack('styles')
</head>
<body class="bg-slate-50 antialiased">

    {{-- Navbar --}}
    @include('partials.navbar')

    <main class="min-h-screen relative">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.mobile-nav')

    @php
        $flashData = [];
        foreach (['success', 'error', 'warning', 'info', 'status'] as $type) {
            if ($msg = session($type)) {
                $flashData[] = ['message' => $msg, 'type' => $type === 'status' ? 'info' : $type];
            }
        }
        if ($errors->any()) {
            // ✅ حدّ أقصى 3 أخطاء لتجنب فوضى واجهة المستخدم
            foreach (array_slice($errors->all(), 0, 3) as $err) {
                $flashData[] = ['message' => $err, 'type' => 'error'];
            }
        }
    @endphp

    <script>
        window.__toastFlash = @json($flashData);
    </script>

    @include('partials.toast')

    {{-- ═══ BadgeBus (Hook System) ═══ --}}
    <script src="{{ asset('js/badge-bus.js') }}"></script>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- 🔄 تحديث العدادات تلقائياً عند وجود flash message                 --}}
    {{-- يعمل لأي صفحة تُعيد redirect مع success/error                     --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @if(session()->has('success') || session()->has('error') || session()->has('info'))
        @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                // تأخير صغير للتأكد من تحميل BadgeBus
                setTimeout(() => window.BadgeBus?.invalidate(), 100);
            });
        </script>
        @endpush
    @endif

    {{-- ═══ Live Badges Module ═══ --}}
    @include('partials.live-badges')
 <x-loader-button />
   
    {{-- Scripts — كلها defer --}}
    <script src="{{ asset('js/custom.js') }}" defer></script>

    {{-- Leaflet Tiles helper --}}
    <script>
    window.createLeafletTileLayer = function (map) {
        const tileServers = [
            {
                url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
                options: { maxZoom: 19, attribution: '© Esri', crossOrigin: true },
            },
            {
                url: 'https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png',
                options: { maxZoom: 20, subdomains: 'abc', attribution: '© OSM France', crossOrigin: true },
            },
            {
                url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                options: { maxZoom: 19, attribution: '© OpenStreetMap' },
            },
        ];

        let currentIndex = 0, layer = null, errorCount = 0, successCount = 0;

        function tryNextServer() {
            if (layer) { try { map.removeLayer(layer); } catch (e) {} }
            if (currentIndex >= tileServers.length) {
                console.error('[Map] All tiles failed');
                return;
            }
            const server = tileServers[currentIndex];
            errorCount = 0; successCount = 0;
            layer = L.tileLayer(server.url, server.options);
            layer.on('tileload', () => successCount++);
            layer.on('tileerror', () => {
                errorCount++;
                if (errorCount >= 3 && successCount === 0) {
                    currentIndex++;
                    tryNextServer();
                }
            });
            layer.addTo(map);
        }
        tryNextServer();
        return { get layer() { return layer; } };
    };
    </script>

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- ✅ Livewire Scripts — يحمّل Alpine ويبدأه تلقائياً            --}}
    {{-- ⚠️  لا تستدعِ Alpine.start() في app.js — سيحدث تعارض           --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @livewireScripts

    {{-- ═══════════════════════════════════════════════════════════════ --}}
    {{-- ✅ @stack('scripts') — بعد Livewire حتى تجد Alpine جاهزاً    --}}
    {{-- ═══════════════════════════════════════════════════════════════ --}}
    @stack('scripts')

</body>
</html>