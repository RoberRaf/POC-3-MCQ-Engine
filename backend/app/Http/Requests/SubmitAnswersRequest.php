<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitAnswersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_number' => ['required', 'integer', 'min:1'],
            'answers.*.answer_number' => ['required', 'integer', 'min:1'],
            'answers.*.answered_at' => ['required', 'date'],
        ];
    }
}
