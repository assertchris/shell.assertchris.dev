<?php

namespace App\Http\Requests\LaravelCloud;

use Illuminate\Foundation\Http\FormRequest;

class PurgeEdgeCacheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'path' => ['sometimes', 'string'],
            'prefix' => ['sometimes', 'string'],
            'tag' => ['sometimes', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'path.string' => 'The path must be a string.',
            'prefix.string' => 'The prefix must be a string.',
            'tag.string' => 'The tag must be a string.',
        ];
    }
}
