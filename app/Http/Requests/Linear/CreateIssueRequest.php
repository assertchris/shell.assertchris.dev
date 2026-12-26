<?php

namespace App\Http\Requests\Linear;

class CreateIssueRequest extends LinearRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'team_id' => ['sometimes', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'assignee_id' => ['sometimes', 'string'],
            'state_id' => ['sometimes', 'string'],
            'priority' => ['sometimes', 'integer', 'between:0,4'],
            'label_ids' => ['sometimes', 'array'],
            'label_ids.*' => ['string'],
            'cycle_id' => ['sometimes', 'string'],
            'project_id' => ['sometimes', 'string'],
            'parent_id' => ['sometimes', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'An issue needs a title.',
            'title.max' => 'The title may not be longer than 255 characters.',
            'priority.between' => 'The priority must be between 0 (none) and 4 (low).',
            'label_ids.array' => 'The label_ids field must be a list of label ids.',
        ];
    }
}
