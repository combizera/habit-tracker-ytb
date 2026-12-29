<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;

function fakeProvider(string $provider, array $raw): void
{
    $user = (new ProviderUser)->setRaw($raw)->map([
        'id' => $raw['id'] ?? '123',
        'name' => $raw['name'] ?? null,
        'nickname' => $raw['login'] ?? null,
        'email' => $raw['email'] ?? null,
    ]);

    Socialite::shouldReceive('driver')->with($provider)->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn($user);
}

test('the redirect goes to the provider', function (string $provider, string $host) {
    config(["services.{$provider}.client_id" => 'client', "services.{$provider}.client_secret" => 'secret']);

    $location = $this->get("/auth/{$provider}/redirect")->assertRedirect()->headers->get('Location');

    expect(parse_url($location, PHP_URL_HOST))->toBe($host);
})->with([
    ['github', 'github.com'],
    ['google', 'accounts.google.com'],
]);

test('a new person gets an account and is logged in', function (string $provider) {
    fakeProvider($provider, ['name' => 'Ana', 'email' => 'ana@example.com', 'email_verified' => true]);

    $this->get("/auth/{$provider}/callback")->assertRedirect(route('habits.index'));

    $user = User::query()->sole();

    expect($user->name)->toBe('Ana')->and($user->email)->toBe('ana@example.com');
    $this->assertAuthenticatedAs($user);
})->with(['github', 'google']);

test('a person with an account is logged in to it', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);
    fakeProvider('google', ['name' => 'Ana', 'email' => 'ana@example.com', 'email_verified' => true]);

    $this->get('/auth/google/callback')->assertRedirect(route('habits.index'));

    $this->assertDatabaseCount('users', 1);
    $this->assertAuthenticatedAs($user);
});

test('the email case of the provider does not create a second account', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);
    fakeProvider('google', ['name' => 'Ana', 'email' => 'Ana@Example.com', 'email_verified' => true]);

    $this->get('/auth/google/callback')->assertRedirect(route('habits.index'));

    $this->assertDatabaseCount('users', 1);
    $this->assertAuthenticatedAs($user);
});

test('a provider account without an email is refused', function () {
    fakeProvider('github', ['name' => 'Ana', 'login' => 'ana', 'email' => null]);

    $this->get('/auth/github/callback')->assertRedirect(route('login'))->assertSessionHas('error');

    $this->assertGuest();
    $this->assertDatabaseEmpty('users');
});
