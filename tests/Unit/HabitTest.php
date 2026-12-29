<?php

use App\Models\Habit;
use Carbon\Carbon;

test('the year grid has every day of the year in weeks that start on sunday', function (int $year, int $days) {
    $weeks = Habit::generateYearGrid($year);
    $dates = collect($weeks)->flatten()->filter();

    expect($dates)->toHaveCount($days)
        ->and($dates->first()->toDateString())->toBe("{$year}-01-01")
        ->and($dates->last()->toDateString())->toBe("{$year}-12-31");

    foreach (array_slice($weeks, 1) as $week) {
        expect($week[0]->dayOfWeek)->toBe(Carbon::SUNDAY);
    }
})->with([
    'common year' => [2026, 365],
    'leap year' => [2028, 366],
]);
