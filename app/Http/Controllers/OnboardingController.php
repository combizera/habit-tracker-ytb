<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CompleteOnboarding;
use App\Http\Requests\OnboardingRequest;
use App\Models\Habit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    /**
     * Also opens for who already finished it, to choose more habits.
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        $habits = $user->habits()->pluck('name');
        $owned = $habits->map(fn (string $name): string => Str::lower($name));

        return view('onboarding', [
            'firstTime' => $user->needsOnboarding(),
            'firstName' => Str::before(trim($user->name), ' '),
            'habits' => $habits->sortBy(fn (string $name): string => Str::lower(Str::ascii($name))),
            'suggestions' => array_filter(Habit::SUGGESTIONS, fn (string $name): bool => ! $owned->contains(Str::lower($name))),
        ]);
    }

    public function store(OnboardingRequest $request, CompleteOnboarding $completeOnboarding): RedirectResponse
    {
        $firstTime = $request->user()->needsOnboarding();
        $added = $completeOnboarding->execute($request->user(), $request->names());

        return to_route('habits.index')->with(...match (true) {
            $added === 0 => ['warning', 'Esses hábitos já estão na sua lista.'],
            $firstTime => ['success', 'Tudo pronto! Marque o que você já fez hoje.'],
            $added === 1 => ['success', '1 hábito adicionado à sua lista.'],
            default => ['success', "{$added} hábitos adicionados à sua lista."],
        });
    }

    public function skip(Request $request, CompleteOnboarding $completeOnboarding): RedirectResponse
    {
        $completeOnboarding->execute($request->user());

        return to_route('habits.index');
    }
}
