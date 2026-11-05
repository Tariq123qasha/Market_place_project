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
 * Mapbox — بديل Google الأرخص.
 *
 * المميزات:
 *  - 100k طلب مجاني/شهر
 *  - جودة ممتازة
 *  - واجهات نظيفة
 *
 * العيوب:
 *  - تغطية أقل دقة في بعض المدن العربية الصغيرة
 */
class MapboxDriver implements GeocodingInterface, DistanceInterface, DirectionsInterface
{
    public function __construct(
        private readonly string $accessToken,
        private readonly string $language = 'ar',
        private readonly string $country = 'sa',
    ) {
        if (empty($this->accessToken)) {
            throw MapException::providerUnavailable('mapbox');
        }
    }

    public function geocode(string $address, ?string $country = null): ?GeocodingResult
    {
        $country = $country ?? $this->country;
        $cacheKey = 'maps.mapbox.geocode.' . md5("{$address}|{$country}");

        return Cache::remember($cacheKey, now()->addDays(7), function () use ($address, $country) {
            $response = Http::timeout(10)
                ->get('https://api.mapbox.com/geocoding/v5/mapbox.places/' . urlencode($address) . '.json', [
                    'access_token' => $this->accessToken,
                    'language' => $this->language,
                    'country' => $country,
                    'limit' => 1,
                ]);

            $feature = $response->json('features.0');
            if (!$feature) return null;

            [$lng, $lat] = $feature['center'];

            return new GeocodingResult(
                coordinate: new Coordinate((float) $lat, (float) $lng),
                formattedAddress: $feature['place_name'] ?? $address,
                provider: 'mapbox',
                components: $this->extractComponents($feature['context'] ?? []),
                placeId: $feature['id'] ?? null,
            );
        });
    }

    public function reverseGeocode(float $lat, float $lng): ?GeocodingResult
    {
        $cacheKey = 'maps.mapbox.reverse.' . md5("{$lat}|{$lng}");

        return Cache::remember($cacheKey, now()->addDays(7), function () use ($lat, $lng) {
            $response = Http::timeout(10)
                ->get("https://api.mapbox.com/geocoding/v5/mapbox.places/{$lng},{$lat}.json", [
                    'access_token' => $this->accessToken,
                    'language' => $this->language,
                ]);

            $feature = $response->json('features.0');
            if (!$feature) return null;

            return new GeocodingResult(
                coordinate: new Coordinate($lat, $lng),
                formattedAddress: $feature['place_name'] ?? "{$lat},{$lng}",
                provider: 'mapbox',
                components: $this->extractComponents($feature['context'] ?? []),
                placeId: $feature['id'] ?? null,
            );
        });
    }

    public function distance(Coordinate $origin, Coordinate $destination): DistanceResult
    {
        $cacheKey = 'maps.mapbox.distance.' . md5($origin->toString() . '|' . $destination->toString());

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($origin, $destination) {
            $coords = "{$origin->longitude},{$origin->latitude};{$destination->longitude},{$destination->latitude}";
            $response = Http::timeout(10)
                ->get("https://api.mapbox.com/directions/v5/mapbox/driving/{$coords}", [
                    'access_token' => $this->accessToken,
                    'overview' => 'false',
                ]);

            $route = $response->json('routes.0');
            if (!$route) {
                throw MapException::apiError('mapbox', 'No route found');
            }

            return new DistanceResult(
                distanceKm: round($route['distance'] / 1000, 3),
                durationMinutes: (int) round($route['duration'] / 60),
                provider: 'mapbox',
                distanceMeters: (float) $route['distance'],
                durationSeconds: (int) $route['duration'],
            );
        });
    }

    public function matrix(Coordinate $origin, array $destinations): array
    {
        // Mapbox Matrix API يدعم حتى 25 نقطة
        if (empty($destinations)) return [];

        $coords = $origin->toString();
        foreach ($destinations as $d) {
            $coords .= ';' . $d->toString();
        }

        try {
            $response = Http::timeout(15)
                ->get("https://api.mapbox.com/directions-matrix/v1/mapbox/driving/{$coords}", [
                    'access_token' => $this->accessToken,
                    'sources' => '0',
                    'annotations' => 'distance,duration',
                ]);

            $distances = $response->json('distances.0') ?? [];
            $durations = $response->json('durations.0') ?? [];

            $results = [];
            foreach ($destinations as $i => $dest) {
                $idx = $i + 1; // 0 = origin
                $dist = $distances[$idx] ?? 0;
                $dur = $durations[$idx] ?? 0;

                $results[] = new DistanceResult(
                    distanceKm: round($dist / 1000, 3),
                    durationMinutes: (int) round($dur / 60),
                    provider: 'mapbox',
                    distanceMeters: (float) $dist,
                    durationSeconds: (int) $dur,
                );
            }
            return $results;
        } catch (\Throwable $e) {
            Log::warning('Mapbox matrix failed', ['error' => $e->getMessage()]);
            return array_map(
                fn($d) => $this->distance($origin, $d),
                $destinations,
            );
        }
    }

    public function route(Coordinate $origin, Coordinate $destination): ?RouteResult
    {
        $cacheKey = 'maps.mapbox.route.' . md5($origin->toString() . '|' . $destination->toString());

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($origin, $destination) {
            $coords = "{$origin->longitude},{$origin->latitude};{$destination->longitude},{$destination->latitude}";
            $response = Http::timeout(10)
                ->get("https://api.mapbox.com/directions/v5/mapbox/driving/{$coords}", [
                    'access_token' => $this->accessToken,
                    'geometries' => 'polyline',
                    'overview' => 'full',
                    'steps' => 'true',
                ]);

            $route = $response->json('routes.0');
            if (!$route) return null;

            $steps = collect($route['legs.0']['steps'] ?? [])
                ->map(fn($s) => new RouteStep(
                    instruction: $s['maneuver']['instruction'] ?? 'متابعة',
                    distanceMeters: (float) ($s['distance'] ?? 0),
                    durationSeconds: (int) ($s['duration'] ?? 0),
                    maneuver: $s['maneuver']['type'] ?? null,
                ))
                ->toArray();

            return new RouteResult(
                distanceKm: round($route['distance'] / 1000, 3),
                durationMinutes: (int) round($route['duration'] / 60),
                polyline: $route['geometry'] ?? '',
                provider: 'mapbox',
                steps: $steps,
                origin: $origin,
                destination: $destination,
            );
        });
    }

    public function getProviderName(): string
    {
        return 'mapbox';
    }

    private function extractComponents(array $context): array
    {
        $result = ['city' => null, 'district' => null, 'street' => null, 'country' => null];
        foreach ($context as $item) {
            $id = $item['id'] ?? '';
            if (str_starts_with($id, 'place.')) $result['city'] = $item['text'] ?? null;
            if (str_starts_with($id, 'neighborhood.')) $result['district'] = $item['text'] ?? null;
            if (str_starts_with($id, 'country.')) $result['country'] = $item['text'] ?? null;
        }
        return $result;
    }
}