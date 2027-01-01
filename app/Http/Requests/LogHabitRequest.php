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
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Informe o dia.',
            'date.date_format' => 'O dia deve existir e estar no formato AAAA-MM-DD.',
            'date.after_or_equal' => 'Só dá para marcar os últimos '.Habit::DAYS_BACK.' dias.',
            'date.before_or_equal' => 'Não dá para marcar um dia futuro.',
            'completed.required' => 'Informe se o hábito foi feito.',
            'completed.boolean' => 'O campo completed deve ser true ou false.',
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
