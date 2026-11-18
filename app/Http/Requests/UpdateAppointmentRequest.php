<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['sometimes', 'required', 'date', 'after:now'],
            'subject' => ['sometimes', 'required', 'string', 'max:150', 'not_regex:/[<>]/'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000', 'not_regex:/[<>]/'],
        ];
    }
}
