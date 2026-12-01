<?php

namespace Tests;

use App\Services\Ldap\FakeLdapAuthenticator;
use App\Services\Ldap\LdapAuthenticatorInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Classe parente de tous les tests. Comment lire un test :
 *  - chaque méthode test_xxx() est un test indépendant, lancé par « php artisan test » ;
 *  - tests/Unit    : on teste une classe seule (rapide, sans HTTP) ;
 *  - tests/Feature : on simule de vraies requêtes HTTP ($this->getJson('/api/v1/...'), $this->post(...))
 *    et on vérifie la réponse (assertOk = 200, assertForbidden = 403, assertStatus(422)...)
 *    et l'état de la base (assertDatabaseHas, assertModelMissing...).
 *  - « use RefreshDatabase » : base SQLite en mémoire, vidée entre chaque test ;
 *  - Sanctum::actingAs($user) / $this->actingAs($user) : simule un utilisateur connecté ;
 *  - User::factory()->create() : crée des données de test (voir database/factories).
 * La configuration (base en mémoire, etc.) est dans phpunit.xml.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Aucun appel réseau vers l'AD pendant les tests : on force l'annuaire simulé
        // (comptes alice.martin, claire.leroy... mot de passe « password »)
        $this->app->bind(LdapAuthenticatorInterface::class, FakeLdapAuthenticator::class);
    }

    /**
     * Valeur d'une clé de .env.example (null si absente). Ce fichier est copié tel quel par les
     * nouveaux arrivants et par la CI : plusieurs tests vérifient que ses valeurs par défaut sont sûres.
     */
    protected function envExample(string $key): ?string
    {
        preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', (string) file_get_contents(base_path('.env.example')), $m);

        return isset($m[1]) ? trim($m[1]) : null;
    }
}
