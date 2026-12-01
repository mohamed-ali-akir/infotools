<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la création d'un client / prospect (API et portail web).
 * Les règles sont réutilisées par UpdateClientRequest pour la modification.
 */
class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // tout utilisateur connecté peut créer un client (rattaché à lui-même)
    }

    public function rules(): array
    {
        return [
            // not_regex:/[<>]/ refuse les chevrons : bloque les balises HTML/JS (XSS)
            'name' => ['required', 'string', 'max:120', 'not_regex:/[<>]/'],
            'email' => ['nullable', 'email', 'max:190'],          // nullable = champ facultatif
            // chiffres, espaces, + ( ) . -  (une espace simple : \s acceptait aussi tabulations et retours à la ligne)
            'phone' => ['nullable', 'string', 'regex:/^[0-9+ ().-]{6,20}$/D'],
            'company' => ['nullable', 'string', 'max:120', 'not_regex:/[<>]/'],
            'address' => ['nullable', 'string', 'max:255', 'not_regex:/[<>]/'],
            // sometimes = facultatif (absent → « prospect » par défaut) ; required = s'il est envoyé, pas vide.
            // « nullable » laissait passer null jusqu'à la base (colonne NOT NULL) : erreur SQL 500 au lieu d'un 422.
            'status' => ['sometimes', 'required', Rule::in(Client::STATUSES)],  // prospect ou client uniquement
            // Seul le responsable peut attribuer un client à un commercial (qui doit exister et être commercial).
            // Il DOIT le choisir (required) : sans user_id, le client serait rattaché au responsable lui-même,
            // alors que seuls les commerciaux suivent des clients. (En modification, UpdateClientRequest
            // ajoute « sometimes » : le champ reste facultatif.)
            // Pour un commercial, envoyer user_id est interdit : anti-IDOR. « missing » refuse le champ
            // même vide : « prohibited » laissait passer user_id = null, écrit tel quel en base
            // à la modification (colonne NOT NULL : erreur SQL 500 au lieu d'un 422).
            'user_id' => $this->user()->isManager()
                ? ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_COMMERCIAL)]
                : ['missing'],
        ];
    }
}
