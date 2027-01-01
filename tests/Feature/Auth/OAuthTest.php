<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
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

test('the social login does not change an account that already exists', function () {
    $user = User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com']);
    fakeProvider('google', ['name' => 'Ana', 'email' => 'ana@example.com', 'email_verified' => true]);

    $this->get('/auth/google/callback')->assertRedirect(route('habits.index'));

    expect($user->fresh()->password)->toBe($user->password)
        ->and($user->fresh()->name)->toBe('Ana Souza');
});

test('a google email that is not verified is refused', function (array $raw) {
    User::factory()->create(['email' => 'ana@example.com']);
    fakeProvider('google', ['name' => 'Ana', 'email' => 'ana@example.com', ...$raw]);

    $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('error');

    $this->assertGuest();
})->with([
    'not verified' => [['email_verified' => false]],
    'without the information' => [[]],
]);

test('a provider account without a name uses the nickname', function () {
    fakeProvider('github', ['name' => null, 'login' => 'ana', 'email' => 'ana@example.com']);

    $this->get('/auth/github/callback')->assertRedirect(route('habits.index'));

    expect(User::query()->sole()->name)->toBe('ana');
});

test('who gives up or has a problem in the provider goes back to the login', function () {
    $this->get('/auth/github/callback?error=access_denied')->assertRedirect(route('login'))->assertSessionHas('error');
    $this->get('/auth/github/callback?code=abc&state=wrong')->assertRedirect(route('login'))->assertSessionHas('error');

    $this->assertGuest();
});

test('an unknown provider is not found', function () {
    $this->get('/auth/facebook/redirect')->assertNotFound();
    $this->get('/auth/facebook/callback')->assertNotFound();
});

test('who signed up with the email of another person loses the access when the owner arrives', function () {
    $user = User::factory()->unverified()->create(['email' => 'ana@example.com', 'remember_token' => 'old']);
    $user->createToken('app');
    fakeProvider('google', ['name' => 'Ana', 'email' => 'ana@example.com', 'email_verified' => true]);

    $this->get('/auth/google/callback')->assertRedirect(route('habits.index'));

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseEmpty('personal_access_tokens');
    expect($user->refresh()->email_verified_at)->not->toBeNull()
        ->and($user->remember_token)->not->toBe('old')
        ->and(Hash::check('password', $user->password))->toBeFalse();
});

test('a new account from the social login already has a proved email', function () {
    fakeProvider('github', ['name' => 'Ana', 'email' => 'ana@example.com']);

    $this->get('/auth/github/callback');

    expect(User::query()->sole()->email_verified_at)->not->toBeNull();
});
