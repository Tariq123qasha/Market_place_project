<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">

    <title>@yield('title', 'تتبع الطلب') | {{ config('app.name') }}</title>

    {{-- Tailwind --}}
    <script src="https://cdn.tailwindcss.com"></script>

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- Cairo Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    {{-- Leaflet --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    {{-- Alpine --}}
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        * { font-family: 'Cairo', sans-serif; -webkit-tap-highlight-color: transparent; }
        [x-cloak] { display: none !important; }

        /* Agent Marker Animation */
        .agent-marker-pulse {
            position: relative;
            width: 50px;
            height: 50px;
        }
        .agent-marker-pulse::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            background: rgba(79, 70, 229, 0.4);
            animation: pulse 2s infinite;
        }
        .agent-marker-pulse .agent-icon {
            position: absolute;
            inset: 6px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.5);
            border: 2px solid white;
        }
        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            100% { transform: scale(2); opacity: 0; }
        }

        /* Customer Marker */
        .customer-marker-icon {
            background: linear-gradient(135deg, #10b981, #059669);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.5);
            border: 2px solid white;
        }

        /* Warehouse Marker */
        .warehouse-marker-icon {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.5);
            border: 2px solid white;
        }

        /* Leaflet container */
        #delivery-map { z-index: 1; }

        /* Smooth fade */
        .fade-enter { opacity: 0; transform: translateY(10px); }
        .fade-enter-active { transition: all 0.3s; }
        .fade-enter-to { opacity: 1; transform: translateY(0); }
    </style>

    @stack('head')
</head>
<body class="bg-slate-100 antialiased text-slate-800">
    @yield('content')
    @stack('scripts')
</body>
</html>