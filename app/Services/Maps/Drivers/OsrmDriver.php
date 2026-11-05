<?php

namespace App\Services\Maps\Drivers;

use App\Contracts\Maps\DirectionsInterface;
use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\RouteResult;
use App\Support\Maps\DTO\RouteStep;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Routing مجاني عبر OSRM (Open Source Routing Machine).
 *
 * ملاحظات:
 *  - السيرفر العام: router.project-osrm.org (للاستخدام الخفيف فقط)
 *  - للإنتاج: self-host OSRM
 *  - لا يحتاج API key
 */
class OsrmDriver implements DirectionsInterface
{
    public function __construct(
        private readonly string $baseUrl = 'https://router.project-osrm.org',
    ) {}

    public function route(Coordinate $origin, Coordinate $destination): ?RouteResult
    {
        $cacheKey = 'maps.osrm.route.' . md5($origin->toString() . '|' . $destination->toString());

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($origin, $destination) {
            try {
                $coords = "{$origin->longitude},{$origin->latitude};{$destination->longitude},{$destination->latitude}";
                $response = Http::timeout(10)
                    ->get("{$this->baseUrl}/route/v1/driving/{$coords}", [
                        'overview' => 'full',
                        'geometries' => 'polyline',
                        'steps' => 'true',
                    ]);

                if (!$response->successful() || $response->json('code') !== 'Ok') {
                    return null;
                }

                $route = $response->json('routes.0');
                if (!$route) return null;

                $steps = collect($route['legs.0.steps'] ?? [])
                    ->map(fn($s) => new RouteStep(
                        instruction: $s['name'] ?? 'متابعة',
                        distanceMeters: (float) ($s['distance'] ?? 0),
                        durationSeconds: (int) ($s['duration'] ?? 0),
                        maneuver: $s['maneuver']['type'] ?? null,
                    ))
                    ->toArray();

                return new RouteResult(
                    distanceKm: round(($route['distance'] ?? 0) / 1000, 3),
                    durationMinutes: (int) round(($route['duration'] ?? 0) / 60),
                    polyline: $route['geometry'] ?? '',
                    provider: 'osrm',
                    steps: $steps,
                    origin: $origin,
                    destination: $destination,
                    bounds: $route['bounds'] ?? null,
                );
            } catch (\Throwable $e) {
                Log::warning('OSRM route failed', ['error' => $e->getMessage()]);
                return null;
            }
        });
    }

    public function getProviderName(): string
    {
        return 'osrm';
    }
}