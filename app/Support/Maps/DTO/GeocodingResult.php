<?php

namespace App\Support\Maps\DTO;

final readonly class GeocodingResult
{
    public function __construct(
        public Coordinate $coordinate,
        public string $formattedAddress,
        public string $provider,
        public ?array $components = null,
        public ?string $placeId = null,
        public bool $fromCache = false,
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // Coordinate Getters
    // ═══════════════════════════════════════════════════════════════

    public function latitude(): float
    {
        return $this->coordinate->latitude;
    }

    public function longitude(): float
    {
        return $this->coordinate->longitude;
    }

    // ═══════════════════════════════════════════════════════════════
    // Address Component Getters
    // ═══════════════════════════════════════════════════════════════

    public function city(): ?string
    {
        return $this->components['city']
            ?? $this->components['locality']
            ?? $this->components['administrative_area_level_2']
            ?? null;
    }

    public function district(): ?string
    {
        return $this->components['district']
            ?? $this->components['sublocality']
            ?? $this->components['neighborhood']
            ?? null;
    }

    public function country(): ?string
    {
        return $this->components['country'] ?? null;
    }

    public function countryCode(): ?string
    {
        return $this->components['country_code'] ?? null;
    }

    public function state(): ?string
    {
        return $this->components['state']
            ?? $this->components['administrative_area_level_1']
            ?? null;
    }

    public function postalCode(): ?string
    {
        return $this->components['postal_code'] ?? null;
    }

    public function street(): ?string
    {
        return $this->components['street']
            ?? $this->components['route']
            ?? $this->components['street_address']
            ?? null;
    }

    public function building(): ?string
    {
        return $this->components['building']
            ?? $this->components['house_number']
            ?? null;
    }

    // ═══════════════════════════════════════════════════════════════
    // Serialization
    // ═══════════════════════════════════════════════════════════════

    public function toArray(): array
    {
        return [
            'latitude'          => $this->latitude(),
            'longitude'         => $this->longitude(),
            'formatted_address' => $this->formattedAddress,
            'provider'          => $this->provider,
            'place_id'          => $this->placeId,
            'from_cache'        => $this->fromCache,

            'city'              => $this->city(),
            'district'          => $this->district(),
            'street'            => $this->street(),
            'building'          => $this->building(),
            'state'             => $this->state(),
            'postal_code'       => $this->postalCode(),
            'country'           => $this->country(),
            'country_code'      => $this->countryCode(),
        ];
    }

    public function toJson(int $options = 0): string
    {
        return json_encode(
            $this->toArray(),
            $options | JSON_UNESCAPED_UNICODE
        );
    }

    // ═══════════════════════════════════════════════════════════════
    // Static Factory
    // ═══════════════════════════════════════════════════════════════

    public static function fromArray(array $data): self
    {
        return new self(
            coordinate: new Coordinate(
                (float) ($data['latitude'] ?? $data['lat'] ?? 0),
                (float) ($data['longitude'] ?? $data['lng'] ?? 0),
            ),
            formattedAddress: $data['formatted_address'] ?? '',
            provider: $data['provider'] ?? 'unknown',
            components: [
                'city'         => $data['city']         ?? null,
                'district'     => $data['district']     ?? null,
                'street'       => $data['street']       ?? null,
                'building'     => $data['building']     ?? null,
                'state'        => $data['state']        ?? null,
                'postal_code'  => $data['postal_code']  ?? null,
                'country'      => $data['country']      ?? null,
                'country_code' => $data['country_code'] ?? null,
            ],
            placeId: $data['place_id'] ?? null,
            fromCache: (bool) ($data['from_cache'] ?? false),
        );
    }
}