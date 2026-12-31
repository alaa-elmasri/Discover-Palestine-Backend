<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\RatingController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Middleware\EnsureAdmin;

/*
|--------------------------------------------------------------------------
| Public API Routes
|--------------------------------------------------------------------------
*/

// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Public Content Routes
|--------------------------------------------------------------------------
*/

Route::get('/cities', [CityController::class, 'index']);
Route::get('/cities/{slug}', [CityController::class, 'show']);
Route::get('/foods', [ContentController::class, 'foods']);
Route::get('/landmarks', [ContentController::class, 'landmarks']);
Route::get('/clothing', [ContentController::class, 'clothing']);
Route::get('/handicrafts', [ContentController::class, 'handicrafts']);

// Public comments and ratings
Route::get('/contents/{contentId}/comments', [CommentController::class, 'index']);
Route::get('/contents/{contentId}/ratings', [RatingController::class, 'index']);

// Analytics tracking (public, supports authenticated visitors too)
Route::post('/analytics/track', [AnalyticsController::class, 'track']);

/*
|--------------------------------------------------------------------------
| Protected API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Comments
    Route::post('/contents/{contentId}/comments', [CommentController::class, 'store']);
    Route::put('/comments/{id}', [CommentController::class, 'update']);
    Route::delete('/comments/{id}', [CommentController::class, 'destroy']);

    // Ratings
    Route::post('/contents/{contentId}/ratings', [RatingController::class, 'store']);
    Route::get('/contents/{contentId}/my-rating', [RatingController::class, 'myRating']);
    Route::delete('/contents/{contentId}/ratings', [RatingController::class, 'destroy']);

    // Favorites
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/contents/{contentId}/favorite', [FavoriteController::class, 'store']);
    Route::delete('/contents/{contentId}/favorite', [FavoriteController::class, 'destroy']);
    Route::get('/contents/{contentId}/favorite/check', [FavoriteController::class, 'check']);

    /*
    |--------------------------------------------------------------------------
    | Admin Only Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware(EnsureAdmin::class)->group(function () {

        // User Management
        Route::get('/admin/users', [UserController::class, 'index']);
        Route::get('/admin/users/{id}', [UserController::class, 'show']);
        Route::put('/admin/users/{id}', [UserController::class, 'update']);
        Route::delete('/admin/users/{id}', [UserController::class, 'destroy']);

        // Analytics
        Route::get('/admin/analytics', [AnalyticsController::class, 'index']);

        // Cities Management
        Route::get('/admin/cities', [CityController::class, 'adminIndex']);
        Route::post('/admin/cities', [CityController::class, 'store']);
        Route::put('/admin/cities/{id}', [CityController::class, 'update']);
        Route::delete('/admin/cities/{id}', [CityController::class, 'destroy']);

        // Foods Management
        Route::get('/admin/foods', [ContentController::class, 'adminFoods']);
        Route::post('/foods', [ContentController::class, 'storeFood']);
        Route::put('/foods/{id}', [ContentController::class, 'updateFood']);
        Route::delete('/foods/{id}', [ContentController::class, 'deleteFood']);

        // Landmarks Management
        Route::get('/admin/landmarks', [ContentController::class, 'adminLandmarks']);
        Route::post('/landmarks', [ContentController::class, 'storeLandmark']);
        Route::put('/landmarks/{id}', [ContentController::class, 'updateLandmark']);
        Route::delete('/landmarks/{id}', [ContentController::class, 'deleteLandmark']);

        // Traditional Clothing Management
        Route::get('/admin/clothing', [ContentController::class, 'adminClothing']);
        Route::post('/clothing', [ContentController::class, 'storeClothing']);
        Route::put('/clothing/{id}', [ContentController::class, 'updateClothing']);
        Route::delete('/clothing/{id}', [ContentController::class, 'deleteClothing']);

        // Handicrafts Management
        Route::get('/admin/handicrafts', [ContentController::class, 'adminHandicrafts']);
        Route::post('/handicrafts', [ContentController::class, 'storeHandicraft']);
        Route::put('/handicrafts/{id}', [ContentController::class, 'updateHandicraft']);
        Route::delete('/handicrafts/{id}', [ContentController::class, 'deleteHandicraft']);

        // Comments Management
        Route::get('/admin/comments', [CommentController::class, 'adminIndex']);
        Route::patch('/admin/comments/{id}/status', [CommentController::class, 'updateStatus']);
    });
});
