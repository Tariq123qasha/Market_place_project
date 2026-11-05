<?php

return [
    // ═══════════════════════════════════════════════════════════
    // Default Country
    // ═══════════════════════════════════════════════════════════
    'default_country' => env('MAPS_DEFAULT_COUNTRY', 'SA'),

    // ═══════════════════════════════════════════════════════════
    // Drivers
    // ═══════════════════════════════════════════════════════════
    'driver'           => env('MAPS_DRIVER', 'haversine'),
    'geocoding_driver' => env('MAPS_GEOCODING_DRIVER', 'photon'),
    'distance_driver'  => env('MAPS_DISTANCE_DRIVER', 'haversine'),
    'routing_driver'   => env('MAPS_ROUTING_DRIVER', 'osrm'),

    // ═══════════════════════════════════════════════════════════
    // Photon (Komoot — مجاني)
    // ═══════════════════════════════════════════════════════════
    'photon' => [
        'base_url'        => env('PHOTON_BASE_URL', 'https://photon.komoot.io'),
        'user_agent'      => env('APP_NAME', 'MultiVendorPlatform') . '/1.0',
        'language'        => env('MAPS_LANGUAGE', 'ar'),
        'default_country' => env('MAPS_DEFAULT_COUNTRY', 'SA'),
    ],

    // ═══════════════════════════════════════════════════════════
    // Nominatim (احتياطي)
    // ═══════════════════════════════════════════════════════════
    'nominatim' => [
        'base_url'        => 'https://nominatim.openstreetmap.org',
        'user_agent'      => env('APP_NAME', 'MultiVendorPlatform') . '/1.0',
        'default_country' => env('MAPS_DEFAULT_COUNTRY', 'SA'),
        'language'        => env('MAPS_LANGUAGE', 'ar'),
    ],

    // ═══════════════════════════════════════════════════════════
    // Google Maps
    // ═══════════════════════════════════════════════════════════
    'google' => [
        'api_key'  => env('GOOGLE_MAPS_API_KEY'),
        'language' => env('MAPS_LANGUAGE', 'ar'),
        'region'   => env('MAPS_REGION', 'SA'),
    ],

    // ═══════════════════════════════════════════════════════════
    // Mapbox
    // ═══════════════════════════════════════════════════════════
    'mapbox' => [
        'access_token' => env('MAPBOX_ACCESS_TOKEN'),
        'language'     => env('MAPS_LANGUAGE', 'ar'),
        'country'      => env('MAPS_COUNTRY', 'sa'),
    ],

    // ═══════════════════════════════════════════════════════════
    // OSRM
    // ═══════════════════════════════════════════════════════════
    'osrm' => [
        'base_url' => env('OSRM_BASE_URL', 'https://router.project-osrm.org'),
    ],

    // ═══════════════════════════════════════════════════════════
    // Haversine
    // ═══════════════════════════════════════════════════════════
    'haversine' => [
        'road_factor'   => env('MAPS_ROAD_FACTOR', 1.30),
        'avg_speed_kmh' => env('MAPS_AVG_SPEED', 40),
    ],

    // ═══════════════════════════════════════════════════════════
    // Cache
    // ═══════════════════════════════════════════════════════════
    'cache' => [
        'enabled'              => env('MAPS_CACHE_ENABLED', true),
        'geocoding_ttl_days'   => 7,
        'distance_ttl_minutes' => 30,
        'route_ttl_hours'      => 6,
        'prefix'               => 'maps',
    ],

    // ═══════════════════════════════════════════════════════════
    // Fallback
    // ═══════════════════════════════════════════════════════════
    'fallback_to_haversine' => env('MAPS_FALLBACK_HAVERSINE', true),

    // ═══════════════════════════════════════════════════════════
    // Default Map Center (الرياض)
    // ═══════════════════════════════════════════════════════════
    'default_center' => [
        'lat'  => (float) env('MAPS_DEFAULT_LAT', 24.7136),
        'lng'  => (float) env('MAPS_DEFAULT_LNG', 46.6753),
        'zoom' => (int)   env('MAPS_DEFAULT_ZOOM', 12),
    ],

    // ═══════════════════════════════════════════════════════════
    // Countries (قائمة الدول المدعومة)
    // ═══════════════════════════════════════════════════════════
    'countries' => [
        'SA' => ['name' => 'السعودية', 'lat' => 24.7136, 'lng' => 46.6753],
        'YE' => ['name' => 'اليمن',    'lat' => 15.3694, 'lng' => 44.1910],
        'AE' => ['name' => 'الإمارات', 'lat' => 24.4539, 'lng' => 54.3773],
        'EG' => ['name' => 'مصر',      'lat' => 30.0444, 'lng' => 31.2357],
        'KW' => ['name' => 'الكويت',   'lat' => 29.3759, 'lng' => 47.9774],
        'QA' => ['name' => 'قطر',      'lat' => 25.2854, 'lng' => 51.5310],
        'BH' => ['name' => 'البحرين',  'lat' => 26.2285, 'lng' => 50.5860],
        'OM' => ['name' => 'عُمان',    'lat' => 23.5880, 'lng' => 58.3829],
        'JO' => ['name' => 'الأردن',   'lat' => 31.9454, 'lng' => 35.9284],
        'IQ' => ['name' => 'العراق',   'lat' => 33.3152, 'lng' => 44.3661],
        'SY' => ['name' => 'سوريا',    'lat' => 33.5138, 'lng' => 36.2765],
        'LB' => ['name' => 'لبنان',    'lat' => 33.8938, 'lng' => 35.5018],
        'PS' => ['name' => 'فلسطين',   'lat' => 31.9522, 'lng' => 35.2332],
        'SD' => ['name' => 'السودان',  'lat' => 15.5007, 'lng' => 32.5599],
        'LY' => ['name' => 'ليبيا',    'lat' => 32.8872, 'lng' => 13.1913],
        'MA' => ['name' => 'المغرب',   'lat' => 33.5731, 'lng' => -7.5898],
        'DZ' => ['name' => 'الجزائر',  'lat' => 36.7538, 'lng' => 3.0588],
        'TN' => ['name' => 'تونس',     'lat' => 36.8065, 'lng' => 10.1815],
    ],

    // ═══════════════════════════════════════════════════════════
    // Logging
    // ═══════════════════════════════════════════════════════════
    'log_requests' => env('MAPS_LOG_REQUESTS', false),
    'log_channel'  => env('MAPS_LOG_CHANNEL', 'stack'),
];