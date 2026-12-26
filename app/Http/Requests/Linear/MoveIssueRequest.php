<?php

namespace App\Http\Requests\Linear;

class MoveIssueRequest extends LinearRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'state' => ['required_without:state_id', 'nullable', 'string'],
            'state_id' => ['required_without:state', 'nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'state.required_without' => 'Provide either a state name or a state_id.',
            'state_id.required_without' => 'Provide either a state_id or a state name.',
        ];
    }
}
