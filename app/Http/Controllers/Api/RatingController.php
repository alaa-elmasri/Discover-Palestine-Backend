<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Rating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Public Ratings
    |--------------------------------------------------------------------------
    */

    /**
     * عرض متوسط التقييم وعدد التقييمات لمحتوى معين.
     */
    public function index(int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $ratings = Rating::where('content_id', $content->id);

        return response()->json([
            'success' => true,
            'message' => 'تم جلب التقييمات بنجاح.',
            'data' => [
                'content_id' => $content->id,
                'average_rating' => round(
                    (float) $ratings->avg('rating'),
                    2
                ),
                'ratings_count' => $ratings->count(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | User Ratings
    |--------------------------------------------------------------------------
    */

    /**
     * إضافة تقييم أو تحديث التقييم السابق للمستخدم.
     */
    public function store(Request $request, int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $validated = $request->validate([
            'rating' => [
                'required',
                'integer',
                'between:1,5',
            ],
        ], [
            'rating.required' => 'قيمة التقييم مطلوبة.',
            'rating.integer' => 'يجب أن يكون التقييم رقمًا صحيحًا.',
            'rating.between' => 'يجب أن يكون التقييم بين 1 و5.',
        ]);

        $rating = Rating::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'content_id' => $content->id,
            ],
            [
                'rating' => $validated['rating'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ تقييمك بنجاح.',
            'data' => $rating,
        ]);
    }

    /**
     * عرض تقييم المستخدم الحالي لمحتوى معين.
     */
    public function myRating(Request $request, int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $rating = Rating::where('user_id', $request->user()->id)
            ->where('content_id', $content->id)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب تقييمك بنجاح.',
            'data' => $rating,
        ]);
    }

    /**
     * حذف تقييم المستخدم الحالي.
     */
    public function destroy(Request $request, int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $rating = Rating::where('user_id', $request->user()->id)
            ->where('content_id', $content->id)
            ->firstOrFail();

        $rating->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف تقييمك بنجاح.',
        ]);
    }
}
