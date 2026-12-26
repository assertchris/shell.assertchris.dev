<?php

namespace App\Http\Requests\Linear;

class GetIssueRequest extends LinearRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->includeRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->sharedMessages();
    }
}
