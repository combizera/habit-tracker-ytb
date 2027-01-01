<?php

namespace App\Http\Controllers;

use App\Actions\GetDay;
use App\Actions\GetHistory;
use App\Actions\MarkHabit;
use App\Http\Requests\HabitRequest;
use App\Http\Requests\LogHabitRequest;
use App\Http\Requests\UpdateHabitRequest;
use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HabitController extends Controller
{
    use AuthorizesRequests;

    public function index(GetDay $getDay): View|RedirectResponse
    {
        // Here and not in the sign-up, so it also waits for who left in the middle
        if (Auth::user()->needsOnboarding()) {
            return to_route('onboarding.show');
        }

        return $this->showDay($getDay, Carbon::today());
    }

    public function day(GetDay $getDay, string $date): View|RedirectResponse
    {
        $day = Habit::openDay($date);

        abort_if($day === null, 404);

        return $day->isToday() ? to_route('habits.index') : $this->showDay($getDay, $day);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('habits.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(HabitRequest $request)
    {
        $validated = $request->validated();

        Auth::user()->habits()->create($validated);

        return redirect()
            ->route('habits.index')
            ->with('success', 'Hábito criado com sucesso!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Habit $habit)
    {
        $this->authorize('update', $habit);

        return view('habits.edit', compact('habit'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateHabitRequest $request, Habit $habit)
    {
        $this->authorize('update', $habit);

        $habit->update($request->validated());

        return redirect()
            ->route('habits.settings')
            ->with('success', 'Hábito atualizado com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Habit $habit)
    {
        $this->authorize('delete', $habit);

        $habit->delete();

        return redirect()
            ->route('habits.settings')
            ->with('warning', 'Hábito removido com sucesso!');
    }

    public function settings()
    {
        $habits = Habit::alphabetically(Auth::user()->habits);

        return view('habits.settings', compact('habits'));
    }

    public function log(LogHabitRequest $request, Habit $habit, MarkHabit $markHabit): Response
    {
        $markHabit->execute($habit, $request->validated('date'), $request->boolean('completed'));

        return response()->noContent();
    }

    public function history(GetHistory $getHistory, ?int $year = null): View
    {
        $selectedYear = $year ?? Carbon::now()->year;
        $avaliableYears = GetHistory::years();

        if(!in_array($selectedYear, $avaliableYears)) {
            abort(404, 'Ano inválido.');
        }

        $habits = $getHistory->execute(Auth::user(), $selectedYear);

        return view('habits.history', compact('habits', 'selectedYear', 'avaliableYears'));
    }

    private function showDay(GetDay $getDay, Carbon $day): View
    {
        return view('dashboard', ['day' => $day, ...$getDay->execute(Auth::user(), $day)]);
    }
}
