<?php

namespace App\Http\Requests;

/** Mêmes règles que la création, mais chaque champ est facultatif (mise à jour partielle). */
class UpdateClientRequest extends StoreClientRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('client'));
    }

    public function rules(): array
    {
        return array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());
    }
}
