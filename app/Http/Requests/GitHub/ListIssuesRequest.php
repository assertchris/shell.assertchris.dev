<?php

namespace App\Http\Requests\GitHub;

class ListIssuesRequest extends GitHubRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'filter' => ['string', 'in:assigned,created,mentioned,subscribed,all'],
            ...$this->stateRules(),
            ...$this->paginationRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'filter.string' => 'The filter must be a string.',
            'filter.in' => 'The filter must be one of: assigned, created, mentioned, subscribed, all.',
        ];
    }
}
