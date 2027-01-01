<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\GetDay;
use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DayController extends Controller
{
    /** Without a date it is today here, because the clock of the phone can be in another day. */
    public function __invoke(Request $request, GetDay $getDay, ?string $date = null): JsonResponse
    {
        $day = $date === null ? Carbon::today() : Habit::openDay($date);

        abort_if($day === null, 404);

        ['habits' => $habits, 'hasPreviousDay' => $hasPreviousDay] = $getDay->execute($request->user(), $day);

        return new JsonResponse(['data' => [
            'date' => $day->toDateString(),
            'previous_date' => $hasPreviousDay ? $day->copy()->subDay()->toDateString() : null,
            'next_date' => $day->isToday() ? null : $day->copy()->addDay()->toDateString(),
            'habits' => $habits->map(fn (Habit $habit): array => [
                ...HabitResource::make($habit)->resolve($request),
                'completed' => $habit->wasCompletedOn($day),
            ]),
        ]]);
    }
}
