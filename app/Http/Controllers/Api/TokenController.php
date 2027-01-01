<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\SavePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\SavePasswordRequest;
use App\Http\Requests\SocialLoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\AppLoginCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TokenController extends Controller
{
    public function register(SavePasswordRequest $request, SavePassword $savePassword): JsonResponse
    {
        $user = $savePassword->execute(...$request->safe()->only(['email', 'name', 'password']) + ['name' => null]);

        return $this->signedIn($request, $user, $user->wasRecentlyCreated ? 'Sua conta foi criada.' : 'Senha nova salva.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        // Without a session, because the token is what keeps the person signed in
        if (! Auth::once($request->safe()->only(['email', 'password']))) {
            return new JsonResponse(['message' => 'E-mail ou senha incorretos.'], Response::HTTP_UNAUTHORIZED);
        }

        return $this->signedIn($request, Auth::user(), 'Você entrou na sua conta.');
    }

    /**
     * The last step of GitHub and Google in the app, which started in the browser.
     */
    public function social(SocialLoginRequest $request): JsonResponse
    {
        $user = AppLoginCode::user($request->validated('code'), $request->validated('verifier'));

        return $user === null
            ? new JsonResponse(['message' => SocialLoginRequest::REFUSED], Response::HTTP_UNAUTHORIZED)
            : $this->signedIn($request, $user, 'Você entrou na sua conta.');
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
