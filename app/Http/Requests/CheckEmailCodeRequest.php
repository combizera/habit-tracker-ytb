<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\CheckEmailCode;
use Illuminate\Validation\Validator;

class CheckEmailCodeRequest extends EmailCodeRequest
{
    /** On the site, what was typed in the previous steps */
    public const string SESSION_KEY = 'email_code';

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'code.required' => 'Digite o código que enviamos.',
            'code.*' => CheckEmailCode::REFUSED,
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && ! app(CheckEmailCode::class)->execute($this->input('email'), $this->input('code'))) {
                    $validator->errors()->add('code', CheckEmailCode::REFUSED);
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->hasSession()) {
            $this->mergeIfMissing($this->session()->get(self::SESSION_KEY, []));
        }

        parent::prepareForValidation();

        // Who copies it can bring spaces
        if (is_string($this->input('code'))) {
            $this->merge(['code' => preg_replace('/\D/', '', $this->input('code'))]);
        }
    }
}
