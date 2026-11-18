<?php

namespace Tests;

use App\Services\Ldap\FakeLdapAuthenticator;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Aucun appel réseau vers l'AD pendant les tests
        $this->app->bind(LdapAuthenticatorInterface::class, FakeLdapAuthenticator::class);
    }
}
