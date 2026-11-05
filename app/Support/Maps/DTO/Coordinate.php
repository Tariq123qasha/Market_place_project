<?php

namespace App\Support\Maps\DTO;

use InvalidArgumentException;

final readonly class Coordinate
{
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {
        if ($latitude < -90 || $latitude > 90) {
            throw new InvalidArgumentException("Latitude must be between -90 and 90, got {$latitude}");
        }
        if ($longitude < -180 || $longitude > 180) {
            throw new InvalidArgumentException("Longitude must be between -180 and 180, got {$longitude}");
        }
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (float) ($data['lat'] ?? $data['latitude'] ?? 0),
            (float) ($data['lng'] ?? $data['longitude'] ?? 0),
        );
    }

    public static function fromModel($model): ?self
    {
        $lat = $model->latitude ?? $model->lat ?? null;
        $lng = $model->longitude ?? $model->lng ?? null;

        if ($lat === null || $lng === null) {
            return null;
        }

        return new self((float) $lat, (float) $lng);
    }

    public function toArray(): array
    {
        return [
            'lat' => $this->latitude,
            'lng' => $this->longitude,
        ];
    }

    public function toString(): string
    {
        return "{$this->latitude},{$this->longitude}";
    }

    public function isValid(): bool
    {
        return $this->latitude !== 0.0 && $this->longitude !== 0.0;
    }

    public function equals(self $other, float $tolerance = 0.0001): bool
    {
        return abs($this->latitude - $other->latitude) < $tolerance
            && abs($this->longitude - $other->longitude) < $tolerance;
    }
}