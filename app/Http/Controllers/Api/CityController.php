<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CityController extends Controller
{
    /**
     * عرض المدن المنشورة للزوار.
     */
    public function index(): JsonResponse
    {
        $cities = City::where('status', 'published')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب المدن الفلسطينية بنجاح.',
            'data' => $cities,
        ], 200);
    }

    /**
     * عرض تفاصيل مدينة منشورة باستخدام الرابط المختصر.
     */
    public function show(string $slug): JsonResponse
    {
        $city = City::where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (!$city) {
            return response()->json([
                'success' => false,
                'message' => 'المدينة غير موجودة.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات المدينة بنجاح.',
            'data' => $city,
        ], 200);
    }

    /**
     * عرض جميع المدن للمدير، بما فيها المسودات.
     */
    public function adminIndex(): JsonResponse
    {
        $cities = City::latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب المدن بنجاح.',
            'data' => $cities,
        ], 200);
    }

    /**
     * إضافة مدينة جديدة.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', 'alpha_dash', 'unique:cities,slug'],
            'region' => ['required', 'string', 'max:150'],
            'short_description' => ['required', 'string'],
            'description' => ['required', 'string'],
            'image' => ['required', 'url', 'max:5000'],
            'map_url' => ['required', 'url', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'name_ar.required' => 'اسم المدينة بالعربية مطلوب.',
            'name_en.required' => 'اسم المدينة بالإنجليزية مطلوب.',
            'slug.required' => 'الرابط المختصر مطلوب.',
            'slug.unique' => 'هذا الرابط المختصر مستخدم لمدينة أخرى.',
            'slug.alpha_dash' => 'الرابط المختصر يجب أن يحتوي على حروف وأرقام وشرطات فقط.',
            'region.required' => 'المنطقة مطلوبة.',
            'short_description.required' => 'الوصف المختصر مطلوب.',
            'description.required' => 'الوصف الكامل مطلوب.',
            'image.required' => 'رابط الصورة مطلوب.',
            'image.url' => 'رابط الصورة غير صالح.',
            'map_url.required' => 'رابط الخريطة مطلوب.',
            'map_url.url' => 'رابط الخريطة غير صالح.',
            'status.required' => 'حالة النشر مطلوبة.',
        ]);

        $city = City::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'تمت إضافة المدينة بنجاح.',
            'data' => $city,
        ], 201);
    }

    /**
     * تعديل بيانات مدينة.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $city = City::findOrFail($id);

        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:180',
                'alpha_dash',
                Rule::unique('cities', 'slug')->ignore($city->id),
            ],
            'region' => ['required', 'string', 'max:150'],
            'short_description' => ['required', 'string'],
            'description' => ['required', 'string'],
            'image' => ['required', 'url', 'max:5000'],
            'map_url' => ['required', 'url', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'name_ar.required' => 'اسم المدينة بالعربية مطلوب.',
            'name_en.required' => 'اسم المدينة بالإنجليزية مطلوب.',
            'slug.required' => 'الرابط المختصر مطلوب.',
            'slug.unique' => 'هذا الرابط المختصر مستخدم لمدينة أخرى.',
            'slug.alpha_dash' => 'الرابط المختصر يجب أن يحتوي على حروف وأرقام وشرطات فقط.',
            'region.required' => 'المنطقة مطلوبة.',
            'short_description.required' => 'الوصف المختصر مطلوب.',
            'description.required' => 'الوصف الكامل مطلوب.',
            'image.required' => 'رابط الصورة مطلوب.',
            'image.url' => 'رابط الصورة غير صالح.',
            'map_url.required' => 'رابط الخريطة مطلوب.',
            'map_url.url' => 'رابط الخريطة غير صالح.',
            'status.required' => 'حالة النشر مطلوبة.',
        ]);

        $city->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'تم تعديل بيانات المدينة بنجاح.',
            'data' => $city->fresh(),
        ], 200);
    }

    /**
     * حذف مدينة.
     */
    public function destroy(int $id): JsonResponse
    {
        $city = City::findOrFail($id);
        $city->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف المدينة بنجاح.',
        ], 200);
    }
}
