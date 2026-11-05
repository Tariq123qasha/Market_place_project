<?php

namespace App\Contracts\Maps;

use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\DistanceResult;

interface DistanceInterface
{
    /**
     * حساب المسافة والوقت بين نقطتين
     */
    public function distance(Coordinate $origin, Coordinate $destination): DistanceResult;

    /**
     * حساب المسافات من نقطة إلى عدة نقاط (batch)
     *
     * @param  Coordinate   $origin
     * @param  Coordinate[] $destinations
     * @return DistanceResult[]
     */
    public function matrix(Coordinate $origin, array $destinations): array;

    public function getProviderName(): string;
}