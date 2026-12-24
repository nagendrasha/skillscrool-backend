<?php

use App\Http\Controllers\Admin\AdMonetizationController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\VideoModerationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => redirect()->route('admin.videos.index'))->name('home');

        Route::get('/videos', [VideoModerationController::class, 'index'])->name('videos.index');
        Route::get('/videos/{video}', [VideoModerationController::class, 'show'])
            ->whereUuid('video')
            ->withTrashed()
            ->name('videos.show');
        Route::post('/videos/{video}/approve', [VideoModerationController::class, 'approve'])
            ->whereUuid('video')
            ->withTrashed()
            ->name('videos.approve');
        Route::post('/videos/{video}/reject', [VideoModerationController::class, 'reject'])
            ->whereUuid('video')
            ->withTrashed()
            ->name('videos.reject');
        Route::post('/videos/{video}/remove', [VideoModerationController::class, 'remove'])
            ->whereUuid('video')
            ->withTrashed()
            ->name('videos.remove');

        Route::get('/ads', [AdMonetizationController::class, 'index'])->name('ads.index');
        Route::post('/ads', [AdMonetizationController::class, 'update'])->name('ads.update');
    });
});
