<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * RESSOURCE API = le « format de sortie » d'un modèle en JSON.
 * Au lieu de renvoyer toutes les colonnes de la table (dont des colonnes techniques),
 * on choisit précisément les champs exposés à l'application mobile : c'est un contrat stable.
 * Utilisation : new UserResource($user) ou UserResource::collection($users).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'username' => $this->username,
            'role' => $this->role,
        ];
    }
}
