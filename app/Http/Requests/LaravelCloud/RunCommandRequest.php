<?php

namespace App\Http\Requests\LaravelCloud;

use Illuminate\Foundation\Http\FormRequest;

class RunCommandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'command' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'command.required' => 'The command field is required.',
            'command.string' => 'The command must be a string.',
        ];
    }
}
