<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // tout utilisateur connecté peut créer un client (rattaché à lui-même)
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'not_regex:/[<>]/'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'regex:/^[0-9+\s().-]{6,20}$/'],
            'company' => ['nullable', 'string', 'max:120', 'not_regex:/[<>]/'],
            'address' => ['nullable', 'string', 'max:255', 'not_regex:/[<>]/'],
            'status' => ['nullable', Rule::in(Client::STATUSES)],
            // seul le responsable peut attribuer un client à un commercial
            'user_id' => $this->user()->isManager()
                ? ['nullable', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_COMMERCIAL)]
                : ['prohibited'],
        ];
    }
}
