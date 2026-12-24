<?php

use App\Http\Controllers\Api\V1\AdController;
use App\Http\Controllers\Api\V1\Admin\AdSettingsController;
use App\Http\Controllers\Api\V1\Admin\VideoModerationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\SocialController;
use App\Http\Controllers\Api\V1\VideoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public Authentication Routes
    Route::post('/register', [AuthController::class, 'register'])->name('api.v1.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.v1.login');

    // Public Categories Route
    Route::get('/categories', [CategoryController::class, 'index'])->name('api.v1.categories.index');

    // Public AdMob Configuration & Telemetry Routes
    Route::get('/ads/config', [AdController::class, 'config'])->name('api.v1.ads.config');
    Route::post('/ads/events', [AdController::class, 'recordEvent'])->name('api.v1.ads.events');

    // Public Video & Creator Profile Routes
    Route::get('/videos', [VideoController::class, 'index'])->name('api.v1.videos.index');
    Route::get('/videos/{video}/comments', [SocialController::class, 'comments'])
        ->whereUuid('video')
        ->name('api.v1.videos.comments.index');
    Route::get('/users/{user}/profile', [SocialController::class, 'publicProfile'])
        ->whereUuid('user')
        ->name('api.v1.users.profile');
    Route::get('/users/{user}/followers', [SocialController::class, 'followers'])
        ->whereUuid('user')
        ->name('api.v1.users.followers');
    Route::get('/users/{user}/following', [SocialController::class, 'following'])
        ->whereUuid('user')
        ->name('api.v1.users.following');

    // Protected Routes (Sanctum)
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('api.v1.me');

        // Video Upload & Creator Management Routes
        Route::get('/my-videos', [VideoController::class, 'myVideos'])->name('api.v1.videos.mine');
        Route::get('/saved-videos', [SocialController::class, 'savedVideos'])->name('api.v1.videos.saved');
        Route::get('/following-feed', [SocialController::class, 'followingFeed'])->name('api.v1.videos.following');
        Route::post('/videos/upload-url', [VideoController::class, 'uploadUrl'])->name('api.v1.videos.upload-url');
        Route::post('/videos/direct-upload', [VideoController::class, 'directUpload'])->name('api.v1.videos.direct-upload');
        Route::post('/videos', [VideoController::class, 'store'])->name('api.v1.videos.store');
        Route::patch('/videos/{video}', [VideoController::class, 'update'])
            ->whereUuid('video')
            ->name('api.v1.videos.update');
        Route::delete('/videos/{video}', [VideoController::class, 'destroy'])
            ->whereUuid('video')
            ->name('api.v1.videos.destroy');

        // Social Engagement Routes (Likes, Saves, Comments, Follows)
        Route::post('/videos/{video}/like', [SocialController::class, 'like'])
            ->whereUuid('video')
            ->name('api.v1.videos.like');
        Route::delete('/videos/{video}/like', [SocialController::class, 'unlike'])
            ->whereUuid('video')
            ->name('api.v1.videos.unlike');
        Route::post('/videos/{video}/save', [SocialController::class, 'save'])
            ->whereUuid('video')
            ->name('api.v1.videos.save');
        Route::delete('/videos/{video}/save', [SocialController::class, 'unsave'])
            ->whereUuid('video')
            ->name('api.v1.videos.unsave');
        Route::post('/videos/{video}/comments', [SocialController::class, 'storeComment'])
            ->whereUuid('video')
            ->name('api.v1.videos.comments.store');
        Route::delete('/comments/{comment}', [SocialController::class, 'destroyComment'])
            ->whereUuid('comment')
            ->name('api.v1.comments.destroy');
        Route::post('/users/{user}/follow', [SocialController::class, 'follow'])
            ->whereUuid('user')
            ->name('api.v1.users.follow');
        Route::delete('/users/{user}/follow', [SocialController::class, 'unfollow'])
            ->whereUuid('user')
            ->name('api.v1.users.unfollow');

        // Admin Moderation Routes
        Route::prefix('admin')->middleware('admin')->group(function (): void {
            Route::get('/moderation/stats', [VideoModerationController::class, 'stats'])
                ->name('api.v1.admin.moderation.stats');
            Route::get('/videos', [VideoModerationController::class, 'index'])
                ->name('api.v1.admin.videos.index');
            Route::get('/videos/{video}', [VideoModerationController::class, 'show'])
                ->whereUuid('video')
                ->withTrashed()
                ->name('api.v1.admin.videos.show');
            Route::post('/videos/{video}/approve', [VideoModerationController::class, 'approve'])
                ->whereUuid('video')
                ->withTrashed()
                ->name('api.v1.admin.videos.approve');
            Route::post('/videos/{video}/reject', [VideoModerationController::class, 'reject'])
                ->whereUuid('video')
                ->withTrashed()
                ->name('api.v1.admin.videos.reject');
            Route::post('/videos/{video}/remove', [VideoModerationController::class, 'remove'])
                ->whereUuid('video')
                ->withTrashed()
                ->name('api.v1.admin.videos.remove');

            // Admin AdMob Configuration & Monetization Stats
            Route::get('/ads/stats', [AdSettingsController::class, 'stats'])
                ->name('api.v1.admin.ads.stats');
            Route::patch('/ads/config', [AdSettingsController::class, 'update'])
                ->name('api.v1.admin.ads.config');
        });
    });

    // Public/Conditional Single Video Route (placed after static /videos/* routes)
    Route::get('/videos/{video}', [VideoController::class, 'show'])
        ->whereUuid('video')
        ->name('api.v1.videos.show');
});
