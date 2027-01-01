<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'auth_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token'
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'onboarded_at' => 'datetime',
        ];
    }

    /**
     * Postgres compares emails with case, so they are always saved in lower case.
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value): string => Str::lower($value));
    }

    /**
     * Who skips it stays without habits, so the habits alone cannot tell.
     */
    public function needsOnboarding(): bool
    {
        return $this->onboarded_at === null && $this->habits()->doesntExist();
    }

    /**
     * @return array<int, string> The suggestions that are not in the list yet
     */
    public function suggestedHabits(): array
    {
        $owned = $this->habits()->pluck('name')->map(fn (string $name): string => Str::lower($name));

        return array_values(array_filter(
            Habit::SUGGESTIONS,
            fn (string $name): bool => ! $owned->contains(Str::lower($name))
        ));
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function habitLogs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }
}
