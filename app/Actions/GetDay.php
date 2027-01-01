<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Habit;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;

final class GetDay
{
    /**
     * @return array{habits: Collection<int, Habit>, hasPreviousDay: bool}
     */
    public function execute(User $user, Carbon $day): array
    {
        $week = $user->habits()
            ->with(['habitLogs' => fn ($query) => $query->where('completed_at', '>=', Habit::firstOpenDay()->toDateString())])
            ->get();

        // The arrow stops where there is nothing else to see
        $hasPreviousDay = collect(CarbonPeriod::create(Habit::firstOpenDay(), $day->copy()->subDay()))
            ->contains(fn (CarbonInterface $previous): bool => $week->contains(
                fn (Habit $habit): bool => $habit->isOpenOn(Carbon::instance($previous))
            ));

        return [
            'habits' => Habit::alphabetically($week->filter(fn (Habit $habit): bool => $habit->isOpenOn($day))),
            'hasPreviousDay' => $hasPreviousDay,
        ];
    }
}
