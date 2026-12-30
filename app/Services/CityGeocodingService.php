<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CityGeocodingService
{
    /**
     * أسماء المدن بالإنجليزية لمطابقة نتائج Nominatim.
     */
    private const CITY_ALIASES = [
        'القدس' => ['Jerusalem'],
        'نابلس' => ['Nablus'],
        'الخليل' => ['Hebron'],
        'بيت لحم' => ['Bethlehem'],
        'أريحا' => ['Jericho'],
        'طولكرم' => ['Tulkarm', 'Tulkarem'],
        'طوباس' => ['Tubas'],
        'جنين' => ['Jenin'],
        'رام الله' => ['Ramallah'],
        'غزة' => ['Gaza'],
    ];

    public function findCoordinates(string $name, string $region): ?array
    {
        $name = trim($name);
        $region = trim($region);

        if ($name === '' || $region === '') {
            return null;
        }

        $cacheKey = 'city_geocode_' . md5(
            mb_strtolower($name . '|' . $region)
        );

        $cachedResult = Cache::get($cacheKey);

        if (is_array($cachedResult)) {
            return $cachedResult;
        }

        try {
            $result = Cache::lock(
                'nominatim_global_request_lock',
                30
            )->block(35, function () use ($name, $region) {

                $lastRequest = Cache::get(
                    'nominatim_last_request_at'
                );

                if ($lastRequest !== null) {
                    $elapsed = microtime(true) - (float) $lastRequest;
                    $remaining = 1.0 - $elapsed;

                    if ($remaining > 0) {
                        usleep((int) ($remaining * 1000000));
                    }
                }

                Cache::put(
                    'nominatim_last_request_at',
                    microtime(true),
                    now()->addMinutes(5)
                );

                $baseUrl = rtrim(
                    config('services.nominatim.base_url'),
                    '/'
                );

                $response = Http::withHeaders([
                    'User-Agent' => config(
                        'services.nominatim.user_agent'
                    ),
                    'Referer' => config(
                        'services.nominatim.referer'
                    ),
                ])
                    ->acceptJson()
                    ->timeout(
                        (int) config('services.nominatim.timeout', 15)
                    )
                    ->withOptions([
                        'force_ip_resolve' => 'v4',
                    ])
                    ->get($baseUrl . '/search', [
                        'q' => $name,
                        'format' => 'jsonv2',
                        'addressdetails' => 1,
                        'limit' => 10,
                    ]);

                if (!$response->successful()) {
                    Log::warning(
                        'Nominatim returned an unsuccessful response.',
                        [
                            'status' => $response->status(),
                            'name' => $name,
                        ]
                    );

                    return null;
                }

                $results = $response->json();

                if (!is_array($results) || empty($results)) {
                    return null;
                }

                foreach ($results as $place) {
                    if (!is_array($place)) {
                        continue;
                    }

                    if (!$this->isValidCityResult($place, $name)) {
                        continue;
                    }

                    return [
                        'latitude' => (float) $place['lat'],
                        'longitude' => (float) $place['lon'],
                        'display_name' => $place['display_name'] ?? null,
                    ];
                }

                Log::warning(
                    'Nominatim did not return a verified city.',
                    [
                        'name' => $name,
                        'region' => $region,
                    ]
                );

                return null;
            });

            if (is_array($result)) {
                Cache::put(
                    $cacheKey,
                    $result,
                    now()->addDays(30)
                );
            }

            return $result;

        } catch (Throwable $exception) {
            Log::warning('City geocoding failed.', [
                'name' => $name,
                'region' => $region,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function isValidCityResult(
        array $place,
        string $requestedName
    ): bool {
        if (
            !isset($place['lat'], $place['lon']) ||
            !is_numeric($place['lat']) ||
            !is_numeric($place['lon'])
        ) {
            return false;
        }

        $latitude = (float) $place['lat'];
        $longitude = (float) $place['lon'];

        if (
            $latitude < 31.2 ||
            $latitude > 32.7 ||
            $longitude < 34.1 ||
            $longitude > 35.7
        ) {
            return false;
        }

        $addresstype = strtolower(
            $place['addresstype'] ?? ''
        );

        if (!in_array($addresstype, ['city', 'town'], true)) {
            return false;
        }

        $address = $place['address'] ?? [];

        $countryCode = strtolower(
            $address['country_code'] ?? ''
        );

        $normalizedRequestedName = $this->normalizeName(
            $requestedName
        );

        $isJerusalem = $normalizedRequestedName
            === $this->normalizeName('القدس');

        if ($isJerusalem) {
            if ($countryCode !== 'il') {
                return false;
            }
        } else {
            if ($countryCode !== 'ps') {
                return false;
            }
        }

        return $this->matchesCityName($place, $requestedName);
    }

    /**
     * مطابقة اسم المدينة بالعربية أو الإنجليزية.
     */
    private function matchesCityName(
        array $place,
        string $requestedName
    ): bool {
        $normalizedRequestedName = $this->normalizeName(
            $requestedName
        );

        $candidateNames = [$normalizedRequestedName];

        foreach (self::CITY_ALIASES as $arabicName => $aliases) {
            if (
                $this->normalizeName($arabicName)
                === $normalizedRequestedName
            ) {
                foreach ($aliases as $alias) {
                    $candidateNames[] = $this->normalizeName($alias);
                }

                break;
            }
        }

        $placeName = $place['name'] ?? '';

        $localityNames = [
            $placeName,
            $place['address']['city'] ?? '',
            $place['address']['town'] ?? '',
            $place['address']['village'] ?? '',
            $place['address']['municipality'] ?? '',
        ];

        foreach ($localityNames as $localityName) {
            if (!is_string($localityName) || trim($localityName) === '') {
                continue;
            }

            $normalizedLocality = $this->normalizeName($localityName);

            if (in_array($normalizedLocality, $candidateNames, true)) {
                return true;
            }

            $parts = preg_split('/[|,،]+/u', $normalizedLocality);

            foreach ($parts as $part) {
                $normalizedPart = $this->normalizeName($part);

                if (
                    $normalizedPart !== '' &&
                    in_array($normalizedPart, $candidateNames, true)
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));

        $name = str_replace(
            ['أ', 'إ', 'آ', 'ى', 'ـ'],
            ['ا', 'ا', 'ا', 'ي', ''],
            $name
        );

        $name = preg_replace('/\s+/u', ' ', $name);

        return trim($name);
    }
}
