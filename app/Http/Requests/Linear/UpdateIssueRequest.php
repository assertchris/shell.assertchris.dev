<?php

namespace App\Http\Requests\Linear;

use Illuminate\Validation\Validator;

class UpdateIssueRequest extends LinearRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'assignee_id' => ['sometimes', 'nullable', 'string'],
            'state_id' => ['sometimes', 'string'],
            'priority' => ['sometimes', 'integer', 'between:0,4'],
            'label_ids' => ['sometimes', 'array'],
            'label_ids.*' => ['string'],
            'cycle_id' => ['sometimes', 'nullable', 'string'],
            'project_id' => ['sometimes', 'nullable', 'string'],
            'parent_id' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.max' => 'The title may not be longer than 255 characters.',
            'priority.between' => 'The priority must be between 0 (none) and 4 (low).',
            'label_ids.array' => 'The label_ids field must be a list of label ids.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $validator->validated() === []) {
                    $validator->errors()->add('title', 'Provide at least one field to update.');
                }
            },
        ];
    }
}
