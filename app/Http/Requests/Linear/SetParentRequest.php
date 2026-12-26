<?php

namespace App\Http\Requests\Linear;

use Illuminate\Foundation\Http\FormRequest;

class SetParentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'parent_id' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'parent_id.required' => 'A parent issue id or identifier is required.',
        ];
    }
}
