<?php

use App\Http\Controllers\Api\DayController;
use App\Http\Controllers\Api\HabitController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['message' => 'pong'], 200);
});

Route::prefix('v1')->group(function(){
    Route::post('/login', [TokenController::class, 'login'])->middleware('throttle:login')->name('auth.store');

    // AUTH
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function(){
        Route::post('/logout', [TokenController::class, 'logout'])->name('auth.destroy');
        Route::post('/logout-all', [TokenController::class, 'logoutAll'])->name('auth.logoutAll');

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
