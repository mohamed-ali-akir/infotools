<?php

namespace Tests\Unit;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\User;
use App\Policies\AppointmentPolicy;
use App\Policies\ClientPolicy;
use Tests\TestCase;

class PoliciesTest extends TestCase
{
    private function user(int $id): User
    {
        return (new User)->forceFill(['id' => $id]);
    }

    public function test_client_policy_only_allows_owner(): void
    {
        $client = (new Client)->forceFill(['user_id' => 1]);
        $policy = new ClientPolicy;

        $this->assertTrue($policy->view($this->user(1), $client));
        $this->assertTrue($policy->update($this->user(1), $client));
        $this->assertFalse($policy->view($this->user(2), $client));
        $this->assertFalse($policy->update($this->user(2), $client));
    }

    public function test_appointment_policy_only_allows_owner(): void
    {
        $appointment = (new Appointment)->forceFill(['user_id' => 1]);
        $policy = new AppointmentPolicy;

        $this->assertTrue($policy->view($this->user(1), $appointment));
        $this->assertTrue($policy->update($this->user(1), $appointment));
        $this->assertFalse($policy->view($this->user(2), $appointment));
        $this->assertFalse($policy->update($this->user(2), $appointment));
    }
}
