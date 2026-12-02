<?php

namespace App\Http\Requests\Organizer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'special_validity' => [
                'sometimes',
                Rule::in(['none', 'amount', 'date']),
            ],
            'max_amount' => [
                'required_if:special_validity,amount',
                'nullable',
                'integer',
                'min:1',
            ],
            'valid_until' => [
                'required_if:special_validity,date',
                'nullable',
                'date_format:Y-m-d',
            ],
        ];
    }
}