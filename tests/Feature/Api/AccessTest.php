<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('every habit route needs a token, and always answers in json', function (string $method, string $uri) {
    // Without the Accept header, which would redirect to the login page
    $this->call($method, $uri)->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
})->with([
    ['GET', '/api/v1/habits'],
    ['POST', '/api/v1/habits'],
    ['GET', '/api/v1/habits/1'],
    ['PUT', '/api/v1/habits/1'],
    ['DELETE', '/api/v1/habits/1'],
]);

test('a token opens the habits, and stops when it is removed', function () {
    $user = User::factory()->create();
    $token = $user->createToken('phone')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/habits')->assertOk();

    $user->tokens()->delete();
    auth()->forgetGuards();

    $this->withToken($token)->getJson('/api/v1/habits')->assertUnauthorized();
});

test('the api does not take the route names of the site', function () {
    expect(route('habits.index', absolute: false))->toBe('/dashboard/habits')
        ->and(Route::has('api.habits.index'))->toBeTrue();
});
