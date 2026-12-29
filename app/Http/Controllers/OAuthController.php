<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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

        if (blank($providerUser->email)) {
            return redirect(route('login'))
                ->with('error', 'Sua conta não tem um e-mail verificado.');
        }

        $user = User::query()->updateOrCreate([
            'email'     => Str::lower($providerUser->email),
        ], [
            'name' => $providerUser->name,
            'password' => Str::password(32),
        ]);

        Auth::login($user);

        return redirect(route('habits.index'));
    }
}
