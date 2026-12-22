<?php

use App\Http\Controllers\Api\Admin\AiGenerationController;
use App\Http\Controllers\Api\Admin\AuditLogController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\ExamPackageController;
use App\Http\Controllers\Api\Admin\ExamSessionController;
use App\Http\Controllers\Api\Admin\ExamTypeController;
use App\Http\Controllers\Api\Admin\PassingGradeController;
use App\Http\Controllers\Api\Admin\QuestionController;
use App\Http\Controllers\Api\Admin\QuestionImportController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\ResultController;
use App\Http\Controllers\Api\Admin\SettingController;
use App\Http\Controllers\Api\Admin\SubcategoryController;
use App\Http\Controllers\Api\Admin\UserController;
use Illuminate\Support\Facades\Route;

// ID yang bukan angka atau di luar rentang bigint menjadi 404, bukan kesalahan database.
$id = '[0-9]{1,18}';

Route::where([
    'user' => $id, 'examType' => $id, 'category' => $id, 'subcategory' => $id, 'package' => $id, 'grade' => $id, 'question' => $id,
])->group(function () {
    Route::get('dashboard', DashboardController::class);

    Route::middleware('can:users.manage')->controller(UserController::class)->group(function () {
        Route::get('users', 'index');
        Route::patch('users/{user}', 'update');
    });

    Route::middleware('can:catalog.manage')->group(function () {
        Route::controller(ExamTypeController::class)->group(function () {
            Route::get('exam-types', 'index');
            Route::post('exam-types', 'store');
            Route::patch('exam-types/{examType}', 'update');
        });
        Route::controller(CategoryController::class)->group(function () {
            Route::get('categories', 'index');
            Route::post('categories', 'store');
            Route::patch('categories/{category}', 'update');
            Route::delete('categories/{category}', 'destroy');
        });
        Route::controller(SubcategoryController::class)->group(function () {
            Route::get('subcategories', 'index');
            Route::post('subcategories', 'store');
            Route::patch('subcategories/{subcategory}', 'update');
            Route::delete('subcategories/{subcategory}', 'destroy');
        });
        Route::controller(ExamPackageController::class)->group(function () {
            Route::get('exam-packages', 'index');
            Route::post('exam-packages', 'store');
            Route::put('exam-packages/{package}', 'update');
            Route::delete('exam-packages/{package}', 'destroy');
        });
        Route::controller(PassingGradeController::class)->group(function () {
            Route::get('passing-grades', 'index');
            Route::post('passing-grades', 'store');
            Route::put('passing-grades/{grade}', 'update');
            Route::delete('passing-grades/{grade}', 'destroy');
        });
    });

    Route::controller(QuestionController::class)->group(function () {
        Route::middleware('can:questions.view')->group(function () {
            Route::get('questions', 'index');
            Route::get('questions/{question}', 'show');
            Route::post('questions/similar', 'similar');
        });
        Route::middleware('can:questions.manage')->group(function () {
            Route::post('questions', 'store');
            Route::put('questions/{question}', 'update');
            Route::delete('questions/{question}', 'destroy');
            Route::post('questions/{question}/submit', 'submit');
            Route::post('question-images', 'image');
        });
        Route::middleware('can:questions.review')->group(function () {
            Route::post('questions/{question}/review', 'review');
            Route::post('questions/{question}/archive', 'archive');
        });
    });

    Route::middleware('can:questions.manage')->controller(QuestionImportController::class)->group(function () {
        Route::get('question-imports', 'index');
        Route::post('question-imports', 'store');
        Route::get('question-imports/template', 'template');
    });

    Route::middleware('can:questions.generate')->controller(AiGenerationController::class)->group(function () {
        Route::get('ai-generations', 'index');
        Route::post('ai-generations', 'store')->middleware('throttle:ai');
    });

    Route::middleware('can:sessions.monitor')->controller(ExamSessionController::class)->group(function () {
        Route::get('exam-sessions', 'index');
        Route::post('exam-sessions/{session}/finish', 'finish');
    });

    Route::middleware('can:results.view')->controller(ResultController::class)->group(function () {
        Route::get('results', 'index');
        Route::get('results/export', 'export');
    });

    Route::get('reports', ReportController::class)->middleware('can:reports.view');

    Route::middleware('can:settings.manage')->controller(SettingController::class)->group(function () {
        Route::get('settings', 'show');
        Route::put('settings', 'update');
    });

    Route::get('audit-logs', AuditLogController::class)->middleware('can:audit.view');
});
