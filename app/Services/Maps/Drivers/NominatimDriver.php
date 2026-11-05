<?php

namespace App\Services\Maps\Drivers;

use App\Contracts\Maps\GeocodingInterface;
use App\Exceptions\Maps\GeocodingException;
use App\Support\Maps\DTO\Coordinate;
use App\Support\Maps\DTO\GeocodingResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Geocoding مجاني عبر OpenStreetMap Nominatim.
 *
 * القيود:
 *  - 1 طلب/ثانية (rate limit) — لذلك نستخدم Cache
 *  - يتطلب User-Agent واضح مع بريد تواصل
 *  - جودة أقل من Google لكن مقبولة للمدن الكبرى
 */
class NominatimDriver implements GeocodingInterface
{
    private const CACHE_TTL_DAYS = 7;
    private const CACHE_VERSION  = 'v2';   // ← لإبطال الكاش القديم الفاسد

    public function __construct(
        private readonly string $baseUrl = 'https://nominatim.openstreetmap.org',
        private readonly string $userAgent = 'MultiBranchPlatform/1.0 (contact@yourdomain.com)',
        private readonly string $defaultCountry = 'SA',
        private readonly string $language = 'ar',
    ) {}

    public function geocode(string $address, ?string $country = null): ?GeocodingResult
    {
        $address = trim($address);
        if ($address === '') return null;

        $country  = strtoupper($country ?? $this->defaultCountry);
        $cacheKey = 'maps.nominatim.geocode.' . self::CACHE_VERSION . '.' 
                    . md5("{$address}|{$country}|{$this->language}");

        // ✅ 1. اقرأ من الكاش إن وُجد
        $cached = Cache::get($cacheKey);
        if ($cached instanceof GeocodingResult) {
            return $cached;
        }

        // ✅ 2. حاول الطلب
        $result = $this->tryGeocode($address, $country);

        // ✅ 3. خزّن فقط عند النجاح (لا تخزّن null أبدًا)
        if ($result !== null) {
            Cache::put($cacheKey, $result, now()->addDays(self::CACHE_TTL_DAYS));
        }

        return $result;
    }

    public function reverseGeocode(float $lat, float $lng): ?GeocodingResult
    {
        $cacheKey = 'maps.nominatim.reverse.' . self::CACHE_VERSION . '.' 
                    . md5("{$lat}|{$lng}|{$this->language}");

        // ✅ اقرأ من الكاش
        $cached = Cache::get($cacheKey);
        if ($cached instanceof GeocodingResult) {
            return $cached;
        }

        // ✅ حاول الطلب
        $result = $this->tryReverseGeocode($lat, $lng);

        // ✅ خزّن عند النجاح فقط
        if ($result !== null) {
            Cache::put($cacheKey, $result, now()->addDays(self::CACHE_TTL_DAYS));
        }

        return $result;
    }

    public function getProviderName(): string
    {
        return 'nominatim';
    }

    // ═══════════════════════════════════════════════════════════════
    // Internal
    // ═══════════════════════════════════════════════════════════════

    private function tryGeocode(string $address, string $country): ?GeocodingResult
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->connectTimeout(8)
                ->timeout(20)
                ->retry(2, 500, function ($exception) {
                    return $exception instanceof \Illuminate\Http\Client\ConnectionException;
                }, throw: false)
                ->get("{$this->baseUrl}/search", [
                    'q'              => $address,
                    'countrycodes'   => strtolower($country),
                    'format'         => 'json',
                    'addressdetails' => 1,
                    'limit'          => 1,
                ]);

            if (!$response->successful()) {
                Log::warning('Nominatim HTTP error', [
                    'address' => $address,
                    'status'  => $response->status(),
                    'body'    => substr($response->body(), 0, 300),
                ]);
                return null;
            }

            $json = $response->json();
            if (empty($json) || !isset($json[0]['lat'], $json[0]['lon'])) {
                Log::info('Nominatim: no result', [
                    'address' => $address,
                    'country' => $country,
                ]);
                return null;
            }

            $data = $json[0];

            Log::info('Nominatim OK', [
                'address' => $address,
                'lat'     => $data['lat'],
                'lon'     => $data['lon'],
            ]);

            return new GeocodingResult(
                coordinate: new Coordinate((float) $data['lat'], (float) $data['lon']),
                formattedAddress: $data['display_name'] ?? $address,
                provider: 'nominatim',
                components: $this->normalizeComponents($data['address'] ?? []),
                placeId: (string) ($data['place_id'] ?? ''),
            );

        } catch (\Throwable $e) {
            Log::warning('Nominatim geocode failed', [
                'address' => $address,
                'country' => $country,
                'error'   => $e->getMessage(),
                'class'   => get_class($e),
            ]);
            return null;
        }
    }

    private function tryReverseGeocode(float $lat, float $lng): ?GeocodingResult
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->connectTimeout(8)
                ->timeout(20)
                ->retry(2, 500, function ($exception) {
                    return $exception instanceof \Illuminate\Http\Client\ConnectionException;
                }, throw: false)
                ->get("{$this->baseUrl}/reverse", [
                    'lat'            => $lat,
                    'lon'            => $lng,
                    'format'         => 'json',
                    'addressdetails' => 1,
                ]);

            if (!$response->successful() || !$response->json('display_name')) {
                return null;
            }

            $data = $response->json();

            return new GeocodingResult(
                coordinate: new Coordinate($lat, $lng),
                formattedAddress: $data['display_name'],
                provider: 'nominatim',
                components: $this->normalizeComponents($data['address'] ?? []),
                placeId: (string) ($data['place_id'] ?? ''),
            );

        } catch (\Throwable $e) {
            Log::warning('Nominatim reverse geocode failed', [
                'lat'   => $lat,
                'lng'   => $lng,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function headers(): array
    {
        return [
            'User-Agent'      => $this->userAgent,
            'Accept-Language' => $this->language,
            'Accept'          => 'application/json',
        ];
    }

    private function normalizeComponents(array $address): array
    {
        return [
            'city'         => $address['city'] ?? $address['town'] ?? $address['village'] ?? null,
            'district'     => $address['suburb'] ?? $address['neighbourhood'] ?? $address['quarter'] ?? null,
            'street'       => $address['road'] ?? $address['street'] ?? null,
            'building'     => $address['house_number'] ?? null,
            'postal_code'  => $address['postcode'] ?? null,
            'country'      => $address['country'] ?? null,
            'country_code' => $address['country_code'] ?? null,
            'state'        => $address['state'] ?? $address['region'] ?? null,
        ];
    }
}