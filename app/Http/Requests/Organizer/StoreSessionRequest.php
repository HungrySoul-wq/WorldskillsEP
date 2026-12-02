<?php

namespace App\Http\Requests\Organizer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => [
                'sometimes',
                Rule::in(['talk', 'workshop']),
            ],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:255'],
            'room_id' => ['required', 'integer'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
            'description' => ['required', 'string'],
        ];
    }
}