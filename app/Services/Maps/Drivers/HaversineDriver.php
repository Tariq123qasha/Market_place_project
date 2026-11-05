<?php

namespace App\Services\Maps\Drivers;

use App\Contracts\Maps\DistanceInterface;
use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\DistanceResult;

class HaversineDriver implements DistanceInterface
{
    private const EARTH_RADIUS_KM = 6371.0;

    public function __construct(
        private readonly float $roadFactor = 1.30,
        private readonly int $avgSpeedKmh = 40,
    ) {}

    public function distance(Coordinate $origin, Coordinate $destination): DistanceResult
    {
        $directKm = $this->haversine(
            $origin->latitude, $origin->longitude,
            $destination->latitude, $destination->longitude,
        );

        $estimatedKm = round($directKm * $this->roadFactor, 3);
        $durationMinutes = (int) max(1, round(($estimatedKm / $this->avgSpeedKmh) * 60));

        return new DistanceResult(
            distanceKm:      $estimatedKm,
            durationMinutes: $durationMinutes,
            provider:        'haversine',
            distanceMeters:  $estimatedKm * 1000,
            durationSeconds: $durationMinutes * 60,
        );
    }

    public function matrix(Coordinate $origin, array $destinations): array
    {
        return array_map(
            fn(Coordinate $dest) => $this->distance($origin, $dest),
            $destinations,
        );
    }

    public function getProviderName(): string
    {
        return 'haversine';
    }

    public function directDistanceKm(Coordinate $a, Coordinate $b): float
    {
        return $this->haversine($a->latitude, $a->longitude, $b->latitude, $b->longitude);
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1Rad  = deg2rad($lat1);
        $lat2Rad  = deg2rad($lat2);
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1Rad) * cos($lat2Rad) * sin($deltaLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * asin(sqrt($a));
    }
}