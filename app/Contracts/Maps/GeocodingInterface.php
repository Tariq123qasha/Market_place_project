<?php

namespace App\Contracts\Maps;

use App\Support\Maps\DTO\GeocodingResult;

interface GeocodingInterface
{
public function reverseGeocode(float $lat, float $lng, ?string $country = null): ?GeocodingResult;
    /**
     * تحويل عنوان نصي إلى إحداثيات
     */
    public function geocode(string $address, ?string $country = null): ?GeocodingResult;


    /**
     * اسم الـ provider (للتسجيل)
     */
    public function getProviderName(): string;
}