<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\SendEmailCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckEmailCodeRequest;
use App\Http\Requests\EmailCodeRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class EmailCodeController extends Controller
{
    public function send(EmailCodeRequest $request, SendEmailCode $sendEmailCode): JsonResponse
    {
        return new JsonResponse(['message' => $sendEmailCode->execute($request->validated('email'))
            ? 'Código enviado.'
            : 'Já enviamos um código. Espere um minuto para pedir outro.']);
    }

    public function check(CheckEmailCodeRequest $request): JsonResponse
    {
        return new JsonResponse(['data' => [
            'has_account' => User::query()->where('email', $request->validated('email'))->exists(),
        ]]);
    }
}
