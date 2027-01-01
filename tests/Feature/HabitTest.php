<?php

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('guests are sent to the login page', function (string $uri) {
    auth()->logout();

    $this->get($uri)->assertRedirect(route('login'));
})->with(['/dashboard/habits', '/dashboard/habits/dia/2026-03-10', '/dashboard/habits/configurar', '/dashboard/habits/historico']);

test('the pages list only the habits of the user', function (string $uri) {
    $this->user->habits()->create(['name' => 'Ler']);
    User::factory()->create()->habits()->create(['name' => 'Nadar']);

    $this->get($uri)->assertOk()->assertSee('Ler')->assertDontSee('Nadar');
})->with(['/dashboard/habits', '/dashboard/habits/configurar', '/dashboard/habits/historico']);

test('a user creates a habit', function () {
    $this->get('/dashboard/habits/create')->assertOk();

    $this->post('/dashboard/habits', ['name' => 'Ler'])->assertRedirect(route('habits.index'));

    expect($this->user->habits()->sole()->name)->toBe('Ler');
});

test('a user cannot repeat a habit name, but two users can use the same one', function () {
    $other = User::factory()->create();
    $this->user->habits()->create(['name' => 'Ler']);

    $this->post('/dashboard/habits', ['name' => 'Ler'])->assertSessionHasErrors('name');
    $this->actingAs($other)->post('/dashboard/habits', ['name' => 'Ler'])->assertSessionHasNoErrors();

    expect(Habit::query()->count())->toBe(2);
});

test('a user renames a habit', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);

    $this->get("/dashboard/habits/{$habit->id}/edit")->assertOk()->assertSee('Ler');
    $this->put("/dashboard/habits/{$habit->id}", ['name' => 'Ler muito'])->assertRedirect(route('habits.settings'));

    expect($habit->refresh()->name)->toBe('Ler muito');
});

test('a user removes a habit and its logs', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $habit->habitLogs()->create(['user_id' => $this->user->id, 'completed_at' => '2026-03-10']);

    $this->delete("/dashboard/habits/{$habit->id}")->assertRedirect(route('habits.settings'));

    $this->assertDatabaseEmpty('habits');
    $this->assertDatabaseEmpty('habit_logs');
});

test('the settings page asks before it removes a habit', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler & "reler"']);

    $this->get('/dashboard/habits/configurar')
        ->assertOk()
        ->assertSee("data-dialog-open=\"delete-habit-{$habit->id}\"", false)
        ->assertSee("<dialog\n  id=\"delete-habit-{$habit->id}\"", false)
        ->assertSee('Excluir “Ler & "reler"”?')
        ->assertSee('Todo o histórico desse hábito também será apagado. Não dá para desfazer.');
});

test('a user cannot touch the habit of another user', function (string $method, string $suffix) {
    $habit = User::factory()->create()->habits()->create(['name' => 'Nadar']);

    $this->call($method, "/dashboard/habits/{$habit->id}{$suffix}", ['name' => 'Ler'])->assertForbidden();

    expect($habit->refresh()->name)->toBe('Nadar');
})->with([
    'edit' => ['GET', '/edit'],
    'update' => ['PUT', ''],
    'delete' => ['DELETE', ''],
    'log' => ['PUT', '/log'],
]);

test('a habit is marked and unmarked, and repeating the request changes nothing', function () {
    $this->travelTo('2026-03-10 22:30:00');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $send = fn (bool $completed) => $this
        ->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-10', 'completed' => $completed])
        ->assertNoContent();

    $send(true);
    $send(true);
    $log = HabitLog::query()->sole();
    expect($log->user_id)->toBe($this->user->id)
        ->and($log->completed_at)->toBe('2026-03-10')
        ->and($habit->fresh()->wasCompletedOn(today()))->toBeTrue();

    $send(false);
    $send(false);
    $this->assertDatabaseEmpty('habit_logs');
});

