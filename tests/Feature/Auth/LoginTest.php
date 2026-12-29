<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create(['email' => 'ana@example.com']);
});

test('a user logs in with the right password', function () {
    $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertRedirect(route('habits.index'));

    $this->assertAuthenticatedAs($this->user);
});

test('a user does not log in with the wrong password', function () {
    $this->post('/login', ['email' => 'ana@example.com', 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('remember me creates the remember cookie', function () {
    $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password', 'remember' => 'on'])
        ->assertRedirect(route('habits.index'))
        ->assertCookie(auth()->guard()->getRecallerName());
});

test('a user logs out', function () {
    $this->actingAs($this->user)
        ->post('/logout')
        ->assertRedirect(route('index'));

    $this->assertGuest();
});

test('logged in users are sent from the login page to the habits', function () {
    $this->actingAs($this->user)
        ->get('/login')
        ->assertRedirect(route('habits.index'));
});

test('the email case does not matter', function () {
    $this->post('/login', ['email' => 'Ana@Example.com', 'password' => 'password'])
        ->assertRedirect(route('habits.index'));

    $this->assertAuthenticatedAs($this->user);
});
