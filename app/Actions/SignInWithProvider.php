<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as ProviderUser;

final class SignInWithProvider
{
    /**
     * @return User|null Null when the provider did not prove the email
     */
    public function execute(string $provider, ProviderUser $providerUser): ?User
    {
        if (! $this->hasVerifiedEmail($provider, $providerUser)) {
            return null;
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

        return $user;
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
