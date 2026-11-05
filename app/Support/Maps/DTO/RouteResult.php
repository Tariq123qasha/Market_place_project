<?php

namespace App\Support\Maps\DTO;

final readonly class RouteResult
{
    /**
     * @param  RouteStep[] $steps
     */
    public function __construct(
        public float $distanceKm,
        public int $durationMinutes,
        public string $polyline,
        public string $provider,
        public array $steps = [],
        public ?Coordinate $origin = null,
        public ?Coordinate $destination = null,
        public ?array $bounds = null,
    ) {}

    public function distanceMeters(): float
    {
        return $this->distanceKm * 1000;
    }

    public function durationSeconds(): int
    {
        return $this->durationMinutes * 60;
    }

    public function toArray(): array
    {
        return [
            'distance_km' => round($this->distanceKm, 3),
            'duration_minutes' => $this->durationMinutes,
            'polyline' => $this->polyline,
            'steps' => array_map(fn($s) => $s->toArray(), $this->steps),
            'provider' => $this->provider,
            'bounds' => $this->bounds,
        ];
    }
}