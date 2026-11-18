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
        $user = $this->user();

        return [
            // anti-IDOR : un commercial ne peut choisir qu'un de SES clients
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')
                ->when(! $user->isManager(), fn ($rule) => $rule->where('user_id', $user->id))],
            'starts_at' => ['required', 'date', 'after:now'],
            'subject' => ['required', 'string', 'max:150', 'not_regex:/[<>]/'],
            'notes' => ['nullable', 'string', 'max:2000', 'not_regex:/[<>]/'],
        ];
    }
}
