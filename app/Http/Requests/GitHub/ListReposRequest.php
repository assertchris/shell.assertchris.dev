<?php

namespace App\Http\Requests\GitHub;

class ListReposRequest extends GitHubRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->paginationRules(),
            'type' => ['string', 'in:owner,member,all'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...$this->sharedMessages(),
            'type.string' => 'The type must be a string.',
            'type.in' => 'The type must be one of: owner, member, all.',
        ];
    }
}
