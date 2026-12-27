<?php

namespace App\Http\Requests\Slack;

use Illuminate\Foundation\Http\FormRequest;

class ListChannelsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cursor' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cursor.string' => 'The cursor must be a string.',
        ];
    }
}
