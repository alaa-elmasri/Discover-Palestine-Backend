<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class ContentController extends Controller
{
    private function getContents(string $type, bool $admin = false): JsonResponse
    {
        $query = Content::where('type', $type)->with('city')->latest();

        if (!$admin) {
            $query->where('status', 'published');
        }

        return response()->json([
            'success' => true,
            'message' => 'تم جلب البيانات بنجاح.',
            'data' => $query->get(),
        ]);
    }

    private function commonRules(
        Request $request,
        ?Content $content = null,
        bool $imageRequired = false
    ): array {
        $slugRule = Rule::unique('contents', 'slug');

        if ($content) {
            $slugRule->ignore($content->id);
        }

        return [
            'name' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', 'alpha_dash', $slugRule],
            'shortDescription' => ['nullable', 'string'],
            'shortDescriptionEn' => ['nullable', 'string'],
            'description' => ['required', 'string'],
            'description_en' => ['nullable', 'string'],
            'image' => $imageRequired
                ? ['required', 'url', 'max:2048']
                : ['nullable', 'url', 'max:2048'],
            'imageSource' => ['nullable', 'url', 'max:2048'],
            'featured' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'required', Rule::in(['draft', 'published'])],
        ];
    }

    private function commonMessages(): array
    {
        return [
            'name.required' => 'الاسم العربي مطلوب.',
            'name.max' => 'الاسم العربي يجب ألا يتجاوز 200 حرف.',
            'name_en.max' => 'الاسم الإنجليزي يجب ألا يتجاوز 200 حرف.',
            'slug.required' => 'الرابط المختصر مطلوب.',
            'slug.max' => 'الرابط المختصر يجب ألا يتجاوز 200 حرف.',
            'slug.unique' => 'هذا الرابط المختصر مستخدم بالفعل.',
            'slug.alpha_dash' => 'الرابط المختصر يجب أن يحتوي على أحرف وأرقام وشرطات فقط.',
            'description.required' => 'الوصف الكامل مطلوب.',
            'image.required' => 'رابط الصورة مطلوب.',
            'image.url' => 'رابط الصورة غير صالح.',
            'imageSource.url' => 'رابط مصدر الصورة غير صالح.',
            'status.in' => 'حالة النشر غير صحيحة.',
        ];
    }

    private function resolveEnglishName(array $validated, ?Content $content = null): string
    {
        if (!empty($validated['name_en'])) {
            return trim($validated['name_en']);
        }

        if ($content && !empty($content->title_en)) {
            return $content->title_en;
        }

        return ucwords(str_replace('-', ' ', $validated['slug']));
    }

    /*
    |--------------------------------------------------------------------------
    | Translation Helpers
    |--------------------------------------------------------------------------
    */

    private function splitTranslationText(string $text, int $maxLength = 450): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        if (!$words) {
            return [];
        }

        $chunks = [];
        $currentChunk = '';

        foreach ($words as $word) {
            $candidate = $currentChunk === '' ? $word : $currentChunk . ' ' . $word;

            if (mb_strlen($candidate, 'UTF-8') > $maxLength && $currentChunk !== '') {
                $chunks[] = $currentChunk;
                $currentChunk = $word;
            } else {
                $currentChunk = $candidate;
            }
        }

        if ($currentChunk !== '') {
            $chunks[] = $currentChunk;
        }

        return $chunks;
    }

    /**
     * ترجمة العربية إلى الإنجليزية.
     * تُستخدم للأكلات وباقي الحقول التي لم يتغير اتجاه ترجمتها.
     */
    private function translateArabicToEnglish(?string $text): ?string
    {
        return $this->translateText($text, 'ar|en');
    }

    /**
     * ترجمة الإنجليزية إلى العربية.
     * تُستخدم لنصوص المعالم التاريخية.
     */
    private function translateEnglishToArabic(?string $text): ?string
    {
        return $this->translateText($text, 'en|ar');
    }

    private function translateText(?string $text, string $languagePair): ?string
    {
        $text = trim((string) $text);

        if ($text === '') {
            return '';
        }

        $chunks = $this->splitTranslationText($text);
        $translatedChunks = [];

        try {
            foreach ($chunks as $chunk) {
                $response = Http::timeout(15)
                    ->retry(1, 300)
                    ->get('https://api.mymemory.translated.net/get', [
                        'q' => $chunk,
                        'langpair' => $languagePair,
                    ]);

                if (!$response->successful()) {
                    return null;
                }

                $translatedText = $response->json('responseData.translatedText');

                if (!is_string($translatedText) || trim($translatedText) === '') {
                    return null;
                }

                $translatedChunks[] = html_entity_decode(
                    $translatedText,
                    ENT_QUOTES | ENT_HTML5,
                    'UTF-8'
                );
            }

            return implode(' ', $translatedChunks);
        } catch (\Throwable $exception) {
            report($exception);
            return null;
        }
    }

    /**
     * ترجمة العربية إلى الإنجليزية مع الاحتفاظ بالترجمة السابقة
     * إذا لم يتغير النص أو تعذرت خدمة الترجمة.
     */
    private function translateField(
        string $source,
        ?string $oldSource,
        ?string $oldTranslation
    ): ?string {
        $source = trim($source);

        if ($source === '') {
            return '';
        }

        if (
            $oldSource !== null
            && trim($oldSource) === $source
            && !empty($oldTranslation)
        ) {
            return $oldTranslation;
        }

        $translated = $this->translateArabicToEnglish($source);

        if ($translated !== null && trim($translated) !== '') {
            return $translated;
        }

        return $oldTranslation;
    }

    /*
    |--------------------------------------------------------------------------
    | Food Translation - Arabic to English
    |--------------------------------------------------------------------------
    */

    private function translateFoodFields(
        array &$extraData,
        array $validated,
        ?Content $content = null
    ): void {
        $oldExtraData = $content?->extra_data ?? [];

        if (!is_array($oldExtraData)) {
            $oldExtraData = [];
        }

        $description = trim($validated['description'] ?? '');

        $translatedDescription = $this->translateField(
            $description,
            $content?->description,
            $oldExtraData['description_en'] ?? null
        );

        if ($translatedDescription !== null) {
            $extraData['description_en'] = $translatedDescription;
        }

        if (array_key_exists('shortDescription', $validated)) {
            $shortDescription = trim($validated['shortDescription'] ?? '');

            $translatedShortDescription = $this->translateField(
                $shortDescription,
                $content?->short_description,
                $oldExtraData['short_description_en'] ?? null
            );

            if ($translatedShortDescription !== null) {
                $extraData['short_description_en'] = $translatedShortDescription;
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Landmark Translation - English to Arabic
    |--------------------------------------------------------------------------
    */

    private function translateLandmarkFields(
        array &$extraData,
        array $validated,
        ?Content $content,
        string &$englishTitle,
        string $cityName,
        string $cityEnglishName,
        string &$arabicDescription,
        string &$arabicShortDescription
    ): void {
        $oldExtraData = $content?->extra_data ?? [];

        if (!is_array($oldExtraData)) {
            $oldExtraData = [];
        }

        // الاسم الإنجليزي اليدوي يبقى كما أدخله المستخدم.
        $englishTitle = !empty($validated['name_en'])
            ? trim($validated['name_en'])
            : ($content?->title_en ?: $this->resolveEnglishName($validated, $content));

        /*
         * الوصف الكامل:
         * الإنجليزية هي المصدر الأساسي.
         */
        $englishDescription = trim(
            $validated['description_en']
            ?? $oldExtraData['description_en']
            ?? ''
        );

        if ($englishDescription !== '') {
            $extraData['description_en'] = $englishDescription;

            $translatedDescription = $this->translateEnglishToArabic(
                $englishDescription
            );

            if ($translatedDescription !== null && trim($translatedDescription) !== '') {
                $arabicDescription = $translatedDescription;
            } else {
                // لا نفقد النص العربي السابق عند تعطل خدمة الترجمة.
                $arabicDescription = $content?->description
                    ?: ($validated['description'] ?? '');
            }
        } else {
            // إذا لم يصل نص إنجليزي، لا نخترع نصًا ولا نمسح القديم.
            $arabicDescription = $validated['description']
                ?? ($content?->description ?? '');
        }

        /*
         * النبذة المختصرة:
         * الإنجليزية هي المصدر الأساسي أيضًا.
         */
        $englishShortDescription = trim(
            $validated['shortDescriptionEn']
            ?? $oldExtraData['short_description_en']
            ?? ''
        );

        if ($englishShortDescription !== '') {
            $extraData['short_description_en'] = $englishShortDescription;

            $translatedShortDescription = $this->translateEnglishToArabic(
                $englishShortDescription
            );

            if (
                $translatedShortDescription !== null
                && trim($translatedShortDescription) !== ''
            ) {
                $arabicShortDescription = $translatedShortDescription;
            } else {
                $arabicShortDescription = $content?->short_description
                    ?: ($validated['shortDescription'] ?? '');
            }
        } else {
            $arabicShortDescription = $validated['shortDescription']
                ?? ($content?->short_description ?? '');
        }

        /*
         * التصنيف والمدينة:
         * نحافظ على آلية الترجمة السابقة لهذين الحقلين.
         */
        $category = trim($validated['category'] ?? '');

        $translatedCategory = $this->translateField(
            $category,
            $oldExtraData['category'] ?? null,
            $oldExtraData['category_en'] ?? null
        );

        if ($translatedCategory !== null) {
            $extraData['category_en'] = $translatedCategory;
        }

        if ($cityName === '') {
            $extraData['city_name_en'] = '';
        } elseif ($cityEnglishName !== '') {
            $extraData['city_name_en'] = $cityEnglishName;
        } else {
            $translatedCity = $this->translateField(
                $cityName,
                $oldExtraData['city_name'] ?? null,
                $oldExtraData['city_name_en'] ?? null
            );

            if ($translatedCity !== null) {
                $extraData['city_name_en'] = $translatedCity;
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Save Content
    |--------------------------------------------------------------------------
    */

    private function saveContent(
        Request $request,
        string $type,
        ?Content $content,
        array $extraRules = [],
        array $extraDataKeys = [],
        bool $imageRequired = false,
        bool $cityRequired = false
    ): JsonResponse {
        $rules = array_merge(
            $this->commonRules($request, $content, $imageRequired),
            $extraRules
        );

        $validated = $request->validate($rules, $this->commonMessages());

        $extraData = $content?->extra_data ?? [];

        if (!is_array($extraData)) {
            $extraData = [];
        }

        foreach ($extraDataKeys as $key) {
            if (array_key_exists($key, $validated)) {
                $extraData[$key] = $validated[$key] ?? '';
            }
        }

        if (array_key_exists('featured', $validated)) {
            $extraData['featured'] = (bool) $validated['featured'];
        } elseif (!$content) {
            $extraData['featured'] = false;
        }

        $cityId = $content?->city_id;
        $cityName = '';
        $cityEnglishName = '';

        if ($type === 'landmark') {
            $cityName = trim((string) ($validated['city_name'] ?? ''));
        }

        if (array_key_exists('city_name', $validated)) {
            $cityName = trim((string) ($validated['city_name'] ?? ''));

            if ($cityName === '') {
                $cityId = null;
                $extraData['city_name'] = '';
            } else {
                $city = City::where('name_ar', $cityName)
                    ->orWhere('name_en', $cityName)
                    ->first();

                $cityId = $city?->id;

                $extraData['city_name'] = $city
                    ? $city->name_ar
                    : $cityName;

                if ($city && !empty($city->name_en)) {
                    $cityEnglishName = $city->name_en;
                }
            }
        }

        if ($cityRequired && empty($validated['city_name'])) {
            return response()->json([
                'success' => false,
                'message' => 'اسم المدينة مطلوب.',
            ], 422);
        }

        // الاحتفاظ بالصورة السابقة إذا لم يتم إرسال صورة جديدة.
        $image = $content?->image ?? '';

        if (
            array_key_exists('image', $validated)
            && !empty($validated['image'])
        ) {
            $image = $validated['image'];
        }

        $englishTitle = $this->resolveEnglishName($validated, $content);

        $descriptionToSave = $validated['description'];

        $shortDescriptionToSave = array_key_exists('shortDescription', $validated)
            ? ($validated['shortDescription'] ?? '')
            : ($content?->short_description ?? '');

        if ($type === 'food') {
            $this->translateFoodFields($extraData, $validated, $content);
        }

        if ($type === 'landmark') {
            $this->translateLandmarkFields(
                $extraData,
                $validated,
                $content,
                $englishTitle,
                $cityName,
                $cityEnglishName,
                $descriptionToSave,
                $shortDescriptionToSave
            );
        }

        $data = [
            'type' => $type,
            'title_ar' => $validated['name'],
            'title_en' => $englishTitle,
            'slug' => $validated['slug'],
            'city_id' => $cityId,
            'short_description' => $shortDescriptionToSave,
            'description' => $descriptionToSave,
            'image' => $image,
            'extra_data' => $extraData,
            'status' => $validated['status']
                ?? ($content?->status ?? 'published'),
        ];

        if ($content) {
            $content->update($data);
            $savedContent = $content->fresh()->load('city');

            $message = 'تم تعديل البيانات بنجاح.';
            $statusCode = 200;
        } else {
            $savedContent = Content::create($data)->load('city');

            $message = 'تمت إضافة البيانات بنجاح.';
            $statusCode = 201;
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $savedContent,
        ], $statusCode);
    }

    private function deleteContent(string $type, int $id): JsonResponse
    {
        $content = Content::where('type', $type)->findOrFail($id);
        $content->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف البيانات بنجاح.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Foods
    |--------------------------------------------------------------------------
    */

    public function foods(): JsonResponse
    {
        return $this->getContents('food');
    }

    public function adminFoods(): JsonResponse
    {
        return $this->getContents('food', true);
    }

    public function storeFood(Request $request): JsonResponse
    {
        return $this->saveContent(
            $request,
            'food',
            null,
            [
                'category' => ['required', 'string', 'max:255'],
                'region' => ['required', 'string', 'max:255'],
            ],
            ['category', 'region', 'imageSource'],
            true
        );
    }

    public function updateFood(Request $request, int $id): JsonResponse
    {
        $food = Content::where('type', 'food')->findOrFail($id);

        return $this->saveContent(
            $request,
            'food',
            $food,
            [
                'category' => ['required', 'string', 'max:255'],
                'region' => ['required', 'string', 'max:255'],
            ],
            ['category', 'region', 'imageSource']
        );
    }

    public function deleteFood(int $id): JsonResponse
    {
        return $this->deleteContent('food', $id);
    }

    /*
    |--------------------------------------------------------------------------
    | Landmarks
    |--------------------------------------------------------------------------
    */

    public function landmarks(): JsonResponse
    {
        return $this->getContents('landmark');
    }

    public function adminLandmarks(): JsonResponse
    {
        return $this->getContents('landmark', true);
    }

    public function storeLandmark(Request $request): JsonResponse
    {
        return $this->saveContent(
            $request,
            'landmark',
            null,
            [
                'city_name' => ['nullable', 'string', 'max:255'],
                'category' => ['required', 'string', 'max:255'],
                'imageCredit' => ['nullable', 'string', 'max:255'],
                'imageLicense' => ['nullable', 'string', 'max:255'],
                'imageSource' => ['nullable', 'url', 'max:2048'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            ],
            [
                'city_name',
                'category',
                'imageCredit',
                'imageLicense',
                'imageSource',
                'latitude',
                'longitude',
            ],
            true
        );
    }

    public function updateLandmark(Request $request, int $id): JsonResponse
    {
        $landmark = Content::where('type', 'landmark')->findOrFail($id);

        return $this->saveContent(
            $request,
            'landmark',
            $landmark,
            [
                'city_name' => ['nullable', 'string', 'max:255'],
                'category' => ['required', 'string', 'max:255'],
                'imageCredit' => ['nullable', 'string', 'max:255'],
                'imageLicense' => ['nullable', 'string', 'max:255'],
                'imageSource' => ['nullable', 'url', 'max:2048'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            ],
            [
                'city_name',
                'category',
                'imageCredit',
                'imageLicense',
                'imageSource',
                'latitude',
                'longitude',
            ]
        );
    }

    public function deleteLandmark(int $id): JsonResponse
    {
        return $this->deleteContent('landmark', $id);
    }

    /*
    |--------------------------------------------------------------------------
    | Clothing
    |--------------------------------------------------------------------------
    */

    public function clothing(): JsonResponse
    {
        return $this->getContents('clothing');
    }

    public function adminClothing(): JsonResponse
    {
        return $this->getContents('clothing', true);
    }

    public function storeClothing(Request $request): JsonResponse
    {
        return $this->saveContent(
            $request,
            'clothing',
            null,
            [
                'category' => ['required', 'string', 'max:255'],
                'region' => ['required', 'string', 'max:255'],
            ],
            ['category', 'region', 'imageSource']
        );
    }

    public function updateClothing(Request $request, int $id): JsonResponse
    {
        $clothing = Content::where('type', 'clothing')->findOrFail($id);

        return $this->saveContent(
            $request,
            'clothing',
            $clothing,
            [
                'category' => ['required', 'string', 'max:255'],
                'region' => ['required', 'string', 'max:255'],
            ],
            ['category', 'region', 'imageSource']
        );
    }

    public function deleteClothing(int $id): JsonResponse
    {
        return $this->deleteContent('clothing', $id);
    }

    /*
    |--------------------------------------------------------------------------
    | Handicrafts
    |--------------------------------------------------------------------------
    */

    public function handicrafts(): JsonResponse
    {
        return $this->getContents('handicraft');
    }

    public function adminHandicrafts(): JsonResponse
    {
        return $this->getContents('handicraft', true);
    }

    public function storeHandicraft(Request $request): JsonResponse
    {
        return $this->saveContent(
            $request,
            'handicraft',
            null,
            [
                'category' => ['required', 'string', 'max:255'],
                'region' => ['required', 'string', 'max:255'],
            ],
            ['category', 'region']
        );
    }

    public function updateHandicraft(Request $request, int $id): JsonResponse
    {
        $handicraft = Content::where('type', 'handicraft')->findOrFail($id);

        return $this->saveContent(
            $request,
            'handicraft',
            $handicraft,
            [
                'category' => ['required', 'string', 'max:255'],
                'region' => ['required', 'string', 'max:255'],
            ],
            ['category', 'region']
        );
    }

    public function deleteHandicraft(int $id): JsonResponse
    {
        return $this->deleteContent('handicraft', $id);
    }
}
