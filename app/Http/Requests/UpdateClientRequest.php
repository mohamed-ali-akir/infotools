<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('client'));
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120', 'not_regex:/[<>]/'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'phone' => ['sometimes', 'nullable', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'company' => ['sometimes', 'nullable', 'string', 'max:120', 'not_regex:/[<>]/'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255', 'not_regex:/[<>]/'],
        ];
    }
}
