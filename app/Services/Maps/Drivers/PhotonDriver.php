<?php

namespace App\Services\Maps\Drivers;

use App\Contracts\Maps\GeocodingInterface;
use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\GeocodingResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Photon — Geocoding مجاني من Komoot (يستخدم بيانات OpenStreetMap).
 * لا يحتاج مفتاح API، ولا يفرض حد 1 طلب/ثانية الصارم مثل Nominatim.
 */
class PhotonDriver implements GeocodingInterface
{
    private const CACHE_TTL_DAYS = 7;
    private const CACHE_VERSION  = 'v1';
public function __construct(
    private readonly string $baseUrl = 'https://photon.komoot.io',
    private readonly string $userAgent = 'MultiBranchPlatform/1.0 (contact@yourdomain.com)',
    private readonly string $language = 'ar',
    private readonly string $defaultCountry = 'SA',   // ← ✅ أضف هذا
) {}
public function geocode(string $address, ?string $country = null): ?GeocodingResult
{
    $address = trim($address);
    if ($address === '') return null;

    $country = strtoupper($country ?? $this->defaultCountry);

    $cacheKey = 'maps.photon.geocode.' . self::CACHE_VERSION . '.'
                . md5("{$address}|{$country}");

    // 1) الكاش
    $cached = Cache::get($cacheKey);
    if ($cached instanceof GeocodingResult) {
        return $cached;
    }

    try {
        $response = Http::withHeaders([
            'User-Agent'      => $this->userAgent,
            'Accept-Language' => 'ar,en',
            'Accept'          => 'application/json',
        ])
            ->connectTimeout(8)
            ->timeout(20)
            ->retry(2, 500, fn($e) => $e instanceof \Illuminate\Http\Client\ConnectionException, throw: false)
            ->get("{$this->baseUrl}/api", [
                'q'     => $address,
                'limit' => 5,
                // لا يوجد lang هنا
            ]);

        if (!$response->successful()) {
            Log::warning('Photon HTTP error', [
                'address' => $address,
                'status'  => $response->status(),
                'body'    => substr($response->body(), 0, 300),
            ]);
            return null;
        }

        $features = $response->json('features', []);

        if (!is_array($features) || empty($features)) {
            Log::info('Photon: no features', ['address' => $address]);
            return null;
        }

        // فلترة البلد
        $filtered = array_values(array_filter($features, function ($f) use ($country) {
            $cc = strtoupper($f['properties']['countrycode'] ?? '');
            return $cc === '' || $cc === $country;   // ← اقبل النتائج بدون countrycode أيضًا
        }));

        if (empty($filtered)) {
            Log::info('Photon: no result in target country', [
                'address' => $address,
                'country' => $country,
                'found_codes' => array_map(
                    fn($f) => $f['properties']['countrycode'] ?? null,
                    $features
                ),
            ]);
            return null;
        }

        $feature = $filtered[0];
        $props   = $feature['properties'] ?? [];
        $coords  = $feature['geometry']['coordinates'] ?? null;

        if (!is_array($coords) || count($coords) < 2) {
            Log::warning('Photon: invalid coordinates', [
                'address' => $address,
                'coords'  => $coords,
            ]);
            return null;
        }

        $result = new GeocodingResult(
            coordinate: new Coordinate((float) $coords[1], (float) $coords[0]),
            formattedAddress: $props['name'] ?? $address,
            provider: 'photon',
            components: $this->normalizeComponents($props),
            placeId: (string) ($props['osm_id'] ?? ''),
        );

        Cache::put($cacheKey, $result, now()->addDays(self::CACHE_TTL_DAYS));

        Log::info('Photon OK', [
            'address'      => $address,
            'country'      => $country,
            'country_code' => $props['countrycode'] ?? null,
            'lat'          => $coords[1],
            'lon'          => $coords[0],
        ]);

        return $result;

    } catch (\Throwable $e) {
        Log::warning('Photon geocode failed', [
            'address' => $address,
            'country' => $country,
            'error'   => $e->getMessage(),
        ]);
        return null;
    }

    // ⚠️ ضمان مطلق (لن يُنفَّذ، لكنه يُسكت PHP)
    return null;
}
   public function reverseGeocode(float $lat, float $lng, ?string $country = null): ?GeocodingResult
{
    $country = strtoupper($country ?? $this->defaultCountry);
    $cacheKey = 'maps.photon.reverse.' . self::CACHE_VERSION . '.'
                . md5("{$lat}|{$lng}|{$country}");

    $cached = Cache::get($cacheKey);
    if ($cached instanceof GeocodingResult) return $cached;

    try {
        $response = Http::withHeaders([
            'User-Agent'      => $this->userAgent,
            'Accept-Language' => 'ar,en',
            'Accept'          => 'application/json',
        ])
            ->connectTimeout(8)
            ->timeout(20)
            ->retry(2, 500, fn($e) => $e instanceof \Illuminate\Http\Client\ConnectionException, throw: false)
            ->get("{$this->baseUrl}/reverse", [
                'lat'   => $lat,
                'lon'   => $lng,
                'limit' => 1,
            ]);

        if (!$response->successful()) return null;

        $features = $response->json('features', []);
        if (empty($features)) return null;

        $props = $features[0]['properties'] ?? [];

        $result = new GeocodingResult(
            coordinate: new Coordinate($lat, $lng),
            formattedAddress: $props['name'] ?? "{$lat},{$lng}",
            provider: 'photon',
            components: $this->normalizeComponents($props),
            placeId: (string) ($props['osm_id'] ?? ''),
        );

        Cache::put($cacheKey, $result, now()->addDays(self::CACHE_TTL_DAYS));
        return $result;

    } catch (\Throwable $e) {
        Log::warning('Photon reverse failed', [
            'lat' => $lat, 'lng' => $lng,
            'error' => $e->getMessage(),
        ]);
        return null;
    }
}

    public function getProviderName(): string
    {
        return 'photon';
    }

    private function normalizeComponents(array $props): array
    {
        return [
            'city'         => $props['city'] ?? $props['county'] ?? $props['state'] ?? null,
            'district'     => $props['district'] ?? $props['locality'] ?? null,
            'street'       => $props['street'] ?? null,
            'building'     => $props['housenumber'] ?? null,
            'postal_code'  => $props['postcode'] ?? null,
            'country'      => $props['country'] ?? null,
            'country_code' => strtolower($props['countrycode'] ?? '') ?: null,
            'state'        => $props['state'] ?? null,
        ];
    }
}