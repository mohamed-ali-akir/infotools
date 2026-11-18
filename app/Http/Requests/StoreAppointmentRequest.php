<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation de la création d'un rendez-vous (API et portail web). */
class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user(); // utilisateur connecté

        return [
            // Le client doit exister dans la table clients...
            // ...et, pour un commercial, lui appartenir (anti-IDOR : impossible de créer
            // un RDV sur le client d'un collègue en changeant l'identifiant envoyé).
            // ->when(condition, ...) n'ajoute le filtre que si la condition est vraie.
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')
                ->when(! $user->isManager(), fn ($rule) => $rule->where('user_id', $user->id))],
            'starts_at' => ['required', 'date', 'after:now'], // pas de RDV dans le passé
            'subject' => ['required', 'string', 'max:150', 'not_regex:/[<>]/'],
            'notes' => ['nullable', 'string', 'max:2000', 'not_regex:/[<>]/'],
        ];
    }
}
