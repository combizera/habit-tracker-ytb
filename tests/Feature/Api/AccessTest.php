<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('every private route needs a token, and always answers in json', function (string $method, string $uri) {
    // Without the Accept header, which would redirect to the login page
    $this->call($method, $uri)->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
})->with([
    ['GET', '/api/v1/habits'],
    ['POST', '/api/v1/habits'],
    ['GET', '/api/v1/habits/1'],
    ['PUT', '/api/v1/habits/1'],
    ['DELETE', '/api/v1/habits/1'],
    ['PUT', '/api/v1/habits/1/log'],
    ['GET', '/api/v1/days'],
    ['GET', '/api/v1/history'],
    ['GET', '/api/v1/account'],
    ['DELETE', '/api/v1/account'],
    ['GET', '/api/v1/onboarding'],
    ['POST', '/api/v1/onboarding'],
    ['POST', '/api/v1/onboarding/skip'],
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

test('every answer says if it worked', function () {
    config(['app.debug' => false]);
    Route::middleware('api')->get('/api/broken', fn () => throw new RuntimeException('secret detail'));
    $user = User::factory()->create();
    $login = fn (string $password) => $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => $password]);

    $login('wrong-password')->assertUnauthorized()->assertExactJson(['success' => false, 'message' => 'E-mail ou senha incorretos.']);
    $login('')->assertUnprocessable()->assertJsonPath('success', false)->assertJsonValidationErrors('password');
    $login('password')->assertCreated()->assertJsonPath('success', true);

    $this->getJson('/api/nothing')->assertNotFound()->assertExactJson(['success' => false, 'message' => 'Não encontrado.']);
    $this->getJson('/api/v1/login')->assertMethodNotAllowed()->assertHeader('Allow', 'POST')->assertJsonPath('success', false);
    $this->getJson('/api/broken')->assertInternalServerError()->assertJsonPath('success', false)->assertDontSee('secret detail');
});

test('the site does not get the format of the api', function () {
    $this->get('/nothing')->assertNotFound()->assertSee('Página não encontrada');
    $this->postJson('/login')->assertUnprocessable()->assertJsonMissingPath('success');
});

test('with many errors the message is the first one, all in portuguese', function () {
    $this->postJson('/api/v1/login')->assertUnprocessable()->assertExactJson([
        'success' => false,
        'message' => 'O campo e-mail é obrigatório.',
        'errors' => [
            'email' => ['O campo e-mail é obrigatório.'],
            'password' => ['O campo senha é obrigatório.'],
        ],
    ]);
});
