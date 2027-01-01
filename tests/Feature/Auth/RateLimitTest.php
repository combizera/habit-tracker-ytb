<?php

use App\Models\User;
use Illuminate\Support\Facades\Mail;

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

test('the code stops after ten attempts in a minute', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post('/codigo/conferir', ['email' => 'bia@example.com', 'code' => '000000'])->assertSessionHasErrors('code');
    }

    $this->post('/senha', signUp(['email' => 'bia@example.com']))
        ->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente de novo em um minuto.']);

    $this->assertDatabaseCount('users', 1);
});

test('one email does not receive more than six codes in an hour, and one address does not ask for more than thirty', function () {
    Mail::fake();

    foreach (range(1, 6) as $attempt) {
        $this->postJson('/api/v1/email-code', ['email' => 'bia@example.com'])->assertOk();
        $this->travel(61)->seconds();
    }
    $this->postJson('/api/v1/email-code', ['email' => 'Bia@Example.com'])->assertTooManyRequests()
        ->assertExactJson(['success' => false, 'message' => 'Muitos códigos pedidos. Tente de novo em uma hora.']);

    foreach (range(1, 24) as $number) {
        $this->postJson('/api/v1/email-code', ['email' => "user{$number}@example.com"])->assertOk();
    }
    $this->postJson('/api/v1/email-code', ['email' => 'carla@example.com'])->assertTooManyRequests();

    Mail::assertSentCount(30);
});
