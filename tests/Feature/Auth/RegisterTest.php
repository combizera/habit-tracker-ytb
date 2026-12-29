<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

function registration(array $overrides = []): array
{
    return [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        ...$overrides,
    ];
}

test('a visitor creates an account and is logged in', function () {
    $this->post('/cadastro', registration())
        ->assertRedirect(route('habits.index'));

    $user = User::query()->sole();

    expect($user->email)->toBe('ana@example.com')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('an email that is already in use is refused', function () {
    User::factory()->create(['email' => 'ana@example.com']);

    $this->post('/cadastro', registration())->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('the password has to be confirmed', function () {
    $this->post('/cadastro', registration(['password_confirmation' => 'something-else']))
        ->assertSessionHasErrors('password');

    $this->assertDatabaseEmpty('users');
});
