<?php

namespace App\Http\Requests\Linear;

use Illuminate\Foundation\Http\FormRequest;

class AddIssueLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label_id' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'label_id.required' => 'A label id is required.',
        ];
    }
}
