<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\DeleteAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteAccountRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function destroy(DeleteAccountRequest $request, DeleteAccount $deleteAccount): JsonResponse
    {
        $deleteAccount->execute($request->user());

        return new JsonResponse(['message' => 'Sua conta foi excluída.']);
    }
}
