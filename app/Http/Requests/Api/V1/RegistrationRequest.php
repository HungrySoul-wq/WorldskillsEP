<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class RegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ticket_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'session_ids' => [
                'sometimes',
                'array',
            ],

            'session_ids.*' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],
        ];
    }
}
