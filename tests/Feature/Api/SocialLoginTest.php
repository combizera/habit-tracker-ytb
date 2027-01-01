<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\AppLoginCode;
use Illuminate\Support\Facades\Crypt;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;

beforeEach(function () {
    $this->verifier = str_repeat('verifier-', 6);
    $this->challenge = rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '=');
    config(['services.google.client_id' => 'client', 'services.google.client_secret' => 'secret']);

    // The app opens the browser, and the person comes back from Google
    $this->comeBack = function (array $raw = ['email_verified' => true], string $query = ''): array {
        $this->get("/auth/google/redirect?challenge={$this->challenge}")->assertRedirectContains('accounts.google.com');

        Socialite::shouldReceive('driver->user')->andReturn((new ProviderUser)->setRaw($raw)->map([
            'id' => '1', 'name' => 'Ana', 'email' => 'Ana@Example.com',
        ]));
        $location = $this->get("/auth/google/callback{$query}")->assertRedirect()->headers->get('Location');
        expect($location)->toStartWith('habittracker://auth?');
        parse_str(parse_url($location, PHP_URL_QUERY), $answer);

        return $answer;
    };
});

test('a person enters the app with google', function () {
    ['code' => $code] = ($this->comeBack)();
    $this->assertGuest('web');

    $response = $this->postJson('/api/v1/social-login', ['code' => $code, 'verifier' => $this->verifier])->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.email', 'ana@example.com')
        ->assertJsonPath('data.needs_onboarding', true);

    $this->withToken($response->json('token'))->getJson('/api/v1/account')->assertOk()->assertJsonPath('data.name', 'Ana');
});

test('the code is useless without the verifier of the phone, and after a minute', function () {
    ['code' => $code] = ($this->comeBack)();

    $this->postJson('/api/v1/social-login', ['code' => $code, 'verifier' => str_repeat('a', 43)])->assertUnauthorized()
        ->assertExactJson(['success' => false, 'message' => 'Não deu para entrar. Tente de novo.']);
    $this->postJson('/api/v1/social-login', ['code' => $code])->assertUnprocessable()->assertJsonValidationErrors('verifier');

    $this->travel(61)->seconds();
    $this->postJson('/api/v1/social-login', ['code' => $code, 'verifier' => $this->verifier])->assertUnauthorized();

    $this->assertDatabaseEmpty('personal_access_tokens');
});

test('a made up code is refused', function (string $code) {
    $this->postJson('/api/v1/social-login', ['code' => $code, 'verifier' => $this->verifier])->assertUnauthorized();
})->with([
    'text' => fn () => 'abc',
    'something else from the app' => fn () => Crypt::encrypt(['user' => 1]),
    'not a list' => fn () => Crypt::encrypt('1'),
]);

test('a code of an account that was deleted is refused', function () {
    $user = User::factory()->create();
    $code = AppLoginCode::for($user, $this->challenge);
    $user->delete();

    $this->postJson('/api/v1/social-login', ['code' => $code, 'verifier' => $this->verifier])->assertUnauthorized();
});

test('the app knows when the person gives up or has no proved email', function (array $raw, string $query, string $error) {
    expect(($this->comeBack)($raw, $query))->toHaveKey('error', $error)->toHaveKey('message')->not->toHaveKey('code');

    $this->assertDatabaseEmpty('users');
})->with([
    'gives up' => [['email_verified' => true], '?error=access_denied', 'cancelled'],
    'email not proved' => [[], '', 'unverified_email'],
]);

test('an invalid challenge does not start', function (string $challenge) {
    $this->get("/auth/google/redirect?challenge={$challenge}")->assertNotFound();
})->with(['', 'short', str_repeat('!', 43)]);

test('a try left in the app does not change the next login on the site', function () {
    $this->get("/auth/google/redirect?challenge={$this->challenge}");
    $this->get('/auth/google/redirect');
    Socialite::shouldReceive('driver->user')->andReturn((new ProviderUser)->setRaw(['email_verified' => true])->map([
        'id' => '1', 'name' => 'Ana', 'email' => 'ana@example.com',
    ]));

    $this->get('/auth/google/callback')->assertRedirect(route('habits.index'));

    $this->assertAuthenticatedAs(User::sole(), 'web');
});
