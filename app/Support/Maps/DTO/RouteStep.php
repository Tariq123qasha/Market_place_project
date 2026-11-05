<?php

namespace App\Support\Maps\DTO;

final readonly class RouteStep
{
    public function __construct(
        public string $instruction,
        public float $distanceMeters,
        public int $durationSeconds,
        public ?Coordinate $startLocation = null,
        public ?Coordinate $endLocation = null,
        public ?string $maneuver = null,
    ) {}

    public function toArray(): array
    {
        return [
            'instruction' => $this->instruction,
            'distance_meters' => $this->distanceMeters,
            'duration_seconds' => $this->durationSeconds,
            'maneuver' => $this->maneuver,
            'start_location' => $this->startLocation?->toArray(),
            'end_location' => $this->endLocation?->toArray(),
        ];
    }
}