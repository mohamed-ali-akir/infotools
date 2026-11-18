<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // le client doit appartenir au commercial connecté (anti-IDOR)
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('user_id', $this->user()->id)],
            'starts_at' => ['required', 'date', 'after:now'],
            'subject' => ['required', 'string', 'max:150', 'not_regex:/[<>]/'],
            'notes' => ['nullable', 'string', 'max:2000', 'not_regex:/[<>]/'],
        ];
    }
}
