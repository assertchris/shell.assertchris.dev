<?php

namespace App\Http\Requests\Linear;

use Illuminate\Foundation\Http\FormRequest;

class ListIssueRelationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'first' => ['sometimes', 'integer', 'min:1'],
            'after' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'first.integer' => 'The page size must be a whole number.',
            'first.min' => 'The page size must be at least 1.',
            'after.string' => 'The cursor must be a string.',
        ];
    }
}
