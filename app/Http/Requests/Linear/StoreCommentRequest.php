<?php

namespace App\Http\Requests\Linear;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
            'parent_id' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'body.required' => 'A comment body is required.',
            'body.string' => 'The comment body must be a string.',
            'parent_id.string' => 'The parent comment id must be a string.',
        ];
    }
}
