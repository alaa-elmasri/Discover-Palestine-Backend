<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Content;
use App\Models\PageView;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    /**
     * Record a published page view.
     * Public endpoint. Authenticated users are linked when available.
     */
    public function track(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'visitor_id' => ['required', 'string', 'max:64'],
            'session_id' => ['required', 'string', 'max:64'],
            'page_type' => [
                'required',
                'string',
                Rule::in([
                    'city',
                    'landmark',
                    'food',
                    'clothing',
                    'handicraft',
                ]),
            ],
            'page_slug' => ['required', 'string', 'max:180'],
        ]);

        $pageId = null;

        if ($validated['page_type'] === 'city') {
            $page = City::query()
                ->where('slug', $validated['page_slug'])
                ->where('status', 'published')
                ->first();

            if (!$page) {
                return response()->json([
                    'success' => true,
                    'tracked' => false,
                    'message' => 'الصفحة غير موجودة أو غير منشورة.',
                ]);
            }

            $pageId = $page->id;
        } else {
            $page = Content::query()
                ->where('type', $validated['page_type'])
                ->where('slug', $validated['page_slug'])
                ->where('status', 'published')
                ->first();

            if (!$page) {
                return response()->json([
                    'success' => true,
                    'tracked' => false,
                    'message' => 'الصفحة غير موجودة أو غير منشورة.',
                ]);
            }

            $pageId = $page->id;
        }

        $user = $request->user('sanctum');

        PageView::create([
            'visitor_id' => $validated['visitor_id'],
            'session_id' => $validated['session_id'],
            'user_id' => $user?->id,
            'page_type' => $validated['page_type'],
            'page_id' => $pageId,
            'page_slug' => $validated['page_slug'],
            'viewed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'tracked' => true,
            'message' => 'تم تسجيل المشاهدة بنجاح.',
        ]);
    }

    /**
     * Return analytics data for administrators.
     * Default period: last 30 days.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => [
                'sometimes',
                'integer',
                Rule::in([7, 30, 90, 365]),
            ],
        ]);

        $period = (int) ($validated['period'] ?? 30);
        $startDate = now()->subDays($period - 1)->startOfDay();

        $viewsQuery = PageView::query()
            ->where('viewed_at', '>=', $startDate);

        $summary = [
            'unique_visitors' => (clone $viewsQuery)
                ->distinct('visitor_id')
                ->count('visitor_id'),

            'visits' => (clone $viewsQuery)
                ->distinct('session_id')
                ->count('session_id'),

            'page_views' => (clone $viewsQuery)->count(),

            'registered_users' => User::count(),
        ];

        $sectionLabels = [
            'city' => 'المدن الفلسطينية',
            'landmark' => 'المعالم التاريخية',
            'food' => 'الأكلات الشعبية',
            'clothing' => 'الملابس التراثية',
            'handicraft' => 'الحرف اليدوية',
        ];

        $sectionViews = (clone $viewsQuery)
            ->select('page_type', DB::raw('COUNT(*) as views'))
            ->groupBy('page_type')
            ->orderByDesc('views')
            ->get()
            ->map(function ($item) use ($sectionLabels) {
                return [
                    'type' => $item->page_type,
                    'name' => $sectionLabels[$item->page_type]
                        ?? $item->page_type,
                    'views' => (int) $item->views,
                ];
            });

        $topCities = (clone $viewsQuery)
            ->join('cities', function ($join) {
                $join->on('page_views.page_id', '=', 'cities.id')
                    ->where('page_views.page_type', '=', 'city');
            })
            ->select(
                'cities.id',
                'cities.name_ar',
                'cities.name_en',
                DB::raw('COUNT(page_views.id) as views')
            )
            ->groupBy(
                'cities.id',
                'cities.name_ar',
                'cities.name_en'
            )
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(function ($city) {
                return [
                    'id' => $city->id,
                    'name_ar' => $city->name_ar,
                    'name_en' => $city->name_en,
                    'views' => (int) $city->views,
                ];
            });

        $topLandmarks = (clone $viewsQuery)
            ->join('contents', function ($join) {
                $join->on('page_views.page_id', '=', 'contents.id')
                    ->where('page_views.page_type', '=', 'landmark')
                    ->where('contents.type', '=', 'landmark');
            })
            ->select(
                'contents.id',
                'contents.title_ar',
                'contents.title_en',
                'contents.slug',
                DB::raw('COUNT(page_views.id) as views')
            )
            ->groupBy(
                'contents.id',
                'contents.title_ar',
                'contents.title_en',
                'contents.slug'
            )
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(function ($landmark) {
                return [
                    'id' => $landmark->id,
                    'title_ar' => $landmark->title_ar,
                    'title_en' => $landmark->title_en,
                    'slug' => $landmark->slug,
                    'views' => (int) $landmark->views,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'period' => $period,
                'summary' => $summary,
                'section_views' => $sectionViews,
                'top_cities' => $topCities,
                'top_landmarks' => $topLandmarks,
            ],
        ]);
    }
}
