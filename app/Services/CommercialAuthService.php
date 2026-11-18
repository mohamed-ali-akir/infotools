<?php

namespace App\Services;

use App\Models\User;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Support\Str;

class CommercialAuthService
{
    public function __construct(
        private LdapAuthenticatorInterface $ldap,
        private AuditLogger $audit,
    ) {}

    public function attempt(string $username, string $password): ?User
    {
        $data = $this->ldap->authenticate($username, $password);

        if (! $data) {
            $this->audit->log('auth.failed', null, null, ['username' => $username]);

            return null;
        }

        $user = User::firstOrNew(['username' => $data['username']]);
        $user->name = $data['name'];
        $user->email = $data['email'] ?? $data['username'].'@'.config('ldap.domain');
        if (! $user->exists) {
            $user->password = Str::random(40); // jamais utilisé : l'authentification passe par l'AD
        }
        $user->save();

        $this->audit->log('auth.login', $user->id);

        return $user;
    }
}
