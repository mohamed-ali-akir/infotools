<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation de la modification d'un rendez-vous (le client ne change pas). */
class UpdateAppointmentRequest extends FormRequest
{
    /** Seul le propriétaire du RDV (ou le responsable) peut le modifier : sinon 403. */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    /** « sometimes » : seuls les champs envoyés sont vérifiés (modification partielle). */
    public function rules(): array
    {
        return [
            'starts_at' => ['sometimes', 'required', 'date', 'after:now'],
            'subject' => ['sometimes', 'required', 'string', 'max:150', 'not_regex:/[<>]/'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000', 'not_regex:/[<>]/'],
        ];
    }
}
