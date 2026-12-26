<?php

namespace App\Http\Requests\Linear;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'assignee_id' => ['sometimes', 'nullable', 'string'],
            'priority' => ['sometimes', 'nullable', 'integer', 'between:0,4'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'A sub-issue title is required.',
            'priority.between' => 'The priority must be between 0 (none) and 4 (low).',
        ];
    }
}
