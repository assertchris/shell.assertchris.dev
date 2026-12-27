<?php

namespace App\Http\Requests\Calendar;

use Illuminate\Foundation\Http\FormRequest;

class ListEntriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'page.integer' => 'The page must be a whole number.',
            'page.min' => 'The page must be at least 1.',
            'per_page.integer' => 'The per_page must be a whole number.',
            'per_page.min' => 'The per_page must be at least 1.',
        ];
    }
}
