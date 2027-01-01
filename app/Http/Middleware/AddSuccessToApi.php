<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Every answer of the API says if it worked, also the errors and the routes still to come. */
class AddSuccessToApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('api/*') && $response instanceof JsonResponse) {
            $response->setData(['success' => $response->isSuccessful(), ...(array) $response->getData()]);
        }

        return $response;
    }
}
