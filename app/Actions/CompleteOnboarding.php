<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CompleteOnboarding
{
    /**
     * Safe to repeat: it only adds the habits the user does not have yet. Skipping is the same with no habits.
     *
     * @param  array<int, string>  $names
     * @return int How many habits were added
     */
    public function execute(User $user, array $names = []): int
    {
        return DB::transaction(function () use ($user, $names): int {
            $owned = $user->habits()->pluck('name')->map(fn (string $name): string => Str::lower($name));

            $added = collect($names)
                ->unique(fn (string $name): string => Str::lower($name))
                ->reject(fn (string $name): bool => $owned->contains(Str::lower($name)))
                ->each(fn (string $name) => $user->habits()->firstOrCreate(['name' => $name]))
                ->count();

            if ($user->onboarded_at === null) {
                $user->forceFill(['onboarded_at' => now()])->save();
            }

            return $added;
        });
    }
}
