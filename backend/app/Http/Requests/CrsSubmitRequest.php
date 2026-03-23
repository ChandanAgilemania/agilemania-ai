<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CrsSubmitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'answers.required' => 'Questionnaire answers are required.',
            'answers.array' => 'Answers must be provided as a map.',
            'answers.*.integer' => 'Each answer must be a valid option index.',
        ];
    }
}
