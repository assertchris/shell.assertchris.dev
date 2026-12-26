<?php

namespace App\Http\Requests\Linear;

class SearchIssuesRequest extends LinearRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'team' => ['sometimes', 'string'],
            'assignee' => ['sometimes', 'string'],
            'state' => ['sometimes', 'string'],
            'label' => ['sometimes', 'string'],
            'priority' => ['sometimes', 'integer', 'between:0,4'],
            'cycle' => ['sometimes', 'string'],
            'project' => ['sometimes', 'string'],
            ...$this->paginationRules(),
            ...$this->includeRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'q.max' => 'The search query may not be longer than 255 characters.',
            'priority.between' => 'The priority must be between 0 (none) and 4 (low).',
        ];
    }
}
