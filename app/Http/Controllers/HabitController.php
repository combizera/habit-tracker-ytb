<?php

namespace App\Http\Controllers;

use App\Http\Requests\HabitRequest;
use App\Http\Requests\UpdateHabitRequest;
use App\Models\Habit;
use App\Models\HabitLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HabitController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $habits = $this->alphabetically(
            Auth::user()->habits()->with('habitLogs')->get()
        );

        return view('dashboard', compact('habits'));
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
            ->route('habits.index')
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
            ->route('habits.index')
            ->with('warning', 'Hábito removido com sucesso!');
    }

    public function settings()
    {
        $habits = $this->alphabetically(Auth::user()->habits);

        return view('habits.settings', compact('habits'));
    }

    public function toggle(Habit $habit)
    {
        $this->authorize('toggle', $habit);

        $today = Carbon::today()->toDateString();

        $log = HabitLog::query()
            ->where('habit_id', $habit->id)
            ->where('completed_at', $today)
            ->first();

        if($log){
            $log->delete();
            $alert = 'warning';
            $message = 'Hábito desmarcado';
        } else {
            HabitLog::query()
                ->create([
                    'user_id' => Auth::user()->id,
                    'habit_id' => $habit->id,
                    'completed_at' => $today,
                ]);
            $alert = 'success';
            $message = 'Hábito concluído 👏';
        }
        return redirect()
            ->route('habits.index')
            ->with($alert, $message);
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
