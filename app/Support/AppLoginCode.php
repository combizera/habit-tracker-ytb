<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Takes the person from the browser back to the app, as in PKCE (RFC 7636). Another app can read the address, so the
 * code is useless without the verifier, which never leaves the phone. The challenge is its SHA-256.
 */
final class AppLoginCode
{
    public const string CHALLENGE_FORMAT = '/\A[A-Za-z0-9_-]{43}\z/';

    private const int SECONDS = 60;

    private const string PURPOSE = 'app-login';

    public static function for(User $user, string $challenge): string
    {
        return Crypt::encrypt([
            'purpose' => self::PURPOSE,
            'user' => $user->id,
            'challenge' => $challenge,
            'expires_at' => now()->addSeconds(self::SECONDS)->getTimestamp(),
        ]);
    }

    public static function user(string $code, string $verifier): ?User
    {
        try {
            $data = Crypt::decrypt($code);
        } catch (DecryptException) {
            return null;
        }

        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return is_array($data)
            && ($data['purpose'] ?? null) === self::PURPOSE
            && $data['expires_at'] > now()->getTimestamp()
            && hash_equals($data['challenge'], $challenge)
                ? User::query()->find($data['user'])
                : null;
    }
}
