<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Maps\MapsManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GeocodingController extends Controller
{
    public function __construct(
        protected MapsManager $maps
    ) {}

public function geocode(Request $request): JsonResponse
{
    $validated = $request->validate([
        'address' => ['required', 'string', 'max:500'],
        'country' => ['nullable', 'string', 'size:2'],
    ]);

    try {
        $result = $this->maps->geocode(
            $validated['address'],
            $validated['country'] ?? config('maps.default_country', 'SA'),
        );

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على العنوان المحدد',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $result->toArray(),
        ]);
    } catch (\Throwable $e) {
        Log::warning('Geocoding API failed', [
            'address' => $validated['address'] ?? null,
            'error'   => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'فشل جلب الإحداثيات. حاول مرة أخرى.',
        ], 500);
    }
}

public function reverse(Request $request): JsonResponse
{
    $validated = $request->validate([
        'lat'     => ['required', 'numeric', 'between:-90,90'],
        'lng'     => ['required', 'numeric', 'between:-180,180'],
        'country' => ['nullable', 'string', 'size:2'],
    ]);

    try {
        $result = $this->maps->reverseGeocode(
            (float) $validated['lat'],
            (float) $validated['lng'],
            $validated['country'] ?? null,
        );

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'لم يتم العثور على عنوان لهذا الموقع',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $result->toArray(),
        ]);
    } catch (\Throwable $e) {
        Log::warning('Reverse Geocoding API failed', [
            'lat'   => $validated['lat'] ?? null,
            'lng'   => $validated['lng'] ?? null,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'فشل جلب العنوان. حاول مرة أخرى.',
        ], 500);
    }
}
}