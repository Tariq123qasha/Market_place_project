<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4F46E5">
    <title>@yield('title', 'لوحة المندوب') — {{ config('app.name') }}</title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700,800" rel="stylesheet" />

    {{-- Tailwind CSS + JS: Vite (production) أو CDN (fallback) --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Cairo', 'sans-serif'],
                        },
                    },
                },
            };
        </script>
    @endif

    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.5/dist/cdn.min.js"></script>

    {{-- Icons --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    {{-- Toastr --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    @stack('styles')

    <style>
        body { font-family: 'Cairo', sans-serif; }
        [x-cloak] { display: none !important; }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f8fafc; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        @keyframes pulse-ring {
            0% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(79, 70, 229, 0); }
            100% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0); }
        }
        .pulse-ring { animation: pulse-ring 2s infinite; }

        .eruda-entry-btn { z-index: 999999 !important; }
    </style>

    @if(auth()->check() && auth()->user()->deliveryAgent)
        <meta name="agent-id" content="{{ auth()->user()->deliveryAgent->id }}">
    @endif
</head>
<body class="bg-slate-50 antialiased" x-data="{ sidebarOpen: false, notificationOpen: false }">

    {{-- Navbar --}}
    @include('agent.partials.navbar')

    {{-- Sidebar --}}
    @include('agent.partials.sidebar')

    {{-- Overlay --}}
    <div x-show="sidebarOpen"
         @click="sidebarOpen = false"
         x-transition.opacity
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40 lg:hidden"
         x-cloak></div>

    {{-- Main Content --}}
    <main class="lg:mr-64 pt-16 min-h-screen">
        <div class="max-w-7xl mx-auto px-3 sm:px-5 lg:px-8 py-4 sm:py-6">
            @include('agent.partials.alerts')
            @yield('content')
        </div>
    </main>

    {{-- Global Loading Overlay --}}
    <div x-show="$store.app.loading"
         x-transition
         class="fixed inset-0 bg-white/80 backdrop-blur-sm z-[9999] flex items-center justify-center"
         x-cloak>
        <div class="flex flex-col items-center gap-4">
            <div class="w-16 h-16 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"></div>
            <p class="text-slate-700 font-bold text-sm">جاري المعالجة...</p>
        </div>
    </div>

    {{-- Scripts --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
        });

        toastr.options = {
            positionClass: 'toast-top-left',
            progressBar: true,
            timeOut: 4000,
            rtl: true,
            closeButton: true,
        };

        document.addEventListener('alpine:init', () => {
            Alpine.store('app', {
                loading: false,
                start() { this.loading = true; },
                stop()  { this.loading = false; },
            });
        });

        @if(session('success')) toastr.success(@json(session('success'))); @endif
        @if(session('error'))   toastr.error(@json(session('error')));     @endif
        @if(session('warning')) toastr.warning(@json(session('warning'))); @endif
        @if(session('info'))    toastr.info(@json(session('info')));       @endif
    </script>

    {{-- 🐛 Eruda — Console on Mobile (Local & Testing ONLY) --}}
    @if(app()->environment('local', 'testing', 'development'))
    <script src="https://cdn.jsdelivr.net/npm/eruda"></script>
    <script>
        eruda.init({
            tool: ['console', 'elements', 'network', 'resources', 'info'],
            useShadowDom: true,
            autoScale: true,
            defaults: {
                displaySize: 50,
                transparency: 0.9,
                theme: 'Dark',
            },
        });

        window.addEventListener('load', () => {
            const btn = document.querySelector('.eruda-entry-btn');
            if (btn) {
                btn.style.background = '#4F46E5';
                btn.style.boxShadow = '0 0 20px rgba(79,70,229,0.8)';
                btn.style.zIndex = '999999';
            }

            setTimeout(() => {
                try {
                    let alpineRoot = null;
                    let data = null;

                    document.querySelectorAll('[x-data]').forEach(el => {
                        try {
                            const d = Alpine.$data(el);
                            if (d && (d.map !== undefined || d.taskId !== undefined || d.isActiveTask !== undefined)) {
                                alpineRoot = el;
                                data = d;
                            }
                        } catch (e) { /* ignore */ }
                    });

                    if (!data) {
                        console.log('🐛 [DIAG] No Alpine root with task data found');
                        console.log('   Roots scanned:', document.querySelectorAll('[x-data]').length);
                        return;
                    }

                    console.log('━━━━━━ 🗺️ MAP DIAGNOSTIC ━━━━━━');
                    console.log('⏱️  Timestamp:', new Date().toISOString());
                    console.log('');
                    console.log('🖼️  MAP:');
                    console.log('   exists:', !!data.map);
                    console.log('   zoom:', data.map?.getZoom?.());
                    console.log('   center:', data.map?.getCenter?.());
                    console.log('');
                    console.log('📍 COORDS:');
                    console.log('   agent:', data.coords);
                    console.log('   destination:', data.destinationLat, data.destinationLng);
                    console.log('   pickup:', data.pickupLat, data.pickupLng);
                    console.log('');
                    console.log('🎯 MARKERS (objects):');
                    console.log('   destMarker:', !!data.destMarker);
                    console.log('   agentMarker:', !!data.agentMarker);
                    console.log('   pickupMarker:', !!data.pickupMarker);
                    console.log('   routeLine:', !!data.routeLine);
                    console.log('');

                    if (data.destMarker && data.map) {
                        const ll = data.destMarker.getLatLng();
                        console.log('🏠 CUSTOMER MARKER:');
                        console.log('   latlng:', ll.lat, ll.lng);
                        console.log('   in view?:', data.map.getBounds().contains(ll));
                        const el = data.destMarker.getElement();
                        console.log('   DOM element:', el);
                        console.log('   DOM size:', el?.getBoundingClientRect());
                    }

                    if (data.agentMarker && data.map) {
                        const ll = data.agentMarker.getLatLng();
                        console.log('🏍️  AGENT MARKER:');
                        console.log('   latlng:', ll.lat, ll.lng);
                        console.log('   in view?:', data.map.getBounds().contains(ll));
                        const el = data.agentMarker.getElement();
                        console.log('   DOM element:', el);
                        console.log('   DOM size:', el?.getBoundingClientRect());
                    }

                    console.log('');
                    console.log('📊 DOM COUNTS:');
                    console.log('   leaflet-marker-icon:', document.querySelectorAll('.leaflet-marker-icon').length);
                    console.log('   customer-marker-icon:', document.querySelectorAll('.customer-marker-icon').length);
                    console.log('   agent-marker-pulse:', document.querySelectorAll('.agent-marker-pulse').length);
                    console.log('   warehouse-marker-icon:', document.querySelectorAll('.warehouse-marker-icon').length);
                    console.log('');
                    console.log('⚙️  STATE:');
                    console.log('   hasFitBounds:', data.hasFitBounds);
                    console.log('   routeLoading:', data.routeLoading);
                    console.log('   gpsActive:', data.gpsActive);
                    console.log('   gpsError:', data.gpsError);
                    console.log('   route:', data.route);
                    console.log('');
                    console.log('🧭 BROWSER:');
                    console.log('   isSecureContext:', window.isSecureContext);
                    console.log('   geolocation available:', 'geolocation' in navigator);
                    console.log('   Leaflet loaded:', typeof L !== 'undefined');
                    console.log('   Alpine loaded:', typeof Alpine !== 'undefined');
                    console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

                } catch (e) {
                    console.error('🐛 [DIAG] Failed:', e);
                    console.error(e.stack);
                }
            }, 3000);
        });
    </script>
    @endif

    @stack('scripts')

</body>
</html>