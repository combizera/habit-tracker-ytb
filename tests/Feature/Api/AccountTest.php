<?php

declare(strict_types=1);

use App\Models\Habit;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

test('a person creates an account with the code of the email and is already signed in', function () {
    Mail::fake();

    $this->postJson('/api/v1/email-code', ['email' => 'Ana@Example.com'])->assertOk()
        ->assertExactJson(['success' => true, 'message' => 'Código enviado.']);
    $code = sentCode('ana@example.com');

    $this->postJson('/api/v1/email-code/check', ['email' => 'ana@example.com', 'code' => $code])->assertOk()
        ->assertExactJson(['success' => true, 'data' => ['has_account' => false]]);

    $response = $this->postJson('/api/v1/register', [
        'name' => 'Ana', 'email' => 'ana@example.com', 'code' => $code, 'password' => 'secret-password', 'password_confirmation' => 'secret-password',
    ])->assertCreated()
        ->assertJsonPath('message', 'Sua conta foi criada.')
        ->assertJsonPath('data', ['id' => User::sole()->id, 'name' => 'Ana', 'email' => 'ana@example.com', 'needs_onboarding' => true]);

    $this->withToken($response->json('token'))->getJson('/api/v1/account')->assertOk()
        ->assertExactJson(['success' => true, 'data' => $response->json('data')]);
});

test('who has an account changes the password with the code, and the old tokens end', function () {
    $user = User::factory()->create(['email' => 'ana@example.com', 'name' => 'Ana Souza']);
    $user->createToken('app');
    $data = signUp();
    unset($data['name']);

    $this->postJson('/api/v1/email-code/check', $data)->assertOk()->assertJsonPath('data.has_account', true);
    $this->postJson('/api/v1/register', $data)->assertCreated()
        ->assertJsonPath('message', 'Senha nova salva.')
        ->assertJsonPath('data.name', 'Ana Souza');

    $this->assertDatabaseCount('personal_access_tokens', 1);
    $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'password'])->assertUnauthorized();
    $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'secret-password'])->assertCreated();
});

test('an invalid sign up is refused in portuguese', function (array $change, string $field, string $message) {
    $this->postJson('/api/v1/register', signUp($change))->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors([$field => $message]);

    $this->assertDatabaseEmpty('users');
})->with([
    'wrong code' => [['code' => '000000'], 'code', 'Código errado ou vencido. Confira o e-mail mais recente ou peça outro código.'],
    'no code' => [['code' => null], 'code', 'Digite o código que enviamos.'],
    'no name' => [['name' => ''], 'name', 'O campo nome é obrigatório.'],
    'email too long' => [['email' => str_repeat('a', 60).'@'.str_repeat(str_repeat('b', 60).'.', 4).'com'], 'email', 'O e-mail deve ter no máximo 255 caracteres.'],
    'other confirmation' => [['password_confirmation' => 'another'], 'password', 'As senhas não coincidem.'],
    'password is a list' => [
        ['password' => range(1, 8), 'password_confirmation' => range(1, 8)], 'password', 'A senha deve ser um texto válido.',
    ],
]);

test('without the right code nobody finds out if an email has an account', function () {
    Mail::fake();
    User::factory()->create(['email' => 'ana@example.com']);

    $answers = collect(['ana@example.com', 'bia@example.com'])->map(fn (string $email): array => [
        $this->postJson('/api/v1/email-code', ['email' => $email])->json(),
        $this->postJson('/api/v1/email-code/check', ['email' => $email, 'code' => '000000'])->json(),
        $this->postJson('/api/v1/register', ['email' => $email, 'code' => '000000', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'])->json(),
    ]);

    expect($answers[0])->toBe($answers[1]);
});

test('the login says who entered, and extra fields do not break it', function () {
    User::factory()->create(['email' => 'ana@example.com', 'name' => 'Ana']);

    $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'password', 'remember' => true])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Ana')
        ->assertJsonMissingPath('data.password');
});

test('a login with a list instead of text is refused', function (string $field) {
    $this->postJson('/api/v1/login', ['email' => 'ana@example.com', 'password' => 'password', $field => range(1, 8)])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with(['email', 'password']);

test('a token in use never ends, and one forgotten for 90 days does', function () {
    $token = User::factory()->create()->createToken('app')->plainTextToken;
    $open = function () use ($token) {
        auth()->forgetGuards();

        return $this->withToken($token)->getJson('/api/v1/account');
    };

    foreach (range(1, 3) as $ignored) {
        $this->travel(89)->days();
        $open()->assertOk();
    }

    $this->travel(90)->days();
    $open()->assertUnauthorized();
});

test('deleting the account asks for the email and removes everything of the person only', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);
    $user->habits()->create(['name' => 'Ler'])->habitLogs()->create(['user_id' => $user->id, 'completed_at' => '2026-03-10']);
    $token = $user->createToken('app')->plainTextToken;
    $other = User::factory()->create();
    $other->habits()->create(['name' => 'Nadar']);
    $other->createToken('app');

    foreach ([[], ['email' => $other->email]] as $wrong) {
        $this->withToken($token)->deleteJson('/api/v1/account', $wrong)->assertUnprocessable()->assertJsonValidationErrors('email');
    }
    $this->assertDatabaseCount('users', 2);

    $this->withToken($token)->deleteJson('/api/v1/account', ['email' => 'Ana@example.com'])
        ->assertOk()->assertExactJson(['success' => true, 'message' => 'Sua conta foi excluída.']);

    expect(User::sole()->is($other))->toBeTrue()->and(Habit::sole()->name)->toBe('Nadar');
    $this->assertDatabaseEmpty('habit_logs');
    $this->assertDatabaseCount('personal_access_tokens', 1);

    auth()->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/account')->assertUnauthorized();
});

test('the onboarding adds the chosen habits once, and the suggestions do not repeat them', function () {
    Sanctum::actingAs(User::factory()->newcomer()->create());
    $this->getJson('/api/v1/onboarding')->assertOk()
        ->assertExactJson(['success' => true, 'data' => ['needs_onboarding' => true, 'suggestions' => Habit::SUGGESTIONS]]);

    $choice = ['habits' => [Habit::SUGGESTIONS[0]], 'name' => 'Nadar'];
    $this->postJson('/api/v1/onboarding', $choice)->assertOk()->assertJsonPath('data.added', 2);
    $this->postJson('/api/v1/onboarding', $choice)->assertOk()->assertJsonPath('data.added', 0);

    $this->assertDatabaseCount('habits', 2);
    $this->getJson('/api/v1/onboarding')->assertJsonPath('data', [
        'needs_onboarding' => false, 'suggestions' => array_slice(Habit::SUGGESTIONS, 1),
    ]);
});

test('the onboarding can be skipped, and needs a choice when it is not', function () {
    Sanctum::actingAs(User::factory()->newcomer()->create());

    $this->postJson('/api/v1/onboarding')->assertUnprocessable()->assertJsonValidationErrors('habits');
    $this->postJson('/api/v1/onboarding', ['habits' => 'Ler'])->assertJsonValidationErrors(['habits' => 'Envie os hábitos em uma lista.']);
    $this->getJson('/api/v1/account')->assertJsonPath('data.needs_onboarding', true);

    $this->postJson('/api/v1/onboarding/skip')->assertOk()->assertJsonPath('success', true);
    $this->getJson('/api/v1/account')->assertJsonPath('data.needs_onboarding', false);
});
