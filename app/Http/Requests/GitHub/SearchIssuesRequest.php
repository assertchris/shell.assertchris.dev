<?php

namespace App\Http\Requests\GitHub;

class SearchIssuesRequest extends GitHubRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string'],
            ...$this->paginationRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'q.required' => 'The q search query is required.',
            'q.string' => 'The q search query must be a string.',
        ];
    }
}