test('a page left open marks the day it shows, not the day of the click', function () {
    $this->travelTo('2026-03-10 23:59:00');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $this->get('/dashboard/habits')->assertSee('name="date" value="2026-03-10"', false);

    $this->travelTo('2026-03-11 00:01:00');
    $this->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-10', 'completed' => true])->assertNoContent();

    expect(HabitLog::query()->sole()->completed_at)->toBe('2026-03-10');
});

test('a past day shows and saves its own marks', function () {
    $this->travelTo('2026-03-01');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $this->travelTo('2026-03-10');

    $this->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-08', 'completed' => true])->assertNoContent();

    $isMarked = fn (string $uri): bool => preg_match('/<input\s+type="checkbox"[^>]*\schecked/', $this->get($uri)->assertOk()->getContent()) === 1;
    expect($isMarked('/dashboard/habits/dia/2026-03-08'))->toBeTrue()
        ->and($isMarked('/dashboard/habits/dia/2026-03-09'))->toBeFalse()
        ->and($isMarked('/dashboard/habits'))->toBeFalse();

    $this->get('/dashboard/habits/dia/2026-03-08')->assertSee('name="date" value="2026-03-08"', false);
});

test('the arrows go one day at a time, never to the future', function () {
    $this->travelTo('2026-03-01');
    $this->user->habits()->create(['name' => 'Ler']);
    $this->travelTo('2026-03-10');

    $this->get('/dashboard/habits')
        ->assertSee(route('habits.day', '2026-03-09'))->assertDontSee('Próximo dia')->assertDontSee('Voltar para hoje');
    $this->get('/dashboard/habits/dia/2026-03-09')
        ->assertSee('Ontem')->assertSee(route('habits.day', '2026-03-08'))->assertSee('Próximo dia')
        ->assertDontSee('dia/2026-03-10')->assertSee('Voltar para hoje');
    $this->get('/dashboard/habits/dia/2026-03-04')->assertSee(route('habits.day', '2026-03-03'));
    $this->get('/dashboard/habits/dia/2026-03-03')->assertOk()->assertDontSee('Dia anterior');
});

test('a day of another year shows the year', function () {
    $this->travelTo('2026-01-02');

    $this->get('/dashboard/habits/dia/2025-12-31')
        ->assertSee('31 de dezembro de 2025')->assertSee(route('habits.day', '2026-01-01'));
    $this->get('/dashboard/habits/dia/2026-01-01')->assertSee('01 de janeiro')->assertDontSee('janeiro de 2026');
});

test('the last seven days can be marked', function () {
    $this->travelTo('2026-03-01');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $this->travelTo('2026-03-10');

    $this->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-03', 'completed' => true])->assertNoContent();

    expect(HabitLog::query()->sole()->completed_at)->toBe('2026-03-03');
});

test('the address of today goes to the main page', function () {
    $this->travelTo('2026-03-10');

    $this->get('/dashboard/habits/dia/2026-03-10')->assertRedirect(route('habits.index'));
});

test('a day out of range or that does not exist is not found', function (string $date) {
    $this->travelTo('2026-03-10');

    $this->get("/dashboard/habits/dia/{$date}")->assertNotFound();
})->with(['2026-03-11', '2026-03-02', '2026-02-30', '2026-13-01', 'ontem']);

test('a habit does not appear and cannot be marked before the day it was created', function () {
    $this->travelTo('2026-03-08 23:30:00');
    $this->user->habits()->create(['name' => 'Correr']);
    $this->travelTo('2026-03-10 09:00:00');
    $habit = $this->user->habits()->create(['name' => 'Ler']);

    $this->get('/dashboard/habits')->assertSee('Ler')->assertSee('Correr');
    $this->get('/dashboard/habits/dia/2026-03-09')->assertDontSee('Ler')->assertSee('Correr');
    $this->get('/dashboard/habits/dia/2026-03-08')->assertSee('Correr');
    $this->get('/dashboard/habits/dia/2026-03-07')->assertDontSee('Correr')->assertSee('Você ainda não tinha hábitos neste dia');

    $this->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-09', 'completed' => true])
        ->assertUnprocessable()->assertJsonValidationErrors('date');
    $this->assertDatabaseEmpty('habit_logs');
});

