<?php

declare(strict_types=1);

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com']);
    $this->actingAs($this->user);
});

function addHabitWithLog(User $user): void
{
    $habit = $user->habits()->create(['name' => 'Ler']);
    $habit->habitLogs()->create(['user_id' => $user->id, 'completed_at' => '2026-03-10']);
    $user->createToken('auth');
}

test('guests cannot open nor delete an account', function () {
    auth()->logout();

    $this->get('/conta')->assertRedirect(route('login'));
    $this->delete('/conta', ['email' => 'ana@example.com'])->assertRedirect(route('login'));

    $this->assertModelExists($this->user);
});

test('the account page shows the data of the user', function () {
    $this->get('/conta')->assertOk()->assertSee('Ana')->assertSee('ana@example.com')->assertDontSee('data-dialog-starts-open', false);
});

test('deleting the account removes everything of the user and nothing of the others', function () {
    $other = User::factory()->create();
    addHabitWithLog($this->user);
    addHabitWithLog($other);

    $this->delete('/conta', ['email' => 'ana@example.com'])
        ->assertRedirect(route('index'))
        ->assertSessionHas('success', 'Sua conta foi excluída.');

    $this->assertGuest();
    $this->assertModelMissing($this->user);
    expect(User::query()->sole()->id)->toBe($other->id)
        ->and(Habit::query()->sole()->user_id)->toBe($other->id)
        ->and(HabitLog::query()->sole()->user_id)->toBe($other->id)
        ->and(PersonalAccessToken::query()->sole()->tokenable_id)->toBe($other->id);
});

test('the case and the spaces of the email do not matter', function () {
    $this->delete('/conta', ['email' => ' Ana@Example.com '])->assertRedirect(route('index'));

    $this->assertModelMissing($this->user);
});

test('a wrong email keeps the account', function (mixed $email) {
    User::factory()->create(['email' => 'bia@example.com']);

    $this->from('/conta')->delete('/conta', ['email' => $email])->assertRedirect('/conta')->assertSessionHasErrors('email');

    $this->assertAuthenticatedAs($this->user);
    $this->assertModelExists($this->user);
    expect(User::query()->count())->toBe(2);
})->with(['empty' => '', 'another person' => 'bia@example.com', 'not text' => [['ana@example.com']]]);

test('after a wrong email the dialog opens again with the reason', function () {
    $this->withViewErrors(['email' => 'Este não é o e-mail da sua conta.'])
        ->view('account.show', ['user' => $this->user])
        ->assertSee('data-dialog-starts-open', false)
        ->assertSee('Este não é o e-mail da sua conta.');
});

test('the same email can create a new and empty account', function () {
    addHabitWithLog($this->user);
    $this->delete('/conta', ['email' => 'ana@example.com']);

    $this->post('/cadastro', [
        'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ])->assertRedirect(route('habits.index'));

    expect(User::query()->sole()->habits()->count())->toBe(0);
});

test('the header leads to the habits only where they are not on the screen', function () {
    $link = 'data-header-habits';

    $this->get('/')->assertSee($link, false)->assertSee('Minha conta');
    $this->get('/conta')->assertDontSee($link, false);
    $this->get('/dashboard/habits')->assertDontSee($link, false)->assertSee('Minha conta');

    auth()->logout();
    $this->get('/')->assertDontSee($link, false)->assertDontSee('Minha conta')->assertSee('Criar conta');
});

test('the account menu shows who is signed in and how to sign out', function (string $name, string $initial) {
    $this->user->update(['name' => $name]);

    $this->get('/dashboard/habits')
        ->assertSeeInOrder(['data-menu', $initial, 'ana@example.com', route('account.show'), config('app.repository'), route('auth.logout')], false);

    auth()->logout();
    $this->get('/')->assertDontSee('data-menu', false)->assertSee('Entrar');
})->with(['accent' => ['érica', 'É'], 'no name' => ['', 'A']]);
