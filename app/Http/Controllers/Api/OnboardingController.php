<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\CompleteOnboarding;
use App\Http\Controllers\Controller;
use App\Http\Requests\OnboardingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return new JsonResponse(['data' => [
            'needs_onboarding' => $request->user()->needsOnboarding(),
            'suggestions' => $request->user()->suggestedHabits(),
        ]]);
    }

    public function store(OnboardingRequest $request, CompleteOnboarding $completeOnboarding): JsonResponse
    {
        $added = $completeOnboarding->execute($request->user(), $request->names());

        return new JsonResponse([
            'message' => $added === 0 ? 'Esses hábitos já estão na sua lista.' : 'Hábitos adicionados à sua lista.',
            'data' => ['added' => $added],
        ]);
    }

    public function skip(Request $request, CompleteOnboarding $completeOnboarding): JsonResponse
    {
        $completeOnboarding->execute($request->user());

        return new JsonResponse(['message' => 'Você pode escolher seus hábitos depois.']);
    }
}
