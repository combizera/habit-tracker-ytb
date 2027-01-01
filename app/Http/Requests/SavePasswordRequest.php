<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Validator;

class SavePasswordRequest extends CheckEmailCodeRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:60', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'name.max' => 'O nome deve ter no máximo 255 caracteres.',
            'name.string' => 'O nome deve ser um texto válido.',
            'password.required' => 'O campo senha é obrigatório.',
            'password.string' => 'A senha deve ser um texto válido.',
            'password.min' => 'A senha deve ter no mínimo 6 caracteres.',
            'password.max' => 'A senha deve ter no máximo 60 caracteres.',
            'password.confirmed' => 'As senhas não coincidem.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            // Only after the right code, because it tells if the email has an account
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty()
                    && blank($this->input('name'))
                    && User::query()->where('email', $this->input('email'))->doesntExist()) {
                    $validator->errors()->add('name', 'O campo nome é obrigatório.');
                }
            },
        ];
    }
}
