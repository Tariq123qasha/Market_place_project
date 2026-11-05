<?php

namespace App\Services\Maps;

use App\Contracts\Maps\DirectionsInterface;
use App\Contracts\Maps\DistanceInterface;
use App\Contracts\Maps\GeocodingInterface;
use App\Exceptions\Maps\MapException;
use App\Services\Maps\Drivers\GoogleMapsDriver;
use App\Services\Maps\Drivers\HaversineDriver;
use App\Services\Maps\Drivers\MapboxDriver;
use App\Services\Maps\Drivers\NominatimDriver;
use App\Services\Maps\Drivers\PhotonDriver;
use App\Services\Maps\Drivers\OsrmDriver;
use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\DistanceResult;
use App\Support\Maps\DTO\GeocodingResult;
use App\Support\Maps\DTO\RouteResult;
use Illuminate\Support\Facades\Log;

/**
 * MapsManager — الواجهة الموحّدة للخرائط.
 *
 * الاستخدام:
 *   app(MapsManager::class)->distance($a, $b);
 *   app(MapsManager::class)->geocode('الرياض');
 *   app(MapsManager::class)->route($a, $b);
 *
 * المميزات:
 *   - يختار الـ driver المناسب من config
 *   - fallback تلقائي إلى Haversine عند الفشل
 *   - caching عبر drivers
 *   - logging اختياري
 */
class MapsManager
{
    private ?GeocodingInterface $geocoder = null;
    private ?DistanceInterface $distanceCalculator = null;
    private ?DirectionsInterface $router = null;

