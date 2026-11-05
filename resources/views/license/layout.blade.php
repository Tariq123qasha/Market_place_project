@php
    $siteName = 'المنصة';
    $siteLogo = null;
    $contactEmail = config('license.support.email', 'support@your-platform.com');
    $contactPhone = config('license.support.phone');

    try {
        $settingsService = app(\App\Services\SettingsService::class);
        $general = $settingsService->getGroup('general');
        $siteName = $general['site_name'] ?? $siteName;
        $siteLogo = $general['site_logo'] ?? null;
        $contactEmail = $general['contact_email'] ?? $contactEmail;
        $contactPhone = $general['contact_phone'] ?? $contactPhone;
    } catch (\Exception $e) {
        // تجاهل
    }
@endphp

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'الترخيص') - {{ $siteName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { 'sans': ['Tajawal', 'sans-serif'] }
                }
            }
        }
    </script>

    @if($siteLogo)
        <link rel="icon" href="{{ $siteLogo }}" type="image/x-icon">
    @endif

    <style>
        body { font-family: 'Tajawal', sans-serif; }

        /* خلفية 2025 — Soft gradient + Orbs + Dotted */
        .bg-2025 {
            background-color: #f8fafc;
            position: relative;
            overflow-x: hidden;
        }

        .bg-2025::before {
            content: '';
            position: fixed;
            top: -20%;
            right: -15%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.12) 0%, transparent 70%);
            filter: blur(80px);
            pointer-events: none;
            z-index: 0;
        }

        .bg-2025::after {
            content: '';
            position: fixed;
            bottom: -25%;
            left: -15%;
            width: 700px;
            height: 700px;
            background: radial-gradient(circle, rgba(168, 85, 247, 0.10) 0%, transparent 70%);
            filter: blur(80px);
            pointer-events: none;
            z-index: 0;
        }

        .dotted-overlay {
            position: fixed;
            inset: 0;
            background-image: radial-gradient(circle at 1px 1px, rgba(148, 163, 184, 0.15) 1px, transparent 0);
            background-size: 32px 32px;
            pointer-events: none;
            z-index: 0;
        }

        .content-wrapper { position: relative; z-index: 1; }

        /* تحسينات المكونات */
        .hero-gradient {
            position: relative;
            overflow: hidden;
        }
        .hero-gradient::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .hero-gradient::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -20%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255,255,255,0.10) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body class="bg-2025 min-h-screen flex flex-col">

    {{-- طبقة النقاط --}}
    <div class="dotted-overlay" aria-hidden="true"></div>

    <div class="content-wrapper flex flex-col min-h-screen">

        {{-- Header --}}
        <header class="py-5 sm:py-6">
            <div class="max-w-5xl mx-auto px-4 sm:px-5 md:px-6">
                <div class="flex justify-center">
                    <a href="/" class="inline-flex items-center gap-3 group">
                        @if($siteLogo)
                            <div class="relative">
                                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-30 group-hover:opacity-60 transition-opacity"></div>
                                <div class="relative w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-white ring-1 ring-slate-200/70 shadow-sm flex items-center justify-center overflow-hidden">
                                    <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="w-full h-full object-contain p-1">
                                </div>
                            </div>
                        @else
                            <div class="relative">
                                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 blur-md opacity-40"></div>
                                <div class="relative w-11 h-11 sm:w-12 sm:h-12 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg shadow-indigo-500/30">
                                    <i class="fas fa-shield-alt text-white text-base sm:text-lg"></i>
                                </div>
                            </div>
                        @endif
                        <span class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">{{ $siteName }}</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Main --}}
        <main class="flex-1 flex items-center justify-center py-6 sm:py-8 px-3 sm:px-5 md:px-6">
            <div class="w-full max-w-2xl">
                @yield('content')
            </div>
        </main>

        {{-- Footer --}}
        <footer class="py-5 sm:py-6">
            <div class="max-w-5xl mx-auto px-4 sm:px-5 md:px-6">
                <div class="text-center">
                    {{-- Contact --}}
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-slate-200/70 shadow-sm mb-3">
                        <span class="w-6 h-6 rounded-full bg-indigo-50 flex items-center justify-center shrink-0">
                            <i class="fas fa-headset text-indigo-600 text-[10px]"></i>
                        </span>
                        <span class="text-[10px] sm:text-xs text-slate-600 font-bold">الدعم الفني:</span>
                        <a href="mailto:{{ $contactEmail }}" class="text-[10px] sm:text-xs text-indigo-600 hover:text-indigo-700 font-bold transition-colors">
                            {{ $contactEmail }}
                        </a>
                        @if($contactPhone)
                            <span class="text-slate-300">|</span>
                            <a href="tel:{{ $contactPhone }}" class="text-[10px] sm:text-xs text-indigo-600 hover:text-indigo-700 font-bold transition-colors" dir="ltr">
                                {{ $contactPhone }}
                            </a>
                        @endif
                    </div>

                    <p class="text-[10px] sm:text-xs text-slate-400">
                        © {{ date('Y') }} {{ $siteName }}. جميع الحقوق محفوظة.
                    </p>
                </div>
            </div>
        </footer>

    </div>
</body>
</html>