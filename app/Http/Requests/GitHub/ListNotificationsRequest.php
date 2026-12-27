<?php

namespace App\Http\Requests\GitHub;

class ListNotificationsRequest extends GitHubRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'all' => ['boolean'],
            'participating' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'all.boolean' => 'The all parameter must be true or false.',
            'participating.boolean' => 'The participating parameter must be true or false.',
        ];
    }
}
