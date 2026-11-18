<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FORM REQUEST = une classe qui VALIDE les données envoyées par l'utilisateur
 * AVANT que le contrôleur ne s'exécute.
 *
 * Il suffit de la mettre en paramètre d'une méthode de contrôleur :
 *   public function login(LoginRequest $request) { ... }
 * Laravel vérifie alors automatiquement les règles. Si une règle échoue :
 *  - pour l'API (JSON) : réponse 422 avec la liste des erreurs ;
 *  - pour le portail web : retour au formulaire avec les messages d'erreur.
 * Le contrôleur n'est donc exécuté qu'avec des données valides : $request->validated().
 */
class LoginRequest extends FormRequest
{
    /** authorize() : l'utilisateur a-t-il le droit de faire cette requête ? (false → 403) */
    public function authorize(): bool
    {
        return true; // tout le monde peut tenter de se connecter
    }

    /** rules() : les règles de validation, champ par champ. */
    public function rules(): array
    {
        return [
            // Liste blanche de caractères (regex) : empêche toute injection (LDAP, SQL, XSS)
            // via l'identifiant. max:64 = 64 caractères maximum.
            'username' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'password' => ['required', 'string', 'max:256'],
        ];
    }
}
