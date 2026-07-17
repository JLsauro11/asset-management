<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PositionController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::get('/scan/assets/{asset}', [AssetController::class, 'scan'])
    ->name('assets.scan');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard.index'));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::put('/account/profile', [AccountSettingsController::class, 'updateProfile'])
        ->name('account.profile.update');

    Route::put('/account/password', [AccountSettingsController::class, 'updatePassword'])
        ->name('account.password.update');

    Route::get('/dashboard', [HomeController::class, 'index'])
        ->name('dashboard.index');

    Route::controller(AssetController::class)->group(function () {
        Route::get('/assets', 'index')->name('assets.index');
        Route::get('/assets-data', 'data')->name('assets.data');
        Route::get('/categories/{category}/specifications', 'categorySpecifications')->name('categories.specifications');
        Route::post('/assets', 'store')->name('assets.store');
        Route::post('/assets/{id}/delete', 'destroy')->name('assets.delete');
        Route::get('/assets/{asset}/qr', 'qr')->name('assets.qr');
        Route::get('/assets/{asset}/qr-print', 'qrPrint')->name('assets.qr.print');
        Route::get('/assets/{asset}', 'show')->name('assets.show');
        Route::put('/assets/{asset}', 'update')->name('assets.update');
    });

    Route::controller(CategoryController::class)->group(function () {
        Route::get('/categories', 'index')->name('categories.index');
        Route::get('/categories-data', 'data')->name('categories.data');
        Route::post('/categories', 'store')->name('categories.store');
        Route::post('/categories/{id}/delete', 'destroy')->name('categories.delete');
        Route::get('/categories/{category}', 'show')->name('categories.show');
        Route::put('/categories/{category}', 'update')->name('categories.update');
    });

    Route::controller(BranchController::class)->group(function () {
        Route::get('/branches', 'index')->name('branches.index');
        Route::get('/branches-data', 'data')->name('branches.data');
        Route::post('/branches', 'store')->name('branches.store');
        Route::post('/branches/{id}/delete', 'destroy')->name('branches.delete');
        Route::get('/branches/{branch}', 'show')->name('branches.show');
        Route::put('/branches/{branch}', 'update')->name('branches.update');
    });

    Route::controller(DepartmentController::class)->group(function () {
        Route::get('/departments', 'index')->name('departments.index');
        Route::get('/departments-data', 'data')->name('departments.data');
        Route::post('/departments', 'store')->name('departments.store');
        Route::post('/departments/{department}/delete', 'destroy')->name('departments.delete');
        Route::get('/departments/{department}', 'show')->name('departments.show');
        Route::put('/departments/{department}', 'update')->name('departments.update');
    });

    Route::controller(PositionController::class)->group(function () {
        Route::get('/positions', 'index')->name('positions.index');
        Route::get('/positions-data', 'data')->name('positions.data');
        Route::post('/positions', 'store')->name('positions.store');
        Route::post('/positions/{position}/delete', 'destroy')->name('positions.delete');
        Route::get('/positions/{position}', 'show')->name('positions.show');
        Route::put('/positions/{position}', 'update')->name('positions.update');
    });

    Route::controller(EmployeeController::class)->group(function () {
        Route::get('/employees', 'index')->name('employees.index');
        Route::get('/employees-data', 'data')->name('employees.data');
        Route::post('/employees', 'store')->name('employees.store');
        Route::post('/employees/{id}/delete', 'destroy')->name('employees.delete');
        Route::get('/employees/{employee}', 'show')->name('employees.show');
        Route::put('/employees/{employee}', 'update')->name('employees.update');
    });

    Route::get('/test-gemini', function () {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        return Http::post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
            ['contents' => [['parts' => [['text' => 'Say hello from RS8 AI Assistant.']]]]]
        )->json();
    });

    Route::post('/ai-assistant/chat', [AiAssistantController::class, 'chat'])
        ->name('ai.chat');

    Route::post('/ai-assistant/reset', [AiAssistantController::class, 'reset'])
        ->name('ai.reset');
});