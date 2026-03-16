<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'email', 'max:255'],
            'service_id'      => ['required', 'integer', 'exists:services,id'],
            'slot_start_time' => ['required', 'date_format:Y-m-d H:i:s'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'slot_start_time.date_format' => 'The slot start time must be in the format: Y-m-d H:i:s (e.g. 2025-10-15 09:00:00).',
        ];
    }
}
