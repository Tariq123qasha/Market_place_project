<?php

namespace App\Support\Maps\DTO;

final readonly class DistanceResult
{
    public function __construct(
        public float $distanceKm,
        public int $durationMinutes,
        public string $provider,
        public ?float $distanceMeters = null,
        public ?int $durationSeconds = null,
        public bool $fromCache = false,
        public ?string $trafficLevel = null,
    ) {}

    /**
     * ملاحظة: لم نسمِّ الدالة distanceMeters() لأنها تتعارض مع الخاصية.
     * استخدم هذه الدالة للحصول على القيمة أو الحساب التلقائي.
     */
    public function getDistanceMeters(): float
    {
        return $this->distanceMeters ?? ($this->distanceKm * 1000);
    }

    public function getDurationSeconds(): int
    {
        return $this->durationSeconds ?? ($this->durationMinutes * 60);
    }

    public function isWithinRadius(float $radiusKm): bool
    {
        return $this->distanceKm <= $radiusKm;
    }

    public function normalize(float $maxDistanceKm): float
    {
        if ($maxDistanceKm <= 0) {
            return 0;
        }
        $normalized = 1 - ($this->distanceKm / $maxDistanceKm);
        return max(0, min(1, $normalized));
    }

    public function toArray(): array
    {
        return [
            'distance_km'      => round($this->distanceKm, 3),
            'distance_m'       => round($this->getDistanceMeters(), 0),
            'duration_minutes' => $this->durationMinutes,
            'duration_seconds' => $this->getDurationSeconds(),
            'provider'         => $this->provider,
            'from_cache'       => $this->fromCache,
            'traffic_level'    => $this->trafficLevel,
        ];
    }
}