<?php

namespace App\Providers;

use App\Services\Ldap\FakeLdapAuthenticator;
use App\Services\Ldap\LdapAuthenticator;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LdapAuthenticatorInterface::class, fn () => config('ldap.fake')
            ? new FakeLdapAuthenticator
            : new LdapAuthenticator);
    }

    public function boot(): void
    {
        // 5 tentatives de connexion / minute par IP + identifiant
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)
            ->by($r->ip().'|'.strtolower((string) $r->input('username'))));

        // 60 requêtes / minute par commercial sur les routes API protégées
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)
            ->by($r->user()?->id ?: $r->ip()));
    }
}
