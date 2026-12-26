<?php

namespace App\Http\Requests\Linear;

use Illuminate\Validation\Rule;

class ListMyIssuesRequest extends LinearRequest
{
    public const STATE_TYPES = ['triage', 'backlog', 'unstarted', 'started', 'completed', 'canceled'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'state_types' => ['sometimes', 'array', 'min:1'],
            'state_types.*' => ['string', Rule::in(self::STATE_TYPES)],
            'team' => ['sometimes', 'string'],
            'priority' => ['sometimes', 'integer', 'between:0,4'],
            ...$this->paginationRules(),
            ...$this->includeRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'state_types.*.in' => 'Each state type must be one of: '.implode(', ', self::STATE_TYPES).'.',
            'priority.between' => 'The priority must be between 0 (none) and 4 (low).',
        ];
    }
}
