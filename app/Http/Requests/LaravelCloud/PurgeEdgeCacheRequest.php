<?php

namespace App\Http\Requests\LaravelCloud;

use Illuminate\Contracts\Validation\Validator;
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

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $provided = array_filter(array_intersect_key($validator->validated(), array_flip(['path', 'prefix', 'tag'])));

                if (count($provided) !== 1) {
                    $validator->errors()->add('path', 'Exactly one of path, prefix, or tag must be provided.');
                }
            },
        ];
    }
}
