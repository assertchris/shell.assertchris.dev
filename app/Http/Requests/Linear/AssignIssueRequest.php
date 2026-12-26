<?php

namespace App\Http\Requests\Linear;

class AssignIssueRequest extends LinearRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['assignee_id' => ['required', 'string']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['assignee_id.required' => 'The assignee_id field is required.'];
    }
}
