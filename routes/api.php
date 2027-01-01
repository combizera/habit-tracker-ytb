<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\DayController;
use App\Http\Controllers\Api\EmailCodeController;
use App\Http\Controllers\Api\HabitController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\OnboardingController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['message' => 'pong'], 200);
});

Route::prefix('v1')->group(function(){
    Route::post('/email-code', [EmailCodeController::class, 'send'])->middleware('throttle:email-code')->name('api.code.send');
    Route::post('/email-code/check', [EmailCodeController::class, 'check'])->middleware('throttle:register')->name('api.code.check');
    Route::post('/register', [TokenController::class, 'register'])->middleware('throttle:register')->name('api.auth.register');
    Route::post('/login', [TokenController::class, 'login'])->middleware('throttle:login')->name('api.auth.login');
    Route::post('/social-login', [TokenController::class, 'social'])->middleware('throttle:register')->name('api.auth.social');

    // AUTH
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function(){
        Route::post('/logout', [TokenController::class, 'logout'])->name('api.auth.logout');
        Route::post('/logout-all', [TokenController::class, 'logoutAll'])->name('api.auth.logoutAll');

        // ACCOUNT
        Route::get('/account', [AccountController::class, 'show'])->name('api.account.show');
        Route::delete('/account', [AccountController::class, 'destroy'])->name('api.account.destroy');

        // ONBOARDING
        Route::get('/onboarding', [OnboardingController::class, 'show'])->name('api.onboarding.show');
        Route::post('/onboarding', [OnboardingController::class, 'store'])->name('api.onboarding.store');
        Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('api.onboarding.skip');

        // HABITS
        Route::prefix('habits')->name('api.habits.')->controller(HabitController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{habit}', 'show')->name('show')->can('view', 'habit');
            Route::match(['put', 'patch'], '/{habit}', 'update')->name('update')->can('update', 'habit');
            Route::delete('/{habit}', 'destroy')->name('destroy')->can('delete', 'habit');
            Route::put('/{habit}/log', 'log')->name('log')->can('log', 'habit');
        });

        Route::get('/days/{date?}', DayController::class)->name('api.days.show');
        Route::get('/history/{year?}', HistoryController::class)->name('api.history.show');
    });
});
