<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SavePassword
{
    /**
     * Creates the account, or changes the password when there is one: the code already proved who owns the email.
     */
    public function execute(string $email, ?string $name, string $password): User
    {
        return DB::transaction(function () use ($email, $name, $password): User {
            EmailCode::query()->where('email', $email)->delete();

            $user = User::query()->firstWhere('email', $email)
                ?? User::query()->create(['name' => $name, 'email' => $email, 'password' => $password]);

            $user->takeOver($password);

            return $user;
        });
    }
}
