<?php

use App\Services\Maps\MapsManager;
use App\Support\Maps\DTO\Coordinate;

if (!function_exists('maps')) {
    /**
     * الوصول السريع لخدمة الخرائط.
     *
     * @return MapsManager
     */
    function maps(): MapsManager
    {
        return app(MapsManager::class);
    }
}

if (!function_exists('coordinate')) {
    /**
     * إنشاء Coordinate بأمان.
     */
    function coordinate(float $lat, float $lng): Coordinate
    {
        return new Coordinate($lat, $lng);
    }
}