test('the arrow does not go back to days without habits', function () {
    $this->travelTo('2026-03-10');
    $this->get('/dashboard/habits')->assertDontSee('Dia anterior');

    $this->travelTo('2026-03-08');
    $this->user->habits()->create(['name' => 'Ler']);
    $this->get('/dashboard/habits')->assertDontSee('Dia anterior');

    $this->travelTo('2026-03-10');
    $this->get('/dashboard/habits')->assertSee('Dia anterior');
    $this->get('/dashboard/habits/dia/2026-03-09')->assertSee('Dia anterior');
    $this->get('/dashboard/habits/dia/2026-03-08')->assertDontSee('Dia anterior');
});

test('a habit without a creation date can be used on every open day', function () {
    $this->travelTo('2026-03-10');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    Habit::query()->whereKey($habit->id)->update(['created_at' => null]);

    $this->get('/dashboard/habits')->assertOk()->assertSee('Ler');
    $this->get('/dashboard/habits/dia/2026-03-03')->assertOk()->assertSee('Ler');
    $this->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-03', 'completed' => true])->assertNoContent();
});

test('a mark older than the habit stays visible and can be removed', function () {
    $this->travelTo('2026-03-10');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $habit->habitLogs()->create(['user_id' => $this->user->id, 'completed_at' => '2026-03-09']);

    $this->get('/dashboard/habits/dia/2026-03-09')->assertSee('Ler');
    $this->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-09', 'completed' => false])->assertNoContent();

    $this->assertDatabaseEmpty('habit_logs');
});

test('unmarking a day keeps the other days and the other habits', function () {
    $this->travelTo('2026-03-10');
    [$read, $run] = [$this->user->habits()->create(['name' => 'Ler']), $this->user->habits()->create(['name' => 'Correr'])];
    foreach ([[$read, '2026-03-09'], [$read, '2026-03-10'], [$run, '2026-03-10']] as [$habit, $day]) {
        $habit->habitLogs()->create(['user_id' => $this->user->id, 'completed_at' => $day]);
    }

    $this->putJson("/dashboard/habits/{$read->id}/log", ['date' => '2026-03-10', 'completed' => false])->assertNoContent();

    expect($read->habitLogs()->pluck('completed_at')->all())->toBe(['2026-03-09'])
        ->and($run->habitLogs()->count())->toBe(1);
});

test('a log with an invalid day or state is refused', function (array $data, string $field) {
    $this->travelTo('2026-03-10');
    $habit = $this->user->habits()->create(['name' => 'Ler']);

    $this->putJson("/dashboard/habits/{$habit->id}/log", $data)->assertUnprocessable()->assertJsonValidationErrors($field);

    $this->assertDatabaseEmpty('habit_logs');
})->with([
    'future' => [['date' => '2026-03-11', 'completed' => true], 'date'],
    'more than seven days ago' => [['date' => '2026-03-02', 'completed' => true], 'date'],
    'not a day' => [['date' => '2026-02-30', 'completed' => true], 'date'],
    'no day' => [['completed' => true], 'date'],
    'no state' => [['date' => '2026-03-10'], 'completed'],
]);

test('a guest cannot mark a habit', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    auth()->logout();

    $this->putJson("/dashboard/habits/{$habit->id}/log", ['date' => '2026-03-10', 'completed' => true])->assertUnauthorized();
});

test('the history shows the first and the last day of the selected year only', function () {
    $this->travelTo('2026-03-10');
    $habit = $this->user->habits()->create(['name' => 'Ler']);

    foreach (['2024-12-31', '2025-01-01', '2025-12-31', '2026-01-01'] as $day) {
        $habit->habitLogs()->create(['user_id' => $this->user->id, 'completed_at' => $day]);
    }

    $logs = $this->get('/dashboard/habits/historico/2025')->assertOk()->viewData('habits')->sole()->habitLogs;

    expect($logs->pluck('completed_at')->sort()->values()->all())->toBe(['2025-01-01', '2025-12-31']);
});

