<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn () => route('habits.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Also for a client that forgets the Accept header
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson()
        );

        // The default message has the name of the model
        $exceptions->render(fn (NotFoundHttpException $exception, Request $request): ?JsonResponse => $request->is('api/*')
            ? new JsonResponse(['message' => 'Não encontrado.'], Response::HTTP_NOT_FOUND)
            : null);
    })->create();
