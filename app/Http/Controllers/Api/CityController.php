<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Services\CityGeocodingService;
use App\Services\CityTranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CityController extends Controller
{
    public function index(): JsonResponse
    {
        $cities = City::where('status', 'published')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب المدن الفلسطينية بنجاح.',
            'data' => $cities,
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $city = City::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات المدينة بنجاح.',
            'data' => $city,
        ]);
    }

    public function adminIndex(): JsonResponse
    {
        $cities = City::latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب المدن بنجاح.',
            'data' => $cities,
        ]);
    }

    public function store(
        Request $request,
        CityTranslationService $translator,
        CityGeocodingService $geocoder
    ): JsonResponse {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'region' => ['required', 'string', 'max:150'],
            'short_description' => ['required', 'string'],
            'description' => ['required', 'string'],
            'image' => ['required', 'url', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        try {
            $translations = $translator->translateCity($validated);

            $englishName = trim($translations['name_en'] ?? '');

            if ($englishName === '') {
                throw new RuntimeException(
                    'تعذرت ترجمة اسم المدينة إلى الإنجليزية.'
                );
            }

            $slug = $this->generateUniqueSlug($englishName);

            $location = $geocoder->findCoordinates(
                $validated['name_ar'],
                $validated['region']
            );

            $latitude = $location['latitude'] ?? null;
            $longitude = $location['longitude'] ?? null;

            $mapUrl = $location
                ? $this->generateMapUrl($latitude, $longitude)
                : $this->generateMapSearchUrl(
                    $validated['name_ar'],
                    $validated['region']
                );

            $city = DB::transaction(function () use (
                $validated,
                $translations,
                $slug,
                $latitude,
                $longitude,
                $mapUrl
            ) {
                return City::create(array_merge(
                    $validated,
                    $translations,
                    [
                        'slug' => $slug,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'map_url' => $mapUrl,
                    ]
                ));
            });

            return response()->json([
                'success' => true,
                'message' => 'تمت إضافة المدينة وترجمة بياناتها بنجاح.',
                'data' => $city,
            ], 201);

        } catch (RuntimeException $exception) {
            Log::warning('City creation validation failed.', [
                'name' => $validated['name_ar'],
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'city' => [$exception->getMessage()],
            ]);

        } catch (Throwable $exception) {
            Log::error('City creation failed.', [
                'name' => $validated['name_ar'],
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    public function update(
        Request $request,
        int $id,
        CityTranslationService $translator,
        CityGeocodingService $geocoder
    ): JsonResponse {
        $city = City::findOrFail($id);

        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'region' => ['required', 'string', 'max:150'],
            'short_description' => ['required', 'string'],
            'description' => ['required', 'string'],
            'image' => ['required', 'url', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        try {
            $translations = [];

            $translationFields = [
                'name_ar' => 'name_en',
                'region' => 'region_en',
                'short_description' => 'short_description_en',
                'description' => 'description_en',
            ];

            foreach ($translationFields as $arabicField => $englishField) {
                $arabicChanged =
                    $validated[$arabicField] !== $city->{$arabicField};

                // إذا لم يتغير النص العربي، لا نستدعي خدمة الترجمة.
                // نحتفظ بالترجمة الحالية إذا كانت موجودة.
                if (!$arabicChanged) {
                    $existingTranslation = $city->{$englishField};

                    if (
                        is_string($existingTranslation) &&
                        trim($existingTranslation) !== ''
                    ) {
                        $translations[$englishField] = $existingTranslation;
                    }

                    continue;
                }

                // نترجم الحقل العربي الذي تغير فقط.
                $translatedText = $translator->translate(
                    $validated[$arabicField]
                );

                if (
                    !is_string($translatedText) ||
                    trim($translatedText) === ''
                ) {
                    throw new RuntimeException(
                        'تعذرت ترجمة الحقل: ' . $arabicField
                    );
                }

                $translations[$englishField] = $translatedText;
            }

            // تحديد ما إذا كان اسم المدينة أو منطقتها قد تغير.
            $locationChanged =
                $validated['name_ar'] !== $city->name_ar ||
                $validated['region'] !== $city->region;

            // الاحتفاظ بالإحداثيات والرابط الحاليين افتراضيًا.
            $latitude = $city->latitude;
            $longitude = $city->longitude;
            $mapUrl = $city->map_url;

            // إعادة تحديد الموقع فقط عند تغيير الاسم أو المنطقة.
            if ($locationChanged) {
                $location = $geocoder->findCoordinates(
                    $validated['name_ar'],
                    $validated['region']
                );

                // إذا نجح التحديد، نعتمد الإحداثيات الجديدة.
                // إذا فشل، نحتفظ بالإحداثيات القديمة.
                if ($location) {
                    $latitude = $location['latitude'];
                    $longitude = $location['longitude'];

                    $mapUrl = $this->generateMapUrl(
                        $latitude,
                        $longitude
                    );
                } elseif (!$mapUrl) {
                    $mapUrl = $this->generateMapSearchUrl(
                        $validated['name_ar'],
                        $validated['region']
                    );
                }
            }

            DB::transaction(function () use (
                $city,
                $validated,
                $translations,
                $latitude,
                $longitude,
                $mapUrl
            ) {
                $city->update(array_merge(
                    $validated,
                    $translations,
                    [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'map_url' => $mapUrl,
                    ]
                ));
            });

            return response()->json([
                'success' => true,
                'message' => 'تم تعديل بيانات المدينة بنجاح.',
                'data' => $city->fresh(),
            ]);

        } catch (RuntimeException $exception) {
            Log::warning('City update validation failed.', [
                'city_id' => $id,
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'city' => [$exception->getMessage()],
            ]);

        } catch (Throwable $exception) {
            Log::error('City update failed.', [
                'city_id' => $id,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    public function destroy(int $id): JsonResponse
    {
        $city = City::findOrFail($id);

        $city->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف المدينة بنجاح.',
        ]);
    }

    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            throw new RuntimeException(
                'تعذر إنشاء الرابط المختصر من الاسم الإنجليزي.'
            );
        }

        $slug = $baseSlug;
        $counter = 1;

        while (City::where('slug', $slug)->exists()) {
            $counter++;
            $slug = $baseSlug . '-' . $counter;
        }

        return $slug;
    }

    private function generateMapUrl(
        float $latitude,
        float $longitude
    ): string {
        return 'https://www.google.com/maps/search/?api=1&query='
            . $latitude . ',' . $longitude;
    }

    private function generateMapSearchUrl(
        string $name,
        string $region
    ): string {
        $query = trim($name . ' ' . $region . ' Palestine');

        return 'https://www.google.com/maps/search/?api=1&query='
            . urlencode($query);
    }
}
