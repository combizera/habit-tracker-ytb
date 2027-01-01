<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Habit extends Model
{
    use HasFactory;

    /** Enough for a forgotten day. Older days belong to the calendar. */
    public const int DAYS_BACK = 7;

    /** Small enough to do on the first day. */
    public const array SUGGESTIONS = [
        'Beber água',
        'Ler 10 páginas',
        'Fazer exercícios',
        'Meditar 10 minutos',
        'Estudar 30 minutos',
        'Dormir cedo',
    ];

    protected $fillable = [
        'user_id',
        'name',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function habitLogs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    /**
     * Sorted here because the order of the database depends on its collation.
     *
     * @param  Collection<int, self>  $habits
     * @return Collection<int, self>
     */
    public static function alphabetically(Collection $habits): Collection
    {
        return $habits
            ->sortBy(fn (self $habit): string => Str::lower(Str::ascii($habit->name)))
            ->values();
    }

    public static function firstOpenDay(): Carbon
    {
        return Carbon::today()->subDays(self::DAYS_BACK);
    }

    /**
     * The day of the address, or null when it does not exist or cannot be marked anymore.
     */
    public static function openDay(string $date): ?Carbon
    {
        if (! Carbon::canBeCreatedFromFormat($date, 'Y-m-d')) {
            return null;
        }

        $day = Carbon::createFromFormat('!Y-m-d', $date);

        return $day->toDateString() === $date && $day->betweenIncluded(self::firstOpenDay(), Carbon::today()) ? $day : null;
    }

    /**
     * A habit does not exist before the day it was created. A day that already has a mark stays open,
     * and so does a habit without a creation date, which an import can bring.
     */
    public function isOpenOn(Carbon $day): bool
    {
        return $this->created_at === null
            || $day->gte($this->created_at->copy()->startOfDay())
            || $this->wasCompletedOn($day);
    }

    public function wasCompletedOn(Carbon $date): bool
    {
        return $this->habitLogs
            ->where('completed_at', $date->toDateString())
            ->isNotEmpty();
    }

    /**
     * Generate a year grid for the given year.
     *
     * @param int $year
     * @return array
     */
    public static function generateYearGrid(int $year): array
    {
        $startDate = \Carbon\Carbon::create($year, 1, 1);
        $endDate = \Carbon\Carbon::create($year, 12, 31);

        $weeks = [];
        $currentWeek = [];

        $firstDayOfWeek = $startDate->dayOfWeek;
        for ($i = 0; $i < $firstDayOfWeek; $i++) {
            $currentWeek[] = null;
        }

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $currentWeek[] = $date->copy();

            if ($date->isSaturday() || $date->eq($endDate)) {
                $weeks[] = $currentWeek;
                $currentWeek = [];
            }
        }

        return $weeks;
    }
}
