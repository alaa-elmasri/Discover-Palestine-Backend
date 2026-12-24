<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | User Favorites
    |--------------------------------------------------------------------------
    */

    /**
     * عرض قائمة المفضلة للمستخدم الحالي.
     */
    public function index(Request $request): JsonResponse
    {
        $favorites = Favorite::where('user_id', $request->user()->id)
            ->with([
                'content' => function ($query) {
                    $query->where('status', 'published');
                },
                'content.city',
            ])
            ->latest()
            ->get()
            ->filter(fn ($favorite) => $favorite->content !== null)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب قائمة المفضلة بنجاح.',
            'data' => $favorites,
        ]);
    }

    /**
     * إضافة محتوى إلى المفضلة.
     */
    public function store(Request $request, int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $favorite = Favorite::firstOrCreate([
            'user_id' => $request->user()->id,
            'content_id' => $content->id,
        ]);

        $favorite->load('content');

        return response()->json([
            'success' => true,
            'message' => $favorite->wasRecentlyCreated
                ? 'تمت إضافة المحتوى إلى المفضلة بنجاح.'
                : 'هذا المحتوى موجود بالفعل في المفضلة.',
            'data' => $favorite,
        ], $favorite->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * إزالة محتوى من المفضلة.
     */
    public function destroy(Request $request, int $contentId): JsonResponse
    {
        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('content_id', $contentId)
            ->firstOrFail();

        $favorite->delete();

        return response()->json([
            'success' => true,
            'message' => 'تمت إزالة المحتوى من المفضلة بنجاح.',
        ]);
    }

    /**
     * التحقق من وجود محتوى في مفضلة المستخدم.
     */
    public function check(Request $request, int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $isFavorite = Favorite::where('user_id', $request->user()->id)
            ->where('content_id', $content->id)
            ->exists();

        return response()->json([
            'success' => true,
            'data' => [
                'content_id' => $content->id,
                'is_favorite' => $isFavorite,
            ],
        ]);
    }
}
