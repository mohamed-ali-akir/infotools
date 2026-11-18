<?php

namespace App\Http\Requests;

/**
 * Validation de la modification d'un client.
 * HÉRITAGE (extends) : on reprend les règles de StoreClientRequest au lieu de les recopier.
 */
class UpdateClientRequest extends StoreClientRequest
{
    /**
     * Seul le propriétaire du client (ou le responsable) peut le modifier : sinon 403.
     * $this->route('client') = le client trouvé à partir de l'URL /clients/{client}.
     * can('update', ...) appelle la méthode update() de App\Policies\ClientPolicy.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('client'));
    }

    /**
     * Mêmes règles que la création, avec « sometimes » devant chacune :
     * un champ absent n'est pas vérifié → on peut ne modifier qu'un seul champ.
     */
    public function rules(): array
    {
        return array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());
    }
}
