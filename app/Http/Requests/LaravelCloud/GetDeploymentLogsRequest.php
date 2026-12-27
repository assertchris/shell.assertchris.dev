<?php

namespace App\Http\Requests\LaravelCloud;

use Illuminate\Foundation\Http\FormRequest;

class GetDeploymentLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date'],
            'to' => ['required', 'date'],
            'cursor' => ['sometimes', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'from.required' => 'The from field is required.',
            'from.date' => 'The from must be a valid date.',
            'to.required' => 'The to field is required.',
            'to.date' => 'The to must be a valid date.',
            'cursor.string' => 'The cursor must be a string.',
        ];
    }
}
