<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Habit;
use Illuminate\Foundation\Http\FormRequest;

class LogHabitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('log', $this->route('habit'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.Habit::firstOpenDay()->toDateString(), 'before_or_equal:today'],
            'completed' => ['required', 'boolean'],
        ];
    }
}