test('the history refuses a year out of range', function () {
    $this->get('/dashboard/habits/historico/2024')->assertNotFound();
});

test('the habits are in alphabetical order, whatever the accents and the case', function (string $uri) {
    foreach (['Zumba', 'ler', 'Água', 'Correr'] as $name) {
        $this->user->habits()->create(['name' => $name]);
    }

    $this->get($uri)->assertOk()->assertSeeInOrder(['Água', 'Correr', 'ler', 'Zumba']);
})->with(['/dashboard/habits', '/dashboard/habits/configurar', '/dashboard/habits/historico']);

test('a habit id that is not a number is not found', function () {
    $this->get('/dashboard/habits/abc/edit')->assertNotFound();
    $this->put('/dashboard/habits/abc', ['name' => 'Ler'])->assertNotFound();
    $this->delete('/dashboard/habits/abc')->assertNotFound();
    $this->put('/dashboard/habits/abc/log')->assertNotFound();
});

test('a habit cannot be given to another user', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $other = User::factory()->create();

    $this->put("/dashboard/habits/{$habit->id}", ['name' => 'Nadar', 'user_id' => $other->id])
        ->assertRedirect(route('habits.settings'));

    expect($habit->refresh())->name->toBe('Nadar')->user_id->toBe($this->user->id);
});

test('the history tells a missed day from a day that could not be done', function () {
    $this->travelTo('2026-03-10 09:00:00');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $habit->habitLogs()->create(['user_id' => $this->user->id, 'completed_at' => '2026-03-02']);
    $this->travelTo('2026-03-12 22:30:00');

    $this->get('/dashboard/habits/historico')
        ->assertOk()
        ->assertSee('02/03/2026 - segunda-feira - Feito')
        ->assertSee('09/03/2026 - segunda-feira - Ainda não existia')
        ->assertSee('10/03/2026 - terça-feira - Não feito')
        ->assertSee('12/03/2026 - quinta-feira - Ainda não feito')
        ->assertSee('13/03/2026 - sexta-feira - Dia futuro');

    $this->get('/dashboard/habits/historico/2025')
        ->assertSee('31/12/2025 - quarta-feira - Ainda não existia')
        ->assertDontSee(' - Não feito');
});

test('the history of a habit without a creation date has no day before it', function () {
    $this->travelTo('2026-03-12');
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    Habit::query()->whereKey($habit->id)->update(['created_at' => null]);

    $this->get('/dashboard/habits/historico')
        ->assertOk()
        ->assertSee('01/01/2026 - quinta-feira - Não feito')
        ->assertDontSee(' - Ainda não existia');
});

test('the menu of a phone marks the page that is open', function (string $uri, string $label) {
    $this->user->habits()->create(['name' => 'Ler']);

    $html = $this->get($uri)->assertOk()->getContent();

    expect(preg_match('/aria-current="page"\s+class="flex-1.*?<\/svg>\s*(\S+)/s', $html, $matches))->toBe(1)
        ->and($matches[1])->toBe($label);
})->with([
    ['/dashboard/habits', 'Hoje'],
    ['/dashboard/habits/historico', 'Histórico'],
    ['/dashboard/habits/configurar', 'Gerenciar'],
    ['/dashboard/habits/create', 'Gerenciar'],
]);

test('a refused name stays in the field to be fixed', function () {
    $this->user->habits()->create(['name' => 'Ler']);
    $habit = $this->user->habits()->create(['name' => 'Correr']);

    $this->followingRedirects()->from("/dashboard/habits/{$habit->id}/edit")
        ->put("/dashboard/habits/{$habit->id}", ['name' => 'Ler'])
        ->assertSee('value="Ler"', false)->assertSee('Você já possui um hábito com esse nome')->assertSee('Cancelar');
});
