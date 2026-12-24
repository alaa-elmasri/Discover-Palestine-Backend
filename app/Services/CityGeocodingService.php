<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CityGeocodingService
{
    public function findCoordinates(string $name, string $region): ?array
    {
        $query = trim($name . ', ' . $region . ', Palestine');

        $cacheKey = 'city_geocode_' . md5(mb_strtolower($query));

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($query) {
            try {
                $response = Http::withHeaders([
                    'User-Agent' => 'DiscoverPalestine/1.0',
                ])
                    ->timeout(15)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $query,
                        'format' => 'jsonv2',
                        'limit' => 1,
                        'addressdetails' => 1,
                        'accept-language' => 'ar,en',
                    ]);

                if (!$response->successful()) {
                    return null;
                }

                $results = $response->json();

                if (!is_array($results) || empty($results[0])) {
                    return null;
                }

                $place = $results[0];

                if (
                    !isset($place['lat'], $place['lon']) ||
                    !is_numeric($place['lat']) ||
                    !is_numeric($place['lon'])
                ) {
                    return null;
                }

                return [
                    'latitude' => (float) $place['lat'],
                    'longitude' => (float) $place['lon'],
                    'display_name' => $place['display_name'] ?? null,
                ];
            } catch (\Throwable $exception) {
                Log::warning('City geocoding failed', [
                    'query' => $query,
                    'error' => $exception->getMessage(),
                ]);

                return null;
            }
        });
    }
}
