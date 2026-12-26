<?php

namespace App\Http\Requests\Linear;

use App\Services\LinearService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class LinearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function paginationRules(): array
    {
        return [
            'first' => ['sometimes', 'integer', 'min:1'],
            'after' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function includeRules(): array
    {
        return [
            'include' => ['sometimes', 'array'],
            'include.*' => ['string', Rule::in(LinearService::ISSUE_INCLUDES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function sharedMessages(): array
    {
        return [
            'first.integer' => 'The first parameter must be a whole number.',
            'first.min' => 'The first parameter must be at least 1.',
            'include.array' => 'The include parameter must be a comma separated list.',
            'include.*.in' => 'Each include value must be one of: '.implode(', ', LinearService::ISSUE_INCLUDES).'.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $include = $this->query('include');

        if (is_string($include)) {
            $this->merge(['include' => array_values(array_filter(array_map('trim', explode(',', $include))))]);
        }
    }

    /**
     * @return string[]
     */
    public function includes(): array
    {
        return $this->validated('include', []);
    }
}
