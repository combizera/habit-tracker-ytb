<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Habit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'habits' => ['required_without:name', 'array'],
            'habits.*' => ['string', Rule::in(Habit::SUGGESTIONS)],
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'habits.required_without' => 'Escolha pelo menos um hábito ou crie o seu.',
            'habits.array' => 'Envie os hábitos em uma lista.',
            'habits.*' => 'Escolha entre os hábitos da lista.',
            'name.max' => 'Deve ter no máximo 255 caracteres.',
            'name.string' => 'Deve ser texto.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_values(array_filter([...$this->validated('habits', []), $this->validated('name')], filled(...)));
    }
}
