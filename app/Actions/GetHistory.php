<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Habit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

final class GetHistory
{
    private const int FIRST_YEAR = 2025;

    /**
     * @return array<int, int>
     */
    public static function years(): array
    {
        return range(self::FIRST_YEAR, Carbon::now()->year);
    }

    /**
     * @return Collection<int, Habit> With only the marks of the year
     */
    public function execute(User $user, int $year): Collection
    {
        return Habit::alphabetically(
            $user->habits()
                ->with(['habitLogs' => fn ($query) => $query
                    ->whereBetween('completed_at', ["{$year}-01-01", "{$year}-12-31"])
                    ->orderBy('completed_at')])
                ->get()
        );
    }
}
