<?php

namespace App\Contracts\Maps;

use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\RouteResult;

interface DirectionsInterface
{
    /**
     * حساب المسار الكامل بين نقطتين
     */
    public function route(Coordinate $origin, Coordinate $destination): ?RouteResult;

    public function getProviderName(): string;
}