<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lastname' => trim((string) $this->input('lastname', '')),
            'registration_code' => trim((string) $this->input('registration_code', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'lastname' => ['required', 'string', 'max:45'],
            'registration_code' => ['required', 'string', 'max:6'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'message' => 'Invalid login',
            ], 401)
        );
    }
}
