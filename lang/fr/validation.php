<?php

/*
| Messages d'erreur de validation en français (APP_LOCALE=fr dans .env).
| Seules les règles utilisées par le projet sont traduites ; les autres restent en anglais.
| :attribute est remplacé par le nom du champ (tableau « attributes » en bas), :max par la limite, etc.
*/

return [
    'after' => 'Le champ :attribute doit être une date postérieure à maintenant.',
    'date' => 'Le champ :attribute n\'est pas une date valide.',
    'email' => 'Le champ :attribute doit être une adresse email valide.',
    'exists' => 'Le :attribute sélectionné est invalide.',
    'in' => 'La valeur du champ :attribute est invalide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'missing' => 'Vous n\'avez pas le droit de renseigner le champ :attribute.',
    'not_regex' => 'Le champ :attribute contient des caractères interdits (< ou >).',
    'prohibited' => 'Vous n\'avez pas le droit de renseigner le champ :attribute.',
    'regex' => 'Le format du champ :attribute est invalide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',

    'attributes' => [
        'name' => 'nom',
        'email' => 'email',
        'phone' => 'téléphone',
        'company' => 'société',
        'address' => 'adresse',
        'status' => 'statut',
        'user_id' => 'commercial',
        'client_id' => 'client',
        'starts_at' => 'date et heure',
        'subject' => 'objet',
        'notes' => 'notes',
        'username' => 'identifiant',
        'password' => 'mot de passe',
    ],
];
