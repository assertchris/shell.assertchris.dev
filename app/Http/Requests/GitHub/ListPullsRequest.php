<?php

namespace App\Http\Requests\GitHub;

class ListPullsRequest extends GitHubRequest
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
