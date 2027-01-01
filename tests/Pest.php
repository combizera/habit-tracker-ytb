<?php

use App\Mail\EmailCodeMail;
use App\Models\EmailCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * The data of the last step of the sign-up, with a code that is already waiting.
 */
function signUp(array $overrides = []): array
{
    $data = [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'code' => '123456',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        ...$overrides,
    ];

    EmailCode::query()->updateOrCreate(['email' => Str::limit(Str::lower($data['email']), 250)], [
        'code' => EmailCode::hash('123456'),
        'attempts' => 0,
        'sent_at' => now(),
        'expires_at' => now()->addMinutes(EmailCode::MINUTES),
    ]);

    return $data;
}

function sentCode(string $email): string
{
    return Mail::sent(EmailCodeMail::class, fn (EmailCodeMail $mail): bool => $mail->hasTo($email))->last()->code;
}
