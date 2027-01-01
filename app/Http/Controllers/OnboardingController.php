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
        $owned = $user->habits()->pluck('name')->map(fn (string $name): string => Str::lower($name));

        return view('onboarding', [
            'firstTime' => $user->needsOnboarding(),
            'firstName' => Str::before(trim($user->name), ' '),
            'suggestions' => array_filter(Habit::SUGGESTIONS, fn (string $name): bool => ! $owned->contains(Str::lower($name))),
        ]);
    }

    public function store(OnboardingRequest $request, CompleteOnboarding $completeOnboarding): RedirectResponse
    {
        $completeOnboarding->execute($request->user(), $request->names());

        return to_route('habits.index')->with('success', 'Tudo pronto! Marque o que você já fez hoje.');
    }

    public function skip(Request $request, CompleteOnboarding $completeOnboarding): RedirectResponse
    {
        $completeOnboarding->execute($request->user());

        return to_route('habits.index');
    }
}
