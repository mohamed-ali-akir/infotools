<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Ldap\FakeLdapAuthenticator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * SEEDER = remplit la base avec un JEU D'ESSAI. Lancé par : php artisan migrate:fresh --seed
 *
 * Jeu d'essai multi-commerciaux (pour vérifier les droits) :
 *  - 8 produits ;
 *  - 1 responsable (claire.leroy), sans clients propres ;
 *  - 3 commerciaux, chacun avec 2 prospects et 3 clients, des RDV passés et à venir, des achats.
 * Les comptes sont ceux de l'annuaire simulé (mot de passe "password" quand LDAP_FAKE=true).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::factory()->count(8)->create();

        foreach (FakeLdapAuthenticator::USERS as $username => $data) {
            $user = User::factory()->create([
                'username' => $username,
                'name' => $data['name'],
                'email' => $username.'@corp.local',
                'role' => $data['role'],
            ]);

            if ($user->isManager()) {
                continue; // le responsable n'a pas de portefeuille propre
            }

            // 2 prospects (RDV de découverte) + 3 clients (RDV passés/futurs et achats).
            // count(2)->create() crée 2 lignes ; each() exécute la fonction pour chacune.
            Client::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'prospect'])
                ->each(fn (Client $c) => Appointment::factory()->create(['user_id' => $user->id, 'client_id' => $c->id, 'subject' => 'Découverte des besoins']));

            Client::factory()->count(3)->create(['user_id' => $user->id, 'status' => 'client'])
                ->each(function (Client $c) use ($user, $products) {
                    Appointment::factory()->create(['user_id' => $user->id, 'client_id' => $c->id, 'starts_at' => now()->subDays(rand(5, 60))]);
                    Appointment::factory()->create(['user_id' => $user->id, 'client_id' => $c->id]);

                    foreach ($products->random(3) as $product) {
                        Purchase::factory()->create(['client_id' => $c->id, 'product_id' => $product->id, 'unit_price' => $product->price]);
                    }
                });
        }

        $this->simulateActivity();
    }

    /**
     * Quelques actions « réelles » pour alimenter les requêtes d'analyse de l'audit
     * (docs/requetes-audit.sql) : sans elles, les requêtes ne renverraient rien.
     * Auth::setUser() simule l'utilisateur connecté pour que l'audit enregistre son user_id.
     */
    private function simulateActivity(): void
    {
        $alice = User::firstWhere('username', 'alice.martin');
        Auth::setUser($alice);
        $rdv = $alice->appointments()->where('starts_at', '>', now())->first();
        foreach (['10:00', '14:30', '16:00'] as $hour) { // RDV déplacé 3 fois dans la semaine
            $rdv->update(['starts_at' => $rdv->starts_at->setTimeFromTimeString($hour)]);
        }

        $bob = User::firstWhere('username', 'bob.durand');
        Auth::setUser($bob);
        $bob->clients()->where('status', 'prospect')->first()->delete(); // supprime aussi son RDV

        Auth::forgetUser();
    }
}
