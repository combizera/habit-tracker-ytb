<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\EmailCode;
use Illuminate\Support\Facades\DB;

final class CheckEmailCode
{
    public const string REFUSED = 'Código errado ou vencido. Confira o e-mail mais recente ou peça outro código.';

    /**
     * The code stays valid after a right answer, until the password is saved.
     */
    public function execute(string $email, string $code): bool
    {
        return DB::transaction(function () use ($email, $code): bool {
            // Locked, so many guesses at the same time still count one by one
            $row = EmailCode::query()->where('email', $email)->lockForUpdate()->first();

            if ($row === null || ! $row->isOpen()) {
                return false;
            }

            if (hash_equals($row->code, EmailCode::hash($code))) {
                return true;
            }

            $row->increment('attempts');

            return false;
        });
    }
}
