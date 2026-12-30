<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CityTranslationService
{
    private const DAILY_CHARACTER_LIMIT = 5000;

    private const MAX_REQUEST_BYTES = 450;

    private const CACHE_DAYS = 30;

    /**
     * ترجمة نص مع الاستفادة من التخزين المؤقت.
     */
    public function translate(string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            throw new RuntimeException('النص المطلوب ترجمته فارغ.');
        }

        $cacheKey = 'city_translation_' . md5($text);

        $cached = Cache::get($cacheKey);

        if (
            is_string($cached) &&
            $this->isValidEnglishTranslation($cached)
        ) {
            return $cached;
        }

        if ($cached !== null) {
            Cache::forget($cacheKey);
        }

        $chunks = $this->splitText($text);
        $translatedChunks = [];

        foreach ($chunks as $chunk) {
            $translatedChunks[] = $this->translateChunk($chunk);
        }

        $translation = trim(implode('', $translatedChunks));

        if (!$this->isValidEnglishTranslation($translation)) {
            throw new RuntimeException(
                'نتيجة الترجمة غير صالحة أو لا تحتوي نصًا إنجليزيًا.'
            );
        }

        Cache::put(
            $cacheKey,
            $translation,
            now()->addDays(self::CACHE_DAYS)
        );

        return $translation;
    }

    /**
     * ترجمة جميع حقول المدينة.
     */
    public function translateCity(array $data): array
    {
        return [
            'name_en' => $this->translate($data['name_ar']),
            'region_en' => $this->translate($data['region']),
            'short_description_en' => $this->translate(
                $data['short_description']
            ),
            'description_en' => $this->translate(
                $data['description']
            ),
        ];
    }

    /**
     * التحقق من أن النص يحتوي على أحرف لاتينية
     * ولا يحتوي على أحرف عربية أو ترميز غير صالح.
     */
    private function isValidEnglishTranslation(string $text): bool
    {
        $text = trim($text);

        if ($text === '') {
            return false;
        }

        if (preg_match('//u', $text) !== 1) {
            return false;
        }

        if (preg_match('/\p{Arabic}/u', $text) === 1) {
            return false;
        }

        if (preg_match('/\p{Latin}/u', $text) !== 1) {
            return false;
        }

        return true;
    }

    /**
     * تقسيم النص إلى أجزاء لا تتجاوز الحد المسموح.
     * يتم الحفاظ على المسافات والفواصل الموجودة في النص.
     */
    private function splitText(string $text): array
    {
        $tokens = preg_split(
            '/(\s+)/u',
            $text,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        );

        if ($tokens === false) {
            throw new RuntimeException(
                'تعذر تحليل النص المطلوب ترجمته.'
            );
        }

        $chunks = [];
        $current = '';

        foreach ($tokens as $token) {
            if (strlen($token) > self::MAX_REQUEST_BYTES) {
                throw new RuntimeException(
                    'يوجد جزء أطول من الحد المسموح للترجمة.'
                );
            }

            if (strlen($current . $token) > self::MAX_REQUEST_BYTES) {
                if ($current !== '') {
                    $chunks[] = $current;
                }

                $current = $token;
            } else {
                $current .= $token;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * حجز الأحرف من الحد اليومي بطريقة آمنة.
     * يتم تمرير تاريخ الاستخدام صراحةً.
     */
    private function reserveCharacters(
        int $characters,
        string $usageDate
    ): void {
        DB::transaction(function () use ($characters, $usageDate) {
            DB::table('translation_usage')->insertOrIgnore([
                'usage_date' => $usageDate,
                'characters_used' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $usage = DB::table('translation_usage')
                ->where('usage_date', $usageDate)
                ->lockForUpdate()
                ->first();

            if (!$usage) {
                throw new RuntimeException(
                    'تعذر قراءة عداد استخدام الترجمة.'
                );
            }

            $newTotal = (int) $usage->characters_used + $characters;

            if ($newTotal > self::DAILY_CHARACTER_LIMIT) {
                throw new RuntimeException(
                    'تم بلوغ حد الترجمة المجاني اليومي. حاول غدًا.'
                );
            }

            DB::table('translation_usage')
                ->where('id', $usage->id)
                ->update([
                    'characters_used' => $newTotal,
                    'updated_at' => now(),
                ]);
        }, 3);
    }

    /**
     * استرجاع الحصة من نفس يوم الحجز.
     */
    private function releaseCharacters(
        int $characters,
        string $usageDate
    ): void {
        try {
            DB::transaction(function () use (
                $characters,
                $usageDate
            ) {
                $usage = DB::table('translation_usage')
                    ->where('usage_date', $usageDate)
                    ->lockForUpdate()
                    ->first();

                if (!$usage) {
                    Log::error(
                        'Translation usage record not found during refund.',
                        [
                            'usage_date' => $usageDate,
                            'characters' => $characters,
                        ]
                    );

                    return;
                }

                $currentUsage = (int) $usage->characters_used;

                $newTotal = max(0, $currentUsage - $characters);

                DB::table('translation_usage')
                    ->where('id', $usage->id)
                    ->update([
                        'characters_used' => $newTotal,
                        'updated_at' => now(),
                    ]);
            }, 3);

        } catch (Throwable $exception) {
            Log::error('Failed to release translation characters.', [
                'usage_date' => $usageDate,
                'characters' => $characters,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * إرسال جزء واحد إلى MyMemory.
     */
    private function translateChunk(string $text): string
    {
        $bytes = strlen($text);
        $characters = mb_strlen($text, 'UTF-8');

        if ($bytes > self::MAX_REQUEST_BYTES) {
            throw new RuntimeException(
                'حجم مقطع الترجمة يتجاوز الحد المسموح.'
            );
        }

        if ($characters <= 0) {
            throw new RuntimeException(
                'مقطع الترجمة فارغ.'
            );
        }

        // تثبيت تاريخ الحجز حتى لو انتهى الطلب في يوم آخر.
        $usageDate = now()->toDateString();

        // الحجز قبل إرسال الطلب لحماية الحد اليومي.
        $this->reserveCharacters($characters, $usageDate);

        try {
            $baseUrl = config('services.mymemory.base_url');

            if (!is_string($baseUrl) || trim($baseUrl) === '') {
                throw new RuntimeException(
                    'إعداد رابط خدمة الترجمة غير موجود.'
                );
            }

            $baseUrl = rtrim($baseUrl, '/');

            $response = Http::acceptJson()
                ->timeout(
                    (int) config('services.mymemory.timeout', 15)
                )
                ->get($baseUrl . '/get', [
                    'q' => $text,
                    'langpair' => config(
                        'services.mymemory.langpair',
                        'ar|en'
                    ),
                ]);

            if (!$response->successful()) {
                throw new RuntimeException(
                    'خدمة الترجمة غير متاحة حاليًا.'
                );
            }

            $result = $response->json();

            if (!is_array($result)) {
                throw new RuntimeException(
                    'استجابة خدمة الترجمة غير صالحة.'
                );
            }

            $translatedText =
                $result['responseData']['translatedText'] ?? '';

            if (!is_string($translatedText)) {
                throw new RuntimeException(
                    'لم تُرجع خدمة الترجمة نصًا صالحًا.'
                );
            }

            $translatedText = html_entity_decode(
                $translatedText,
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );

            $translatedText = trim($translatedText);

            if (
                (int) ($result['responseStatus'] ?? 0) !== 200 ||
                !$this->isValidEnglishTranslation($translatedText)
            ) {
                throw new RuntimeException(
                    'نتيجة الترجمة فارغة أو غير صالحة.'
                );
            }

            return $translatedText;

        } catch (Throwable $exception) {
            // الاسترجاع من تاريخ الحجز الأصلي.
            $this->releaseCharacters(
                $characters,
                $usageDate
            );

            Log::warning('City translation failed.', [
                'characters' => $characters,
                'usage_date' => $usageDate,
                'error' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                'تعذرت ترجمة النص إلى الإنجليزية. لم يتم حفظ المدينة.',
                0,
                $exception
            );
        }
    }
}
