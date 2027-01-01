<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as ProviderUser;
use Laravel\Socialite\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

class OAuthController extends Controller
{
    public function redirect(string $provider): RedirectResponse
    {
        return Socialite::driver($provider)
            ->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        $providerUser = Socialite::driver($provider)->user();

        if (! $this->hasVerifiedEmail($provider, $providerUser)) {
            return redirect(route('login'))
                ->with('error', 'Sua conta não tem um e-mail verificado.');
        }

        $user = User::query()->firstOrCreate([
            'email' => Str::lower($providerUser->getEmail()),
        ], [
            'name' => $providerUser->getName() ?? $providerUser->getNickname() ?? $providerUser->getEmail(),
            'password' => Str::password(32),
        ]);

        // The provider proved the email. The old password can be of someone else, who signed up with it first
        if ($user->email_verified_at === null) {
            $user->takeOver(Str::password(32));
        }

        Auth::login($user);

        return redirect(route('habits.index'));
    }

    /**
     * GitHub only gives verified emails to Socialite. Google says it in the response.
     */
    private function hasVerifiedEmail(string $provider, ProviderUser $providerUser): bool
    {
        if (blank($providerUser->getEmail())) {
            return false;
        }

        return $provider !== 'google'
            || filter_var($providerUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
