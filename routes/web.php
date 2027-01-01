<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\OnboardingController;
    use App\Http\Controllers\OAuthController;
    use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'index'])->name('index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->middleware('throttle:login')->name('auth.login');
    Route::get('/cadastro', [RegisterController::class, 'index'])->name('register');
    Route::get('/esqueci-minha-senha', [RegisterController::class, 'forgot'])->name('password.forgot');

    // EMAIL, CODE AND PASSWORD
    Route::post('/codigo', [RegisterController::class, 'sendCode'])->middleware('throttle:email-code')->name('code.send');
    Route::get('/codigo', [RegisterController::class, 'code'])->name('code.show');
    Route::post('/codigo/conferir', [RegisterController::class, 'checkCode'])->middleware('throttle:register')->name('code.check');
    Route::get('/senha', [RegisterController::class, 'password'])->name('password.create');
    Route::post('/senha', [RegisterController::class, 'savePassword'])->middleware('throttle:register')->name('password.store');
});

// OAUTH
Route::get('/auth/{provider}/redirect',[OAuthController::class, 'redirect'])->whereIn('provider', ['github', 'google'])->name('oauth.redirect');
Route::get('/auth/{provider}/callback', [OAuthController::class, 'callback'])->whereIn('provider', ['github', 'google'])->name('oauth.callback');

// AUTH
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('auth.logout');

    // ACCOUNT
    Route::get('/conta', [AccountController::class, 'show'])->name('account.show');
    Route::delete('/conta', [AccountController::class, 'destroy'])->name('account.destroy');

    // ONBOARDING
    Route::get('/boas-vindas', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/boas-vindas', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::post('/boas-vindas/pular', [OnboardingController::class, 'skip'])->name('onboarding.skip');

    // HABITS
    Route::resource('/dashboard/habits', HabitController::class)->except('show')->whereNumber('habit');
    Route::get('/dashboard/habits/dia/{date}', [HabitController::class, 'day'])->name('habits.day');
    Route::get('/dashboard/habits/historico/{year?}', [HabitController::class, 'history'])->name('habits.history');
    Route::get('/dashboard/habits/configurar', [HabitController::class, 'settings'])->name('habits.settings');
    Route::put('/dashboard/habits/{habit}/log', [HabitController::class, 'log'])->whereNumber('habit')->name('habits.log');
});
