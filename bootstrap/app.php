<?php

use App\Http\Middleware\AddSuccessToApi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First of all, to also reach the errors that happen before a route is found
        $middleware->prepend(AddSuccessToApi::class);
        // A new password signs out the other devices
        $middleware->authenticateSessions();
        $middleware->redirectUsersTo(fn () => route('habits.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Also for a client that forgets the Accept header
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson()
        );

        // The default messages are in English, and the one of the 404 has the name of the model
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            // Laravel adds "(and 2 more errors)" to the first one
            if ($exception instanceof ValidationException && $response instanceof JsonResponse && $request->is('api/*')) {
                return $response->setData(['message' => $exception->validator->errors()->first(), 'errors' => $exception->errors()]);
            }

            $message = match ($response->getStatusCode()) {
                Response::HTTP_UNAUTHORIZED => 'Entre na sua conta para continuar.',
                Response::HTTP_FORBIDDEN => 'Você não tem acesso a isso.',
                Response::HTTP_NOT_FOUND => 'Não encontrado.',
                Response::HTTP_METHOD_NOT_ALLOWED => 'Esta rota não aceita esse método.',
                Response::HTTP_INTERNAL_SERVER_ERROR => config('app.debug') ? null : 'Algo deu errado. Tente de novo em alguns minutos.',
                default => null,
            };

            return $message !== null && $request->is('api/*')
                ? new JsonResponse(['message' => $message], $response->getStatusCode(), $response->headers->all())
                : $response;
        });
    })->create();
