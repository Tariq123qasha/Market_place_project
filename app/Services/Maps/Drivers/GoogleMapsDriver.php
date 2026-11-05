<?php

namespace App\Services\Maps\Drivers;

use App\Contracts\Maps\DirectionsInterface;
use App\Contracts\Maps\DistanceInterface;
use App\Contracts\Maps\GeocodingInterface;
use App\Exceptions\Maps\MapException;
use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\DistanceResult;
use App\Support\Maps\DTO\GeocodingResult;
use App\Support\Maps\DTO\RouteResult;
use App\Support\Maps\DTO\RouteStep;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google Maps Platform — Premium.
 *
 * APIs المستخدمة:
 *  - Geocoding API
 *  - Distance Matrix API
 *  - Directions API
 */
class GoogleMapsDriver implements GeocodingInterface, DistanceInterface, DirectionsInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $language = 'ar',
        private readonly string $region = 'SA',
    ) {
        if (empty($this->apiKey)) {
            throw MapException::providerUnavailable('google');
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // Geocoding
    // ═══════════════════════════════════════════════════════════════

    public function geocode(string $address, ?string $country = null): ?GeocodingResult
    {
        $cacheKey = 'maps.google.geocode.' . md5("{$address}|{$country}");

        return Cache::remember($cacheKey, now()->addDays(7), function () use ($address, $country) {
            $response = Http::timeout(10)
                ->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $address,
                    'language' => $this->language,
                    'region' => $this->region,
                    'key' => $this->apiKey,
                ]);

            $data = $response->json();
            if (($data['status'] ?? '') !== 'OK' || empty($data['results'])) {
                Log::info('Google geocode: no result', ['status' => $data['status'] ?? null]);
                return null;
            }

            $result = $data['results'][0];
            $location = $result['geometry']['location'];

            return new GeocodingResult(
                coordinate: new Coordinate((float) $location['lat'], (float) $location['lng']),
                formattedAddress: $result['formatted_address'],
                provider: 'google',
                components: $this->extractComponents($result['address_components']),
                placeId: $result['place_id'] ?? null,
            );
        });
    }

    public function reverseGeocode(float $lat, float $lng): ?GeocodingResult
    {
        $cacheKey = 'maps.google.reverse.' . md5("{$lat}|{$lng}");

        return Cache::remember($cacheKey, now()->addDays(7), function () use ($lat, $lng) {
            $response = Http::timeout(10)
                ->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'latlng' => "{$lat},{$lng}",
                    'language' => $this->language,
                    'key' => $this->apiKey,
                ]);

            $data = $response->json();
            if (($data['status'] ?? '') !== 'OK' || empty($data['results'])) return null;

            $result = $data['results'][0];

            return new GeocodingResult(
                coordinate: new Coordinate($lat, $lng),
                formattedAddress: $result['formatted_address'],
                provider: 'google',
                components: $this->extractComponents($result['address_components']),
                placeId: $result['place_id'] ?? null,
            );
        });
    }

    // ═══════════════════════════════════════════════════════════════
    // Distance Matrix
    // ═══════════════════════════════════════════════════════════════

    public function distance(Coordinate $origin, Coordinate $destination): DistanceResult
    {
        $cacheKey = 'maps.google.distance.' . md5($origin->toString() . '|' . $destination->toString());

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($origin, $destination) {
            $response = Http::timeout(10)
                ->get('https://maps.googleapis.com/maps/api/distancematrix/json', [
                    'origins' => $origin->toString(),
                    'destinations' => $destination->toString(),
                    'language' => $this->language,
                    'mode' => 'driving',
                    'key' => $this->apiKey,
                ]);

            $element = $response->json('rows.0.elements.0');
            if (!$element || ($element['status'] ?? '') !== 'OK') {
                throw MapException::apiError('google', 'Distance Matrix failed');
            }

            return new DistanceResult(
                distanceKm: round($element['distance']['value'] / 1000, 3),
                durationMinutes: (int) round($element['duration']['value'] / 60),
                provider: 'google',
                distanceMeters: (float) $element['distance']['value'],
                durationSeconds: (int) $element['duration']['value'],
                trafficLevel: $element['duration_in_traffic'] ?? null ? 'live' : null,
            );
        });
    }

    public function matrix(Coordinate $origin, array $destinations): array
    {
        if (empty($destinations)) return [];

        $destinationsStr = implode('|', array_map(fn($c) => $c->toString(), $destinations));

        $response = Http::timeout(15)
            ->get('https://maps.googleapis.com/maps/api/distancematrix/json', [
                'origins' => $origin->toString(),
                'destinations' => $destinationsStr,
                'language' => $this->language,
                'mode' => 'driving',
                'key' => $this->apiKey,
            ]);

        $elements = $response->json('rows.0.elements') ?? [];

        return array_map(function ($el, $i) use ($destinations) {
            if (($el['status'] ?? '') !== 'OK') {
                return new DistanceResult(
                    distanceKm: 0, durationMinutes: 0, provider: 'google'
                );
            }
            return new DistanceResult(
                distanceKm: round($el['distance']['value'] / 1000, 3),
                durationMinutes: (int) round($el['duration']['value'] / 60),
                provider: 'google',
                distanceMeters: (float) $el['distance']['value'],
                durationSeconds: (int) $el['duration']['value'],
            );
        }, $elements, array_keys($elements));
    }

    // ═══════════════════════════════════════════════════════════════
    // Directions
    // ═══════════════════════════════════════════════════════════════

    public function route(Coordinate $origin, Coordinate $destination): ?RouteResult
    {
        $cacheKey = 'maps.google.route.' . md5($origin->toString() . '|' . $destination->toString());

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($origin, $destination) {
            $response = Http::timeout(10)
                ->get('https://maps.googleapis.com/maps/api/directions/json', [
                    'origin' => $origin->toString(),
                    'destination' => $destination->toString(),
                    'language' => $this->language,
                    'mode' => 'driving',
                    'key' => $this->apiKey,
                ]);

            $data = $response->json();
            if (($data['status'] ?? '') !== 'OK' || empty($data['routes'])) return null;

            $route = $data['routes'][0];
            $leg = $route['legs'][0];

            $steps = collect($leg['steps'] ?? [])
                ->map(fn($s) => new RouteStep(
                    instruction: strip_tags($s['html_instructions'] ?? ''),
                    distanceMeters: (float) ($s['distance']['value'] ?? 0),
                    durationSeconds: (int) ($s['duration']['value'] ?? 0),
                    maneuver: $s['maneuver'] ?? null,
                ))
                ->toArray();

            return new RouteResult(
                distanceKm: round($leg['distance']['value'] / 1000, 3),
                durationMinutes: (int) round($leg['duration']['value'] / 60),
                polyline: $route['overview_polyline']['points'] ?? '',
                provider: 'google',
                steps: $steps,
                origin: $origin,
                destination: $destination,
                bounds: $route['bounds'] ?? null,
            );
        });
    }

    public function getProviderName(): string
    {
        return 'google';
    }

    private function extractComponents(array $components): array
    {
        $result = [];
        foreach ($components as $component) {
            $type = $component['types'][0] ?? null;
            if ($type) {
                $result[$type] = $component['long_name'];
            }
        }
        return [
            'city' => $result['locality'] ?? $result['administrative_area_level_2'] ?? null,
            'district' => $result['sublocality'] ?? $result['neighborhood'] ?? null,
            'street' => $result['route'] ?? null,
            'building' => $result['street_number'] ?? null,
            'postal_code' => $result['postal_code'] ?? null,
            'country' => $result['country'] ?? null,
            'country_code' => isset($result['country']) ? strtolower(substr($result['country'], 0, 2)) : null,
            'state' => $result['administrative_area_level_1'] ?? null,
        ];
    }
}