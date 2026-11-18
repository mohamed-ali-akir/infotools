<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * POLICY = les règles de DROITS D'ACCÈS sur un modèle (ici : Appointment, un rendez-vous).
 * Chaque méthode répond « oui / non » à : « cet utilisateur peut-il faire cette action
 * sur cette ligne ? ». Laravel trouve la Policy tout seul grâce au nom (Appointment → AppointmentPolicy).
 *
 * Utilisation dans un contrôleur :  Gate::authorize('update', $appointment);
 *  → si la méthode renvoie false, Laravel arrête tout et répond 403 Forbidden.
 * C'est la protection contre l'IDOR : un commercial qui change l'id dans l'URL
 * pour accéder au rendez-vous d'un collègue reçoit un 403.
 */
class AppointmentPolicy
{
    /**
     * before() est appelée AVANT toutes les autres méthodes.
     * true = autorisé sans autre vérification ; null = on continue avec la méthode demandée.
     */
    public function before(User $user): ?bool
    {
        return $user->isManager() ? true : null; // le responsable a accès à tout
    }

    // Pour un commercial : il faut être le propriétaire (user_id) du rendez-vous.

    public function view(User $user, Appointment $appointment): bool
    {
        return $appointment->user_id === $user->id;
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $appointment->user_id === $user->id;
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $appointment->user_id === $user->id;
    }
}
