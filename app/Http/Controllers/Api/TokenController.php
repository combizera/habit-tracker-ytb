<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TokenController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::query()->create($request->safe()->only(['name', 'email', 'password']));

        return $this->signedIn($request, $user, 'Sua conta foi criada.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        // Without a session, because the token is what keeps the person signed in
        if (! Auth::once($request->safe()->only(['email', 'password']))) {
            return new JsonResponse(['message' => 'E-mail ou senha incorretos.'], Response::HTTP_UNAUTHORIZED);
        }

        return $this->signedIn($request, Auth::user(), 'Você entrou na sua conta.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return new JsonResponse(['message' => 'Você saiu da conta.']);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return new JsonResponse(['message' => 'Você saiu da conta em todos os aparelhos.']);
    }

    private function signedIn(Request $request, User $user, string $message): JsonResponse
    {
        return new JsonResponse([
            'message' => $message,
            'token' => $user->createToken('app')->plainTextToken,
            'data' => UserResource::make($user)->resolve($request),
        ], Response::HTTP_CREATED);
    }
}
