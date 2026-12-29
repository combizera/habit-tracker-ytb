<?php

use App\Models\User;

beforeEach(function () {
    User::factory()->create(['email' => 'ana@example.com']);
});

test('the login stops after five attempts in a minute, even with the right password', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'wrong-password']);
    }

    $this->from('/login')
        ->post('/login', ['email' => 'Ana@Example.com', 'password' => 'password'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente de novo em um minuto.']);
    $this->assertGuest();

    $this->travel(61)->seconds();
    $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertRedirect(route('habits.index'));
});

test('the api login shares the limit with the site', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'wrong-password']);
    }

    $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertTooManyRequests()
        ->assertJson(['success' => false]);
});

test('one address cannot try many accounts', function () {
    foreach (range(1, 20) as $attempt) {
        $this->postJson('/api/v1/login', ['email' => "user{$attempt}@example.com", 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertTooManyRequests();
});

test('an email that is not text is refused without an error', function () {
    $this->post('/login', ['email' => ['ana@example.com'], 'password' => 'password'])->assertSessionHasErrors('email');
});

test('the sign up stops after ten attempts in a minute', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post('/cadastro', ['email' => 'ana@example.com'])->assertSessionHasErrors('email');
    }

    $this->post('/cadastro', [
        'name' => 'Bia',
        'email' => 'bia@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente de novo em um minuto.']);

    $this->assertDatabaseCount('users', 1);
});
