<?php

namespace App\Http\Requests\GitHub;

class ListUserIssuesRequest extends GitHubRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->stateRules(),
            ...$this->paginationRules(),
        ];
    }
}
