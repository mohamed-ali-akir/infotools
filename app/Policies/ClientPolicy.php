<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

/**
 * POLICY = les règles de DROITS D'ACCÈS sur un modèle (ici : Client, un client ou prospect).
 * Chaque méthode répond « oui / non » à : « cet utilisateur peut-il faire cette action
 * sur cette ligne ? ». Laravel trouve la Policy tout seul grâce au nom (Client → ClientPolicy).
 *
 * Utilisation dans un contrôleur :  Gate::authorize('update', $client);
 *  → si la méthode renvoie false, Laravel arrête tout et répond 403 Forbidden.
 * C'est la protection contre l'IDOR : un commercial qui change l'id dans l'URL
 * pour accéder au client d'un collègue reçoit un 403.
 */
class ClientPolicy
{
    /**
     * before() est appelée AVANT toutes les autres méthodes.
     * true = autorisé sans autre vérification ; null = on continue avec la méthode demandée.
     */
    public function before(User $user): ?bool
    {
        return $user->isManager() ? true : null; // le responsable a accès à tout
    }

    // Pour un commercial : il faut être le propriétaire (user_id) du client.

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
