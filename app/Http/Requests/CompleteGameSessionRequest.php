<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteGameSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('operate', $this->route('session'));
    }

    public function rules(): array
    {
        return [
            'escaped' => ['required', 'boolean'],
            'elapsed_seconds' => ['required', 'integer', 'min:1'],
        ];
    }
}
