<?php
// config/theme.php — ⭐ عدّل هنا فقط
return [

    'colors' => [
        'primary' => [
            50  => '#eef2ff',
            100 => '#e0e7ff',
            200 => '#c7d2fe',
            300 => '#a5b4fc',
            400 => '#818cf8',
            500 => '#6366f1',   // ← اللون الأساسي
            600 => '#4f46e5',   // ← hover / links
            700 => '#4338ca',
            800 => '#3730a3',
            900 => '#312e81',
        ],

        // ألوان دلالية
        'body_bg'     => '#f9fafc',
        'surface'     => '#ffffff',
        'text'        => '#1f2937',
        'text_muted'  => '#6b7280',
        'border'      => '#e5e7eb',
        'success'     => '#10b981',
        'warning'     => '#f59e0b',
        'danger'      => '#ef4444',
        'info'        => '#3b82f6',
    ],

    'fonts' => [
        'family'    => 'Tajawal',
        'fallback'  => "system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif",
        'weights'   => '400;500;700',
        'google_url' => 'https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap',
    ],

    'radius' => [
        'sm' => '6px',
        'md' => '8px',
        'lg' => '12px',
        'xl' => '16px',
        'full' => '9999px',
    ],

    'shadows' => [
        'glow_sm' => '0 0 12px rgba(99, 102, 241, .15)',
        'glow_md' => '0 0 20px rgba(99, 102, 241, .25)',
    ],
];