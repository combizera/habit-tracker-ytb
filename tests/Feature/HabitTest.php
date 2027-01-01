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
})->with(['/dashboard/habits', '/dashboard/habits/configurar', '/dashboard/habits/historico']);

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
    $this->put("/dashboard/habits/{$habit->id}", ['name' => 'Ler muito'])->assertRedirect(route('habits.index'));

    expect($habit->refresh()->name)->toBe('Ler muito');
});

test('a user removes a habit and its logs', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $this->post("/dashboard/habits/{$habit->id}/toggle");

    $this->delete("/dashboard/habits/{$habit->id}")->assertRedirect(route('habits.index'));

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
    'toggle' => ['POST', '/toggle'],
]);

test('the toggle marks and unmarks the habit of the day', function () {
    $this->travelTo('2026-03-10 22:30:00');
    $habit = $this->user->habits()->create(['name' => 'Ler']);

    $this->post("/dashboard/habits/{$habit->id}/toggle")->assertSessionHas('success');
    $log = HabitLog::query()->sole();
    expect($log->user_id)->toBe($this->user->id)
        ->and($log->completed_at)->toBe('2026-03-10')
        ->and($habit->fresh()->wasCompletedToday())->toBeTrue();

    $this->post("/dashboard/habits/{$habit->id}/toggle")->assertSessionHas('warning');
    $this->assertDatabaseEmpty('habit_logs');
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
    $this->post('/dashboard/habits/abc/toggle')->assertNotFound();
});

test('a habit cannot be given to another user', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $other = User::factory()->create();

    $this->put("/dashboard/habits/{$habit->id}", ['name' => 'Nadar', 'user_id' => $other->id])
        ->assertRedirect(route('habits.index'));

    expect($habit->refresh())->name->toBe('Nadar')->user_id->toBe($this->user->id);
});
