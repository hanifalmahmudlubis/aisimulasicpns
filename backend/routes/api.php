<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ExamSessionController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\StudyPlanController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->controller(AuthController::class)->middleware('throttle:auth')->group(function () {
    Route::post('register', 'register');
    Route::post('login', 'login');
    Route::post('forgot-password', 'forgotPassword');
    Route::post('reset-password', 'resetPassword');
});

Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::controller(ProfileController::class)->group(function () {
        Route::get('me', 'show');
        Route::patch('me', 'update');
        Route::put('me/password', 'password');
        Route::get('notifications', 'notifications');
        Route::post('notifications/read', 'readNotifications');
    });

    Route::controller(CatalogController::class)->group(function () {
        Route::get('exam-packages', 'packages');
        Route::get('exam-packages/{slug}', 'package');
        Route::get('taxonomy', 'taxonomy');
        Route::get('passing-grades', 'passingGrades');
        Route::get('leaderboard', 'leaderboard');
    });

    Route::controller(ExamSessionController::class)->group(function () {
        Route::get('exam-sessions', 'index');
        Route::post('exam-sessions', 'store');
        Route::get('exam-sessions/active', 'active');
        Route::post('practice-sessions', 'practice');

        Route::prefix('exam-sessions/{session}')->middleware('can:own,session')->group(function () {
            Route::get('/', 'show');
            Route::put('answers/{position}', 'answer')->where('position', '[0-9]{1,4}');
            Route::post('pause', 'pause');
            Route::post('resume', 'resume');
            Route::post('focus-loss', 'focusLoss');
            Route::post('submit', 'submit');
            Route::get('result', 'result');
            Route::get('review', 'review');
        });
    });

    Route::controller(AiController::class)->group(function () {
        Route::get('ai-generations/{id}', 'generation')->where('id', '[0-9]{1,18}');

        Route::prefix('exam-sessions/{session}')->middleware('can:own,session')->group(function () {
            Route::get('answers/{position}/discussion', 'discussion')->where('position', '[0-9]{1,4}');
            Route::post('answers/{position}/discussion', 'ask')->where('position', '[0-9]{1,4}')->middleware('throttle:ai');
            Route::post('answers/{position}/similar', 'similar')->where('position', '[0-9]{1,4}')->middleware('throttle:ai');
            Route::post('insight', 'insight')->middleware('throttle:ai');
        });
    });

    Route::get('analytics', AnalyticsController::class);
    Route::get('study-plan', [StudyPlanController::class, 'show']);
    Route::post('study-plan', [StudyPlanController::class, 'store'])->middleware('throttle:ai');
    Route::patch('study-plan/items/{item}', [StudyPlanController::class, 'item'])->where('item', '[0-9]{1,18}');

    Route::prefix('admin')->group(base_path('routes/admin.php'));
});
