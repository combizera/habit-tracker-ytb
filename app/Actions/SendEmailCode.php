<?php

declare(strict_types=1);

namespace App\Actions;

use App\Mail\EmailCodeMail;
use App\Models\EmailCode;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class SendEmailCode
{
    /**
     * The answer never says if the email has an account.
     *
     * @return bool False when one was sent a moment ago, as in two clicks
     *
     * @throws ValidationException When the email could not be sent
     */
    public function execute(string $email): bool
    {
        EmailCode::query()->where('expires_at', '<', now())->delete();

        $code = (string) random_int(100000, 999999);
        $row = [
            'code' => EmailCode::hash($code),
            'attempts' => 0,
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(EmailCode::MINUTES),
        ];

        // Each one is a single query, so two requests at the same time send one email
        $saved = EmailCode::query()->insertOrIgnore(['email' => $email, ...$row]) === 1
            || EmailCode::query()
                ->where('email', $email)
                ->where('sent_at', '<=', now()->subSeconds(EmailCode::SECONDS_BETWEEN))
                ->update($row) === 1;

        if (! $saved) {
            return false;
        }

        try {
            Mail::to($email)->send(new EmailCodeMail($code));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            // So the person does not have to wait to try again
            EmailCode::query()->where('email', $email)->delete();

            throw ValidationException::withMessages([
                'email' => 'Não conseguimos enviar o e-mail. Confira o endereço e tente de novo.',
            ]);
        }

        return true;
    }
}
