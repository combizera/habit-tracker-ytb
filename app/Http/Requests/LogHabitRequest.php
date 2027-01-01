<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('date')) {
                    return;
                }

                if (! $this->route('habit')->isOpenOn(Carbon::parse($this->string('date')->toString()))) {
                    $validator->errors()->add('date', 'Este hábito ainda não existia neste dia.');
                }
            },
        ];
    }
}
