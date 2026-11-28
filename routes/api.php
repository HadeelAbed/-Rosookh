<?php

use App\Http\Controllers\Api\AchievementController;
use App\Http\Controllers\Api\MemorizeController;
use App\Http\Controllers\Api\ParentController as ApiParentController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\QuranController;
use App\Http\Controllers\Api\ReciteController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {
    // Quran API
    Route::prefix('quran')->name('api.quran.')->group(function () {
        Route::get('surahs', [QuranController::class, 'surahs']);
        Route::get('surah/{surah:number}', [QuranController::class, 'surah']);
        Route::get('surah/{surah:number}/audio', [QuranController::class, 'surahAudio']);
        Route::get('ayah/{ayah}', [QuranController::class, 'ayah']);
        Route::get('audio/{ayah}/{recitation?}', [QuranController::class, 'audio']);
        Route::get('juz/{juz}', [QuranController::class, 'juz']);
        Route::get('page/{page}', [QuranController::class, 'page']);
        Route::get('recitations', [QuranController::class, 'recitations']);
        Route::get('search', [QuranController::class, 'search']);
        Route::get('random', [QuranController::class, 'random']);
    });

    // Memorization API
    Route::prefix('memorize')->name('api.memorize.')->group(function () {
        Route::post('start', [MemorizeController::class, 'start']);
        Route::post('ayah-status', [MemorizeController::class, 'updateAyahStatus']);
        Route::post('complete', [MemorizeController::class, 'complete']);
    });

    // Recite API
    Route::prefix('recite')->name('api.recite.')->group(function () {
        Route::post('start', [ReciteController::class, 'start']);
        Route::post('rating', [ReciteController::class, 'saveRating']);
        Route::post('complete', [ReciteController::class, 'complete']);
    });

    // Review API
    Route::prefix('review')->name('api.review.')->group(function () {
        Route::get('due', [ReviewController::class, 'due']);
        Route::post('complete', [ReviewController::class, 'complete']);
        Route::get('stats', [ReviewController::class, 'stats']);
    });

    // Achievements API
    Route::prefix('achievements')->name('api.achievements.')->group(function () {
        Route::get('summary', [AchievementController::class, 'summary']);
        Route::get('badges', [AchievementController::class, 'badges']);
    });

    // Parent API
    Route::prefix('parent')->name('api.parent.')->group(function () {
        Route::get('children', [ApiParentController::class, 'children']);
        Route::post('encourage', [ApiParentController::class, 'encourage']);
    });

    // Plan API
    Route::apiResource('plans', PlanController::class);
    Route::post('plans/{plan}/resume', [PlanController::class, 'resume']);
    Route::post('plans/{plan}/pause', [PlanController::class, 'pause']);
});

/*
|--------------------------------------------------------------------------
| Public API Routes (no auth)
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:60,1')->prefix('public/quran')->name('api.public.quran.')->group(function () {
    Route::get('surahs', [QuranController::class, 'surahs']);
    Route::get('surah/{surah:number}', [QuranController::class, 'surah']);
    Route::get('ayah/{ayah}', [QuranController::class, 'ayah']);
    Route::get('juz/{juz}', [QuranController::class, 'juz']);
    Route::get('page/{page}', [QuranController::class, 'page']);
    Route::get('recitations', [QuranController::class, 'recitations']);
});
