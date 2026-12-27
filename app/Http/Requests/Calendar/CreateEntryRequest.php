<?php

namespace App\Http\Requests\Calendar;

use Illuminate\Foundation\Http\FormRequest;

class CreateEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'summary' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string'],
            'start' => ['required', 'array'],
            'start.dateTime' => ['required', 'string', 'date_format:Y-m-d\\TH:i:sP'],
            'start.timeZone' => ['required', 'string'],
            'end' => ['required', 'array'],
            'end.dateTime' => ['required', 'string', 'date_format:Y-m-d\\TH:i:sP'],
            'end.timeZone' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'summary.required' => 'The summary field is required.',
            'summary.string' => 'The summary must be a string.',
            'description.string' => 'The description must be a string.',
            'location.string' => 'The location must be a string.',
            'start.required' => 'The start field is required.',
            'start.array' => 'The start must be an object with dateTime and timeZone.',
            'start.dateTime.required' => 'The start.dateTime field is required.',
            'start.dateTime.date_format' => 'The start.dateTime must be formatted like 2026-01-31T09:00:00+02:00.',
            'start.timeZone.required' => 'The start.timeZone field is required.',
            'end.required' => 'The end field is required.',
            'end.array' => 'The end must be an object with dateTime and timeZone.',
            'end.dateTime.required' => 'The end.dateTime field is required.',
            'end.dateTime.date_format' => 'The end.dateTime must be formatted like 2026-01-31T09:00:00+02:00.',
            'end.timeZone.required' => 'The end.timeZone field is required.',
        ];
    }
}
