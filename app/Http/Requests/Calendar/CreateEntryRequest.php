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
            'start.date_time' => ['required', 'string', 'date_format:Y-m-d\\TH:i:sP'],
            'start.time_zone' => ['required', 'string'],
            'end' => ['required', 'array'],
            'end.date_time' => ['required', 'string', 'date_format:Y-m-d\\TH:i:sP'],
            'end.time_zone' => ['required', 'string'],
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
            'start.array' => 'The start must be an object with date_time and time_zone.',
            'start.date_time.required' => 'The start.date_time field is required.',
            'start.date_time.date_format' => 'The start.date_time must be formatted like 2026-01-31T09:00:00+02:00.',
            'start.time_zone.required' => 'The start.time_zone field is required.',
            'end.required' => 'The end field is required.',
            'end.array' => 'The end must be an object with date_time and time_zone.',
            'end.date_time.required' => 'The end.date_time field is required.',
            'end.date_time.date_format' => 'The end.date_time must be formatted like 2026-01-31T09:00:00+02:00.',
            'end.time_zone.required' => 'The end.time_zone field is required.',
        ];
    }
}
