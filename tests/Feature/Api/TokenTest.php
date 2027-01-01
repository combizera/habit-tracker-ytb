<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'ana@example.com']);
});

test('the ping answers', function () {
    $this->getJson('/api/ping')->assertOk()->assertExactJson(['success' => true, 'message' => 'pong']);
});

test('the right password returns a token that works', function () {
    $token = $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertCreated()
        ->json('token');

    $this->flushSession();
    auth()->forgetGuards();

    $this->withToken($token)->postJson('/api/v1/logout')->assertOk();

    $this->assertDatabaseEmpty('personal_access_tokens');
});

test('the wrong password returns no token', function () {
    $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'wrong-password'])
        ->assertUnauthorized();

    $this->assertDatabaseEmpty('personal_access_tokens');
});

test('logout all removes every token of the user', function () {
    $this->user->createToken('phone');
    $token = $this->user->createToken('laptop')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/logout-all')->assertOk();

    $this->assertDatabaseEmpty('personal_access_tokens');
});

test('the logout needs a token', function () {
    $this->postJson('/api/v1/logout')->assertUnauthorized();
});

test('the email case does not matter', function () {
    $this->postJson('/api/v1/login', ['email' => 'Ana@Example.com', 'password' => 'password'])
        ->assertCreated();
});
