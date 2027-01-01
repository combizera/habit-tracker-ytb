<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteAccount
{
    /**
     * The habits and their logs go with the user, by the foreign keys.
     * The tokens have no foreign key, so they are removed here.
     */
    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });
    }
}
