<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Ldap\DemoLdapAuthenticator;
use App\Services\Ldap\FakeLdapAuthenticator;
use App\Services\Ldap\LdapAuthenticator;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * SERVICE PROVIDER = la classe de configuration exécutée au démarrage de l'application
 * (déclarée dans bootstrap/providers.php). On y règle les « branchements » globaux.
 */
class AppServiceProvider extends ServiceProvider
{
    /** register() : dire à Laravel quel objet fournir quand une classe en demande un. */
    public function register(): void
    {
        // Quand un constructeur demande LdapAuthenticatorInterface, Laravel donne :
        //  - l'annuaire simulé si LDAP_FAKE=true dans .env (développement, jamais en production) ;
        //  - le vrai Active Directory sinon.
        // L'annuaire simulé accepte « password » pour tous les comptes : hors poste de développement
        // (local) et tests automatiques (testing), on refuse de démarrer la connexion plutôt que
        // d'ouvrir le CRM à n'importe qui (LDAP_FAKE oublié à true). Liste blanche : un serveur de
        // recette (staging) ou un APP_ENV mal tapé est refusé comme la production.
        $this->app->bind(LdapAuthenticatorInterface::class, function () {
            // Démo hébergée : comptes demo.* en base (mots de passe aléatoires), jamais « password ».
            if (config('ldap.demo')) {
                if (config('ldap.fake')) {
                    throw new RuntimeException('DEMO_MODE=true et LDAP_FAKE=true sont incompatibles : mettre LDAP_FAKE=false dans .env.');
                }

                return new DemoLdapAuthenticator;
            }

            if (! config('ldap.fake')) {
                return new LdapAuthenticator;
            }

            if (! $this->app->environment('local', 'testing')) {
                throw new RuntimeException('LDAP_FAKE=true est réservé à APP_ENV=local ou testing : mettre LDAP_FAKE=false dans .env.');
            }

            return new FakeLdapAuthenticator;
        });
    }

    /** boot() : configuration exécutée une fois tout chargé. */
    public function boot(): void
    {
        // Les ressources API renvoient l'objet directement ({"id": 1, ...}) et non
        // {"data": {...}}. Les listes paginées gardent la clé « data » + « links » / « meta ».
        JsonResource::withoutWrapping();

        // En production, tous les liens générés sont en HTTPS (jamais de mot de passe en clair)
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Liens de pagination en HTML simple (la vue par défaut suppose Tailwind, non utilisé ici)
        Paginator::defaultView('pagination');

        // ACCÈS REFUSÉS JOURNALISÉS : Gate::after est appelé après CHAQUE vérification de droits
        // (Policies). Quand la réponse est « non » sur une donnée précise, on écrit ACCESS_DENIED
        // dans l'audit : un commercial qui essaie les identifiants de ses collègues (IDOR) est repéré.
        Gate::after(function (User $user, string $ability, ?bool $result, array $arguments) {
            if ($result === false && ($arguments[0] ?? null) instanceof Model) {
                app(AuditLogger::class)->log('ACCESS_DENIED', $arguments[0], ['ability' => $ability], $user->id);
            }
        });

        // LIMITATION DE DÉBIT (throttling) contre les attaques par force brute.
        // Les noms 'login' et 'api' sont utilisés dans les routes : ->middleware('throttle:login').
        // Au-delà de la limite, Laravel répond automatiquement 429 Too Many Requests.

        // 5 tentatives de connexion / minute par IP + identifiant, ET 20 / minute par IP tous
        // identifiants confondus : sinon il suffirait de changer d'identifiant à chaque essai
        // pour tester un mot de passe courant sur tous les comptes (« password spraying »).
        // Le limiteur passe AVANT la validation : un identifiant envoyé en tableau (username[]=x)
        // ne doit pas faire planter la conversion en texte (erreur 500). Il compte alors comme
        // un identifiant vide, et LoginRequest le refuse ensuite (422).
        RateLimiter::for('login', function (Request $r) {
            $username = $r->input('username');

            return [
                Limit::perMinute(5)->by('login|'.$r->ip().'|'.mb_strtolower(is_string($username) ? $username : '')),
                Limit::perMinute(20)->by('login-ip|'.$r->ip()),
            ];
        });

        // 60 requêtes / minute par utilisateur sur les routes API protégées
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)
            ->by($r->user()?->id ?: $r->ip()));

        // 120 pages / minute par utilisateur sur le portail : bien plus qu'un humain qui clique,
        // mais un script qui aspire toutes les fiches clients ou crée des RDV en boucle est arrêté
        // (avant, seule la page de connexion était limitée).
        RateLimiter::for('web', fn (Request $r) => Limit::perMinute(120)
            ->by('web|'.($r->user()?->id ?: $r->ip())));
    }
}
