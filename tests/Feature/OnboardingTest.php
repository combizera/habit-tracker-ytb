<?php

declare(strict_types=1);

use App\Models\Habit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->user = User::factory()->newcomer()->create(['name' => 'Ana Souza']);
    $this->actingAs($this->user);
});

test('guests are sent to the login page', function () {
    auth()->logout();

    $this->get('/boas-vindas')->assertRedirect(route('login'));
    $this->post('/boas-vindas', ['name' => 'Ler'])->assertRedirect(route('login'));
    $this->post('/boas-vindas/pular')->assertRedirect(route('login'));
});

test('a new account goes through the onboarding', function () {
    auth()->logout();

    $this->followingRedirects()->post('/cadastro', [
        'name' => 'Bia Lima', 'email' => 'bia@example.com', 'password' => 'secret-password', 'password_confirmation' => 'secret-password',
    ])->assertOk()->assertSee('Oi, Bia!')->assertSee('Beber água')->assertSee('Pular por enquanto')->assertDontSee('Você já tem');
});

test('the chosen habits and the own one are ready to be marked', function () {
    $this->followingRedirects()
        ->post('/boas-vindas', ['habits' => ['Beber água', 'Dormir cedo'], 'name' => ' Tocar violão '])
        ->assertOk()
        ->assertSeeInOrder(['Beber água', 'Dormir cedo', 'Tocar violão']);

    expect($this->user->fresh()->onboarded_at)->not->toBeNull()
        ->and($this->user->habits()->count())->toBe(3);
});

test('sending twice or repeating a name creates each habit once', function () {
    $data = ['habits' => ['Beber água'], 'name' => 'beber ÁGUA'];

    $this->post('/boas-vindas', $data)->assertSessionHas('success', 'Tudo pronto! Marque o que você já fez hoje.');
    $this->post('/boas-vindas', $data)->assertSessionHas('warning', 'Esses hábitos já estão na sua lista.');

    expect($this->user->habits()->sole()->name)->toBe('Beber água');
});

test('something has to be chosen', function (array $data, string $field) {
    $this->from('/boas-vindas')->post('/boas-vindas', $data)->assertRedirect('/boas-vindas')->assertSessionHasErrors($field);

    expect($this->user->fresh()->onboarded_at)->toBeNull();
    $this->assertDatabaseEmpty('habits');
})->with([
    'nothing' => [[], 'habits'],
    'only spaces' => [['name' => '   '], 'habits'],
    'not a suggestion' => [['habits' => ['Hack']], 'habits.0'],
    'not a list' => [['habits' => 'Beber água'], 'habits'],
    'not text' => [['name' => ['Ler']], 'name'],
    'too long' => [['name' => str_repeat('a', 256)], 'name'],
]);

test('who skips gets the empty list and does not see it again', function () {
    $this->post('/boas-vindas/pular')->assertRedirect(route('habits.index'));

    $this->get('/dashboard/habits')->assertOk()->assertSee('Ver sugestões de hábitos');
    $this->assertDatabaseEmpty('habits');
});

test('who left in the middle sees it again, and who has habits does not', function () {
    $this->get('/dashboard/habits')->assertRedirect(route('onboarding.show'));

    $this->user->habits()->create(['name' => 'Ler']);

    $this->get('/dashboard/habits')->assertOk();
});

test('doing it again only adds habits', function () {
    $this->post('/boas-vindas', ['habits' => ['Beber água']]);
    $habit = $this->user->habits()->sole();
    $onboardedAt = $this->user->fresh()->onboarded_at;
    $this->travel(3)->days();

    $this->get('/conta')->assertSee(route('onboarding.show'));
    $this->get('/boas-vindas')->assertOk()
        ->assertDontSee('value="Beber água"', false)->assertSee('value="Dormir cedo"', false)
        ->assertDontSee('Pular por enquanto')->assertSee('Voltar sem adicionar');
    $this->get('/boas-vindas')->assertSeeInOrder(['Você já tem (1)', 'Beber água', 'Sugestões']);
    $this->post('/boas-vindas', ['habits' => ['Dormir cedo']])->assertSessionHas('success', '1 hábito adicionado à sua lista.');

    expect($this->user->habits()->pluck('name')->all())->toBe(['Beber água', 'Dormir cedo'])
        ->and($habit->fresh()->created_at->equalTo($habit->created_at))->toBeTrue()
        ->and($this->user->fresh()->onboarded_at->equalTo($onboardedAt))->toBeTrue();
});

test('it still works for who has every suggestion', function () {
    foreach (Habit::SUGGESTIONS as $name) {
        $this->user->habits()->create(['name' => $name]);
    }

    $this->get('/boas-vindas')->assertOk()->assertDontSee('name="habits[]"', false)->assertSee('Crie o seu');
});

test('accounts from before the onboarding count as done', function () {
    $migration = require database_path('migrations/2027_01_01_160000_add_onboarded_at_to_users_table.php');
    $migration->down();
    $migration->up();

    expect(DB::table('users')->whereNull('onboarded_at')->count())->toBe(0);
});
