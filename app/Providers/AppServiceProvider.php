<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    private const int TOKEN_DAYS_WITHOUT_USE = 90;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->createViteMacros();
        $this->configureUrls();
        $this->configureRateLimits();
        $this->configureTokens();

        // An address with something else is not found, instead of an error in PHP or in Postgres
        Route::pattern('habit', '[0-9]{1,18}');
        Route::pattern('year', '[0-9]{4}');
        Route::pattern('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    }

    /**
     * Who uses the app stays signed in. A token forgotten in an old phone stops working.
     */
    private function configureTokens(): void
    {
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid
                && ($token->last_used_at ?? $token->created_at)->gt(now()->subDays(self::TOKEN_DAYS_WITHOUT_USE))
        );
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $email = is_string($request->input('email')) ? Str::lower($request->input('email')) : '';

            return [
                Limit::perMinute(5)->by("login:{$email}|{$request->ip()}")->response($this->tooManyAttempts(...)),
                Limit::perMinute(20)->by("login:{$request->ip()}")->response($this->tooManyAttempts(...)),
            ];
        });

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)
            ->by("api:{$request->user()->id}")
            ->response($this->tooManyAttempts(...)));

        // Each code is an email in the inbox of someone
        RateLimiter::for('email-code', function (Request $request): array {
            $email = is_string($request->input('email')) ? Str::lower($request->input('email')) : '';
            $response = fn (Request $request): Response => $this->tooManyAttempts($request, 'Muitos códigos pedidos. Tente de novo em uma hora.');

            return [
                Limit::perHour(6)->by("email-code:{$email}")->response($response),
                Limit::perHour(30)->by("email-code:{$request->ip()}")->response($response),
            ];
        });

        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(10)
            ->by("register:{$request->ip()}")
            ->response($this->tooManyAttempts(...)));
    }

    /**
     * @param  array<string, mixed>|string  $message  The headers come here when Laravel calls it
     */
    private function tooManyAttempts(Request $request, array|string $message = []): Response
    {
        $message = is_string($message) ? $message : 'Muitas tentativas. Tente de novo em um minuto.';

        return $request->is('api/*')
            ? response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS)
            : back()->withErrors(['email' => $message])->withInput($request->only('email', 'remember'));
    }

    private function configureUrls(): void
    {
        if ($this->app->environment(['production', 'staging'])) {
            URL::forceScheme('https');
        }
    }

    private function createViteMacros(): void
    {
        $vite = new Vite;
        Vite::macro('image', fn (string $asset) => $vite->asset("resources/img/{$asset}"));
        Vite::macro('script', fn (string $asset) => $vite->asset("resources/js/{$asset}"));
    }
}
