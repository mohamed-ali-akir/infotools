<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/** Le responsable a accès à tout ; un commercial uniquement à ses propres données (anti-IDOR). */
class AppointmentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isManager() ? true : null; // null = on applique les règles ci-dessous
    }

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
