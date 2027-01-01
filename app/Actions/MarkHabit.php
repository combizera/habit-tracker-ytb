<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Habit;

final class MarkHabit
{
    /**
     * Safe to repeat, because it receives the wanted state.
     */
    public function execute(Habit $habit, string $date, bool $completed): void
    {
        $day = ['completed_at' => $date];

        if ($completed) {
            $habit->habitLogs()->firstOrCreate($day, ['user_id' => $habit->user_id]);
        } else {
            $habit->habitLogs()->where($day)->delete();
        }
    }
}
