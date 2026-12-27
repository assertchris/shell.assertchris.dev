<?php

namespace App\Http\Requests\GitHub;

use Illuminate\Foundation\Http\FormRequest;

abstract class GitHubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    protected function paginationRules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ];
    }

    /** @return array<string, mixed> */
    protected function stateRules(): array
    {
        return [
            'state' => ['string', 'in:open,closed,all'],
        ];
    }

    /** @return array<string, string> */
    protected function sharedMessages(): array
    {
        return [
            'page.integer' => 'The page must be a whole number.',
            'page.min' => 'The page must be at least 1.',
            'per_page.integer' => 'The per_page must be a whole number.',
            'per_page.min' => 'The per_page must be at least 1.',
            'per_page.max' => 'The per_page may not be greater than 100.',
            'state.string' => 'The state must be a string.',
            'state.in' => 'The state must be one of: open, closed, all.',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->sharedMessages();
    }
}
