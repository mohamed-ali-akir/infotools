<?php

namespace Tests\Unit;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\User;
use App\Policies\AppointmentPolicy;
use App\Policies\ClientPolicy;
use Tests\TestCase;

/**
 * Test UNITAIRE des Policies : on appelle directement leurs méthodes, sans requête HTTP
 * ni base de données (les objets User / Client sont construits en mémoire).
 */
class PoliciesTest extends TestCase
{
    private function user(int $id, string $role = User::ROLE_COMMERCIAL): User
    {
        return (new User)->forceFill(['id' => $id, 'role' => $role]);
    }

    public function test_only_the_owner_commercial_is_allowed(): void
    {
        $cases = [
            [new ClientPolicy, (new Client)->forceFill(['user_id' => 1])],
            [new AppointmentPolicy, (new Appointment)->forceFill(['user_id' => 1])],
        ];

        foreach ($cases as [$policy, $model]) {
            $this->assertNull($policy->before($this->user(1)), 'un commercial passe par les règles détaillées');
            foreach (['view', 'update', 'delete'] as $ability) {
                $this->assertTrue($policy->{$ability}($this->user(1), $model), "propriétaire : {$ability}");
                $this->assertFalse($policy->{$ability}($this->user(2), $model), "autre commercial : {$ability}");
            }
        }
    }

    public function test_manager_is_allowed_everything(): void
    {
        $manager = $this->user(99, User::ROLE_MANAGER);

        $this->assertTrue((new ClientPolicy)->before($manager));
        $this->assertTrue((new AppointmentPolicy)->before($manager));
    }
}
