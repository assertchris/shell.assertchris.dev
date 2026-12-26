<?php

namespace App\Http\Requests\Linear;

class ListTeamsRequest extends LinearRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['q' => ['sometimes', 'nullable', 'string', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['q.max' => 'The search query may not be longer than 255 characters.'];
    }
}
