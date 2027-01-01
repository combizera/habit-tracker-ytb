<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\MarkHabit;
use App\Http\Controllers\Controller;
use App\Http\Requests\HabitRequest;
use App\Http\Requests\LogHabitRequest;
use App\Http\Requests\UpdateHabitRequest;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The routes authorize the habit, before the data is validated. */
class HabitController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return HabitResource::collection(Habit::alphabetically($request->user()->habits));
    }

    public function store(HabitRequest $request): HabitResource
    {
        return new HabitResource($request->user()->habits()->create($request->validated()));
    }

    public function show(Habit $habit): HabitResource
    {
        return new HabitResource($habit);
    }

    public function update(UpdateHabitRequest $request, Habit $habit): HabitResource
    {
        $habit->update($request->validated());

        return new HabitResource($habit);
    }

    public function destroy(Habit $habit): JsonResponse
    {
        $habit->delete();

        return new JsonResponse(['message' => 'Hábito removido com sucesso!']);
    }

    public function log(LogHabitRequest $request, Habit $habit, MarkHabit $markHabit): JsonResponse
    {
        $date = $request->validated('date');
        $completed = $request->boolean('completed');

        $markHabit->execute($habit, $date, $completed);

        return new JsonResponse(['data' => ['id' => $habit->id, 'date' => $date, 'completed' => $completed]]);
    }
}
