<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\GetHistory;
use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function __invoke(Request $request, GetHistory $getHistory, ?string $year = null): JsonResponse
    {
        $year = $year === null ? Carbon::now()->year : (int) $year;

        abort_unless(in_array($year, GetHistory::years(), true), 404);

        return new JsonResponse(['data' => [
            'year' => $year,
            'years' => GetHistory::years(),
            'habits' => $getHistory->execute($request->user(), $year)->map(fn (Habit $habit): array => [
                ...HabitResource::make($habit)->resolve($request),
                'completed_dates' => $habit->habitLogs->pluck('completed_at'),
            ]),
        ]]);
    }
}
