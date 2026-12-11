<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class MonthlyActivityPdfRequest extends MonthlyActivityRequest
{
    public const RESERVATION_STATUSES = ['pending', 'confirmed', 'completed', 'cancelled', 'expired'];

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'month' => ['required', 'date_format:Y-m', 'regex:/^(?!0000)\d{4}-\d{2}$/D'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'experience_id' => ['nullable', 'integer', 'exists:experiences,id'],
            'reservation_status' => ['nullable', Rule::in(self::RESERVATION_STATUSES)],
        ];
    }
}
