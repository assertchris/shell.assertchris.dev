<?php

namespace App\Http\Requests\GitHub;

class ListRepoIssuesRequest extends GitHubRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->stateRules(),
            'labels' => ['string'],
            ...$this->paginationRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'labels.string' => 'The labels must be a comma separated string.',
        ];
    }
}
