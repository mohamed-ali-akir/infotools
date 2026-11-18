<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CommercialAuthService;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Service de connexion testé seul. L'annuaire est remplacé par un MOCK (faux objet
 * programmé avec Mockery) : on décide ce qu'il renvoie pour tester chaque cas.
 */
class CommercialAuthServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_is_created_then_updated_from_directory_data(): void
    {
        $ldap = Mockery::mock(LdapAuthenticatorInterface::class);
        $ldap->shouldReceive('authenticate')->twice()->andReturn(
            ['username' => 'carl.petit', 'name' => 'Carl Petit', 'email' => null],
            ['username' => 'carl.petit', 'name' => 'Carl P. Petit', 'email' => 'carl@corp.local'],
        );
        $this->app->instance(LdapAuthenticatorInterface::class, $ldap);
        $service = $this->app->make(CommercialAuthService::class);

        $first = $service->attempt('carl.petit', 'x');
        $this->assertSame('carl.petit@'.config('ldap.domain'), $first->email); // email de repli

        $second = $service->attempt('carl.petit', 'x');
        $this->assertSame($first->id, $second->id);
        $this->assertSame('Carl P. Petit', $second->name);
        $this->assertSame(1, User::count());
    }

    public function test_attempt_returns_null_when_directory_refuses(): void
    {
        $ldap = Mockery::mock(LdapAuthenticatorInterface::class);
        $ldap->shouldReceive('authenticate')->once()->andReturn(null);
        $this->app->instance(LdapAuthenticatorInterface::class, $ldap);

        $this->assertNull($this->app->make(CommercialAuthService::class)->attempt('x', 'y'));
        $this->assertSame(0, User::count());
    }
}
