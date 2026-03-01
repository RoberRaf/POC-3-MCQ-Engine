<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SuspicionLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event' => ['required', 'string', 'max:255'],
            'payload' => ['nullable', 'array'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }
}
