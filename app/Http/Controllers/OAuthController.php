<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\SignInWithProvider;
use App\Support\AppLoginCode;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse;

class OAuthController extends Controller
{
    /** The address that opens the iOS app */
    private const string APP_URL = 'habittracker://auth';

    private const string SESSION_KEY = 'app_challenge';

    /**
     * The app sends a challenge. Without it the person is on the site, even if an older try came from the app.
     */
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        if ($request->has('challenge')) {
            $challenge = $request->query('challenge');

            abort_unless(is_string($challenge) && preg_match(AppLoginCode::CHALLENGE_FORMAT, $challenge) === 1, 404);

            $request->session()->put(self::SESSION_KEY, $challenge);
        }

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider, SignInWithProvider $signIn): RedirectResponse
    {
        $challenge = $request->session()->pull(self::SESSION_KEY);

        // Who gives up in the page of the provider comes back with an error and no code
        if ($request->has('error')) {
            return $this->refuse($challenge, 'cancelled', 'Você não concluiu a entrada. Tente de novo quando quiser.');
        }

        try {
            $providerUser = Socialite::driver($provider)->user();
        } catch (InvalidStateException|GuzzleException $exception) {
            report($exception);

            return $this->refuse($challenge, 'failed', 'Não deu para entrar. Tente de novo.');
        }

        $user = $signIn->execute($provider, $providerUser);

        if ($user === null) {
            return $this->refuse($challenge, 'unverified_email', 'Sua conta não tem um e-mail verificado.');
        }

        if ($challenge !== null) {
            return redirect()->away(self::APP_URL.'?'.http_build_query(['code' => AppLoginCode::for($user, $challenge)]));
        }

        Auth::login($user);

        return to_route('habits.index');
    }

    private function refuse(?string $challenge, string $reason, string $message): RedirectResponse
    {
        return $challenge === null
            ? to_route('login')->with('error', $message)
            : redirect()->away(self::APP_URL.'?'.http_build_query(['error' => $reason, 'message' => $message]));
    }
}
