<?php

namespace App\Http\Controllers;

use App\Http\Requests\HabitRequest;
use App\Http\Requests\LogHabitRequest;
use App\Http\Requests\UpdateHabitRequest;
use App\Models\Habit;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HabitController extends Controller
{
    use AuthorizesRequests;

    public function index(): View|RedirectResponse
    {
        // Here and not in the sign-up, so it also waits for who left in the middle
        if (Auth::user()->needsOnboarding()) {
            return to_route('onboarding.show');
        }

        return $this->showDay(Carbon::today());
    }

    public function day(string $date): View|RedirectResponse
    {
        abort_unless(Carbon::canBeCreatedFromFormat($date, 'Y-m-d'), 404);

        $day = Carbon::createFromFormat('!Y-m-d', $date);

        abort_unless($day->toDateString() === $date && $day->betweenIncluded(Habit::firstOpenDay(), Carbon::today()), 404);

        return $day->isToday() ? to_route('habits.index') : $this->showDay($day);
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
        $habits = $this->alphabetically(Auth::user()->habits);

        return view('habits.settings', compact('habits'));
    }

    /**
     * Save whether the habit was done on a day. Safe to repeat, because it receives the wanted state.
     */
    public function log(LogHabitRequest $request, Habit $habit): Response
    {
        $day = ['completed_at' => $request->validated('date')];

        if ($request->boolean('completed')) {
            $habit->habitLogs()->firstOrCreate($day, ['user_id' => $habit->user_id]);
        } else {
            $habit->habitLogs()->where($day)->delete();
        }

        return response()->noContent();
    }

    public function history(?int $year = null): View
    {
        $selectedYear = $year ?? Carbon::now()->year;
        $avaliableYears = range(2025, Carbon::now()->year);

        if(!in_array($selectedYear, $avaliableYears)) {
            abort(404, 'Ano inválido.');
        }

        $startDate = "{$selectedYear}-01-01";
        $endDate = "{$selectedYear}-12-31";

        $habits = $this->alphabetically(
            Auth::user()->habits()
                ->with(['habitLogs' => fn ($query) => $query->whereBetween('completed_at', [$startDate, $endDate])])
                ->get()
        );

        return view('habits.history', compact('habits', 'selectedYear', 'avaliableYears'));
    }

    private function showDay(Carbon $day): View
    {
        $week = Auth::user()->habits()
            ->with(['habitLogs' => fn ($query) => $query->where('completed_at', '>=', Habit::firstOpenDay()->toDateString())])
            ->get();

        $habits = $this->alphabetically($week->filter(fn (Habit $habit): bool => $habit->isOpenOn($day)));

        // The arrow stops where there is nothing else to see
        $hasPreviousDay = collect(CarbonPeriod::create(Habit::firstOpenDay(), $day->copy()->subDay()))
            ->contains(fn (CarbonInterface $previous): bool => $week->contains(
                fn (Habit $habit): bool => $habit->isOpenOn(Carbon::instance($previous))
            ));

        return view('dashboard', compact('habits', 'day', 'hasPreviousDay'));
    }

    /**
     * Sorted here because the order of the database depends on its collation.
     *
     * @param  Collection<int, Habit>  $habits
     * @return Collection<int, Habit>
     */
    private function alphabetically(Collection $habits): Collection
    {
        return $habits
            ->sortBy(fn (Habit $habit): string => Str::lower(Str::ascii($habit->name)))
            ->values();
    }
}