    public function __construct(
        private readonly array $config,
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // Public API
    // ═══════════════════════════════════════════════════════════════

    /**
     * حساب المسافة بين نقطتين
     */
    public function distance(Coordinate $origin, Coordinate $destination): DistanceResult
    {
        try {
            $driver = $this->getDistanceCalculator();
            $result = $driver->distance($origin, $destination);

            $this->log('distance', [
                'provider' => $driver->getProviderName(),
                'origin' => $origin->toString(),
                'destination' => $destination->toString(),
                'km' => $result->distanceKm,
            ]);

            return $result;
        } catch (\Throwable $e) {
            return $this->fallbackDistance($origin, $destination, $e);
        }
    }

    /**
     * حساب مصفوفة مسافات
     */
    public function matrix(Coordinate $origin, array $destinations): array
    {
        try {
            return $this->getDistanceCalculator()->matrix($origin, $destinations);
        } catch (\Throwable $e) {
            Log::warning('Maps matrix failed, falling back to haversine', [
                'error' => $e->getMessage(),
            ]);

            $haversine = $this->createHaversineDriver();
            return array_map(
                fn($d) => $haversine->distance($origin, $d),
                $destinations,
            );
        }
    }

    /**
     * تحويل عنوان إلى إحداثيات
     */
    public function geocode(string $address, ?string $country = null): ?GeocodingResult
    {
        try {
            return $this->getGeocoder()->geocode($address, $country);
        } catch (\Throwable $e) {
            Log::warning('Geocoding failed', [
                'address' => $address,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * تحويل إحداثيات إلى عنوان
     */
    public function reverseGeocode(float $lat, float $lng, ?string $country = null): ?GeocodingResult
{
    try {
        return $this->getGeocoder()->reverseGeocode($lat, $lng, $country);
    } catch (\Throwable $e) {
        Log::warning('Reverse geocoding failed', [
            'lat' => $lat, 'lng' => $lng,
            'error' => $e->getMessage(),
        ]);
        return null;
    }
}

    /**
     * حساب المسار الكامل
     */
    public function route(Coordinate $origin, Coordinate $destination): ?RouteResult
    {
        try {
            return $this->getRouter()->route($origin, $destination);
        } catch (\Throwable $e) {
            Log::warning('Routing failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * تفاصيل الـ provider النشط (للتشخيص)
     */
    public function info(): array
    {
        return [
            'driver' => $this->config['driver'],
            'geocoding_driver' => $this->getGeocoder()->getProviderName(),
            'distance_driver' => $this->getDistanceCalculator()->getProviderName(),
            'routing_driver' => $this->getRouter()->getProviderName(),
            'fallback_enabled' => $this->config['fallback_to_haversine'] ?? true,
        ];
    }

    // ═══════════════════════════════════════════════════════════════
    // Internal
    // ═══════════════════════════════════════════════════════════════

  private function getGeocoder(): GeocodingInterface
{
    if ($this->geocoder !== null) return $this->geocoder;

    $driver = $this->config['geocoding_driver'] ?? 'photon';  // ← غيّر الافتراضي

    return $this->geocoder = match ($driver) {
        'google'      => $this->createGoogleDriver(),
        'mapbox'      => $this->createMapboxDriver(),
        'locationiq'  => $this->createLocationIqDriver(),
        'photon'      => $this->createPhotonDriver(),   // ✅ جديد
        'nominatim', 'default' => $this->createNominatimDriver(),
        default => throw MapException::providerUnavailable($driver),
    };
}
private function createPhotonDriver(): PhotonDriver
{
    $cfg = $this->config['photon'] ?? [];

    return new PhotonDriver(
        baseUrl:        $cfg['base_url']        ?? 'https://photon.komoot.io',
        userAgent:      $cfg['user_agent']      ?? 'MultiBranchPlatform/1.0',
        language:       $cfg['language']        ?? 'ar',
        defaultCountry: $cfg['default_country'] ?? config('maps.default_country', 'SA'),
    );
}
private function getDistanceCalculator(): DistanceInterface
    {
        if ($this->distanceCalculator !== null) return $this->distanceCalculator;

        $driver = $this->config['distance_driver'] ?? 'haversine';

        return $this->distanceCalculator = match ($driver) {
            'google' => $this->createGoogleDriver(),
            'mapbox' => $this->createMapboxDriver(),
            'haversine', 'default' => $this->createHaversineDriver(),
            default => throw MapException::providerUnavailable($driver),
        };
    }

    private function getRouter(): DirectionsInterface
    {
        if ($this->router !== null) return $this->router;

        $driver = $this->config['routing_driver'] ?? 'osrm';

        return $this->router = match ($driver) {
            'google' => $this->createGoogleDriver(),
            'mapbox' => $this->createMapboxDriver(),
            'osrm', 'default' => new OsrmDriver(
                $this->config['osrm']['base_url'] ?? 'https://router.project-osrm.org',
            ),
            default => throw MapException::providerUnavailable($driver),
        };
    }

    private function createHaversineDriver(): HaversineDriver
    {
        return new HaversineDriver(
            roadFactor: (float) ($this->config['haversine']['road_factor'] ?? 1.30),
            avgSpeedKmh: (int) ($this->config['haversine']['avg_speed_kmh'] ?? 40),
        );
    }

   private function createNominatimDriver(): NominatimDriver
{
    $cfg = $this->config['nominatim'] ?? [];
    return new NominatimDriver(
        baseUrl:        $cfg['base_url']        ?? 'https://nominatim.openstreetmap.org',
        userAgent:      $cfg['user_agent']      ?? 'MultiBranchPlatform/1.0',
        defaultCountry: $cfg['default_country'] ?? config('maps.default_country', 'SA'),
        language:       $cfg['language']        ?? 'ar',
    );
}

    private function createGoogleDriver(): GoogleMapsDriver
    {
        $cfg = $this->config['google'] ?? [];
        return new GoogleMapsDriver(
            apiKey: $cfg['api_key'] ?? '',
            language: $cfg['language'] ?? 'ar',
            region: $cfg['region'] ?? 'SA',
        );
    }

    private function createMapboxDriver(): MapboxDriver
    {
        $cfg = $this->config['mapbox'] ?? [];
        return new MapboxDriver(
            accessToken: $cfg['access_token'] ?? '',
            language: $cfg['language'] ?? 'ar',
            country: $cfg['country'] ?? 'sa',
        );
    }

    private function fallbackDistance(Coordinate $origin, Coordinate $destination, \Throwable $e): DistanceResult
    {
        if (empty($this->config['fallback_to_haversine'])) {
            throw $e;
        }

        Log::warning('Maps distance driver failed, falling back to haversine', [
            'error' => $e->getMessage(),
        ]);

        return $this->createHaversineDriver()->distance($origin, $destination);
    }

    private function log(string $action, array $context): void
    {
        if (empty($this->config['log_requests'])) return;

        Log::channel($this->config['log_channel'] ?? 'stack')
            ->info("Maps: {$action}", $context);
    }
}