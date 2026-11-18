<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

/** Le responsable a accès à tout ; un commercial uniquement à ses propres données (anti-IDOR). */
class ClientPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isManager() ? true : null; // null = on applique les règles ci-dessous
    }

    public function view(User $user, Client $client): bool
    {
        return $client->user_id === $user->id;
    }

    public function update(User $user, Client $client): bool
    {
        return $client->user_id === $user->id;
    }

    public function delete(User $user, Client $client): bool
    {
        return $client->user_id === $user->id;
    }
}
