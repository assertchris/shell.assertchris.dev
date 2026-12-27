<?php

namespace App\Http\Requests\Slack;

use Illuminate\Foundation\Http\FormRequest;

class ListMessagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'limit' => ['integer', 'min:1'],
            'cursor' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'limit.integer' => 'The limit must be a whole number.',
            'limit.min' => 'The limit must be at least 1.',
            'cursor.string' => 'The cursor must be a string.',
        ];
    }
}
