<?php

namespace Database\Seeders;

use App\Models\Habit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HabitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Older than every log of HabitLogSeeder
        Habit::factory()->count(3)->create(['created_at' => now()->subDays(31)]);
    }
}
