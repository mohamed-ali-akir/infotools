<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Ldap\FakeLdapAuthenticator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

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
    /** Catalogue InfoTools : logiciels et matériel (référence, nom, description, prix HT, stock). */
    private const PRODUCTS = [
        ['IT-CRM-PRO', 'InfoTools CRM Pro', 'Licence annuelle du CRM, par utilisateur', 390.00, 500],
        ['IT-FACT', 'InfoTools Facturation', 'Module de facturation et devis, licence annuelle', 240.00, 500],
        ['IT-STOCK', 'InfoTools Stock', 'Gestion des stocks multi-entrepôts, licence annuelle', 290.00, 500],
        ['IT-MOBILE', 'InfoTools Mobile', 'Application mobile commerciaux, par appareil', 90.00, 1000],
        ['SRV-TOUR-1', 'Serveur tour PME', 'Serveur 8 cœurs, 32 Go RAM, 2 × 1 To RAID 1', 2150.00, 12],
        ['NAS-4B', 'NAS 4 baies', 'Stockage réseau pour sauvegardes, 4 × 4 To', 980.00, 20],
        ['SW-24P', 'Switch 24 ports PoE', 'Switch administrable gigabit, 24 ports PoE+', 420.00, 35],
        ['PREST-INST', 'Installation sur site', 'Journée d\'installation et de paramétrage par un technicien', 650.00, 100],
    ];

    /** Objets de RDV réalistes (le premier sert aux prospects). */
    private const SUBJECTS = ['Découverte des besoins', 'Démonstration InfoTools CRM', 'Présentation du devis',
        'Point de suivi trimestriel', 'Formation des utilisateurs', 'Renouvellement des licences'];

    public function run(): void
    {
        $products = collect(self::PRODUCTS)->map(fn (array $p) => Product::factory()->create(
            ['sku' => $p[0], 'name' => $p[1], 'description' => $p[2], 'price' => $p[3], 'stock' => $p[4]]
        ));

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
                ->each(fn (Client $c) => Appointment::factory()->create(
                    ['user_id' => $user->id, 'client_id' => $c->id, 'starts_at' => self::slot(rand(1, 30)), 'subject' => self::SUBJECTS[0]]
                ));

            Client::factory()->count(3)->create(['user_id' => $user->id, 'status' => 'client'])
                ->each(function (Client $c) use ($user, $products) {
                    $rdv = ['user_id' => $user->id, 'client_id' => $c->id];
                    Appointment::factory()->create($rdv + ['starts_at' => self::slot(-rand(5, 60)), 'subject' => self::SUBJECTS[rand(1, 2)]]);
                    Appointment::factory()->create($rdv + ['starts_at' => self::slot(rand(1, 30)), 'subject' => self::SUBJECTS[rand(2, 5)]]);

                    foreach ($products->random(3) as $product) {
                        Purchase::factory()->create(['client_id' => $c->id, 'product_id' => $product->id, 'unit_price' => $product->price]);
                    }
                });
        }

        $this->simulateActivity();
    }

    /** Créneau réaliste dans $days jours (négatif = passé) : entre 9 h et 17 h, à l'heure ou à la demie. */
    private static function slot(int $days): Carbon
    {
        return now()->addDays($days)->setTime(rand(9, 17), rand(0, 1) * 30);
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
        foreach (['08:15', '12:45', '18:15'] as $hour) { // RDV déplacé 3 fois dans la semaine (heures hors créneaux du seeder : vrais changements)
            $rdv->update(['starts_at' => $rdv->starts_at->setTimeFromTimeString($hour)]);
        }

        $bob = User::firstWhere('username', 'bob.durand');
        Auth::setUser($bob);
        $bob->clients()->where('status', 'prospect')->first()->delete(); // supprime aussi son RDV

        // Bob tente deux fois d'ouvrir un client d'Alice : refusé et tracé ACCESS_DENIED
        $aliceClient = $alice->clients()->first();
        Gate::forUser($bob)->allows('view', $aliceClient);
        Gate::forUser($bob)->allows('update', $aliceClient);

        Auth::forgetUser();
    }
}
