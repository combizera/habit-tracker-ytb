<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One code for each email: a new one replaces the old. */
class EmailCode extends Model
{
    public const int MINUTES = 15;

    public const int ATTEMPTS = 5;

    public const int SECONDS_BETWEEN = 60;

    public $timestamps = false;

    protected $fillable = ['email', 'code', 'attempts', 'sent_at', 'expires_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * With the key of the app, because six digits alone are easy to guess from a copy of the database.
     */
    public static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    public function isOpen(): bool
    {
        return $this->expires_at->isFuture() && $this->attempts < self::ATTEMPTS;
    }
}
