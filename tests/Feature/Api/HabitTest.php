<?php

declare(strict_types=1);

use App\Models\Habit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

test('the list has only the habits of the user, in alphabetical order', function () {
    foreach (['ler', 'Água', 'Correr'] as $name) {
        $this->user->habits()->create(['name' => $name]);
    }
    User::factory()->create()->habits()->create(['name' => 'Nadar']);

    $this->getJson('/api/v1/habits')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.*.name', ['Água', 'Correr', 'ler']);
});

test('a new account has an empty list', function () {
    $this->getJson('/api/v1/habits')->assertOk()->assertExactJson(['success' => true, 'data' => []]);
});

test('a habit is created for who is signed in', function () {
    Carbon::setTestNow('2027-01-01 22:30:00');
    $other = User::factory()->create();

    $response = $this->postJson('/api/v1/habits', ['name' => 'Ler', 'user_id' => $other->id])->assertCreated();

    $habit = $this->user->habits()->sole();
    $response->assertExactJson(['success' => true, 'data' => [
        'id' => $habit->id,
        'name' => 'Ler',
        'created_at' => '2027-01-01T22:30:00-03:00',
    ]]);
});

test('sending the same habit again does not create another', function () {
    $this->postJson('/api/v1/habits', ['name' => 'Ler'])->assertCreated();
    $this->postJson('/api/v1/habits', ['name' => 'Ler'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'Você já possui um hábito com esse nome']);

    $this->assertDatabaseCount('habits', 1);
});

test('an invalid name is refused', function (mixed $name) {
    $this->postJson('/api/v1/habits', ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');

    $this->assertDatabaseEmpty('habits');
})->with(['empty' => '', 'spaces' => '   ', 'list' => [['Ler']], 'too long' => str_repeat('a', 256)]);

test('a habit can be opened', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);

    $this->getJson("/api/v1/habits/{$habit->id}")->assertOk()->assertJsonPath('data.name', 'Ler');
});

test('a habit can be renamed, also to the name it already has', function (string $method) {
    $habit = $this->user->habits()->create(['name' => 'Ler']);

    foreach (['Ler', 'Ler 10 páginas'] as $name) {
        $this->json($method, "/api/v1/habits/{$habit->id}", ['name' => $name])
            ->assertOk()
            ->assertJsonPath('data.name', $name);
    }

    expect($habit->refresh()->name)->toBe('Ler 10 páginas');
})->with(['PUT', 'PATCH']);

test('a habit is deleted with its marks', function () {
    $habit = $this->user->habits()->create(['name' => 'Ler']);
    $habit->habitLogs()->create(['user_id' => $this->user->id, 'completed_at' => '2027-01-01']);

    $this->deleteJson("/api/v1/habits/{$habit->id}")
        ->assertOk()
        ->assertExactJson(['success' => true, 'message' => 'Hábito removido com sucesso!']);

    $this->assertDatabaseEmpty('habits');
    $this->assertDatabaseEmpty('habit_logs');
});

test('the habit of another person cannot be touched', function (string $method) {
    $habit = User::factory()->create()->habits()->create(['name' => 'Nadar']);

    // Without a name, to see that the access comes before the validation
    $this->json($method, "/api/v1/habits/{$habit->id}")->assertForbidden()->assertDontSee('Nadar');

    expect(Habit::sole()->name)->toBe('Nadar');
})->with(['GET', 'PUT', 'PATCH', 'DELETE']);

test('a habit that does not exist is not found, and the answer hides the code', function (string $id) {
    $this->getJson("/api/v1/habits/{$id}")
        ->assertNotFound()
        ->assertExactJson(['success' => false, 'message' => 'Não encontrado.']);
})->with(['999', 'abc', '99999999999999999999']);

test('each person has a limit of requests', function () {
    foreach (range(1, 120) as $ignored) {
        $this->getJson('/api/v1/habits')->assertOk();
    }

    $this->getJson('/api/v1/habits')->assertTooManyRequests();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/v1/habits')->assertOk();
});
