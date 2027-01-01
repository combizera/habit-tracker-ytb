<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-03-10 22:30:00');
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);

    $this->habit = function (string $name, string $createdAt, array $doneOn = [], ?User $user = null) {
        $user ??= $this->user;
        $habit = $user->habits()->create(['name' => $name]);
        $habit->forceFill(['created_at' => $createdAt])->save();
        foreach ($doneOn as $day) {
            $habit->habitLogs()->create(['user_id' => $user->id, 'completed_at' => $day]);
        }

        return $habit;
    };
});

test('without a date the day is today, with what was done', function () {
    $read = ($this->habit)('Ler', '2026-01-01 08:00:00', ['2026-03-10']);
    $run = ($this->habit)('Correr', '2026-01-01 08:00:00', ['2026-03-09']);
    ($this->habit)('Nadar', '2026-01-01 08:00:00', ['2026-03-10'], User::factory()->create());

    $this->getJson('/api/v1/days')->assertOk()->assertExactJson(['success' => true, 'data' => [
        'date' => '2026-03-10',
        'previous_date' => '2026-03-09',
        'next_date' => null,
        'habits' => [
            ['id' => $run->id, 'name' => 'Correr', 'created_at' => '2026-01-01T08:00:00-03:00', 'completed' => false],
            ['id' => $read->id, 'name' => 'Ler', 'created_at' => '2026-01-01T08:00:00-03:00', 'completed' => true],
        ],
    ]]);
});

test('a past day has only the habits that existed, and stops where there is nothing else', function () {
    ($this->habit)('Ler', '2026-03-08 20:00:00');
    ($this->habit)('Correr', '2026-03-10 08:00:00');

    $this->getJson('/api/v1/days/2026-03-08')->assertOk()
        ->assertJsonPath('data.habits.*.name', ['Ler'])
        ->assertJsonPath('data.previous_date', null)
        ->assertJsonPath('data.next_date', '2026-03-09');
});

test('a new account has a day without habits', function () {
    $this->getJson('/api/v1/days')->assertOk()
        ->assertJsonPath('data.habits', [])
        ->assertJsonPath('data.previous_date', null);
});

test('a day that cannot be opened is not found', function (string $date) {
    $this->getJson("/api/v1/days/{$date}")->assertNotFound();
})->with(['2026-03-11', '2026-03-02', '2026-02-30', 'ontem']);

test('a habit is marked and unmarked, and repeating changes nothing', function () {
    $habit = ($this->habit)('Ler', '2026-01-01 08:00:00');

    foreach ([true, true, false, false] as $completed) {
        $this->putJson("/api/v1/habits/{$habit->id}/log", ['date' => '2026-03-09', 'completed' => $completed])
            ->assertOk()
            ->assertExactJson(['success' => true, 'data' => ['id' => $habit->id, 'date' => '2026-03-09', 'completed' => $completed]]);

        $this->assertDatabaseCount('habit_logs', (int) $completed);
    }
});

test('a refused mark says why', function (array $data, string $field, string $message) {
    $habit = ($this->habit)('Ler', '2026-03-08 08:00:00');

    $this->putJson("/api/v1/habits/{$habit->id}/log", $data)->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonValidationErrors([$field => $message]);

    $this->assertDatabaseEmpty('habit_logs');
})->with([
    'future' => [['date' => '2026-03-11', 'completed' => true], 'date', 'Não dá para marcar um dia futuro.'],
    'too old' => [['date' => '2026-03-02', 'completed' => true], 'date', 'Só dá para marcar os últimos 7 dias.'],
    'before the habit' => [['date' => '2026-03-07', 'completed' => true], 'date', 'Este hábito ainda não existia neste dia.'],
    'not a day' => [['date' => '2026-02-30', 'completed' => true], 'date', 'O dia deve existir e estar no formato AAAA-MM-DD.'],
    'no day' => [['completed' => true], 'date', 'Informe o dia.'],
    'no state' => [['date' => '2026-03-10'], 'completed', 'Informe se o hábito foi feito.'],
    'wrong state' => [['date' => '2026-03-10', 'completed' => 'talvez'], 'completed', 'O campo completed deve ser true ou false.'],
]);

test('the habit of another person cannot be marked', function () {
    $habit = ($this->habit)('Nadar', '2026-01-01 08:00:00', [], User::factory()->create());

    $this->putJson("/api/v1/habits/{$habit->id}/log")->assertForbidden();
});

test('the history has the done days of the year, in order', function () {
    $habit = ($this->habit)('Ler', '2025-06-01 08:00:00', ['2026-03-10', '2026-01-01', '2025-12-31']);
    ($this->habit)('Nadar', '2025-06-01 08:00:00', ['2026-03-10'], User::factory()->create());

    $this->getJson('/api/v1/history')->assertOk()->assertExactJson(['success' => true, 'data' => [
        'year' => 2026,
        'years' => [2025, 2026],
        'habits' => [[
            'id' => $habit->id,
            'name' => 'Ler',
            'created_at' => '2025-06-01T08:00:00-03:00',
            'completed_dates' => ['2026-01-01', '2026-03-10'],
        ]],
    ]]);
    $this->getJson('/api/v1/history/2025')->assertOk()->assertJsonPath('data.habits.0.completed_dates', ['2025-12-31']);
});

test('a year out of range is not found', function (string $year) {
    $this->getJson("/api/v1/history/{$year}")->assertNotFound();
    $this->actingAs($this->user, 'web')->get("/dashboard/habits/historico/{$year}")->assertNotFound();
})->with(['2024', '2027', 'abc']);

test('the day and the history make few queries, whatever the number of habits', function (string $uri) {
    foreach (range(1, 10) as $number) {
        ($this->habit)("Hábito {$number}", '2026-01-01 08:00:00', ['2026-03-10']);
    }

    $this->expectsDatabaseQueryCount(2);
    $this->getJson($uri)->assertOk();
})->with(['/api/v1/days', '/api/v1/history']);
