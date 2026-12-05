<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Ldap\DemoLdapAuthenticator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Jeu d'essai de l'instance de DÉMONSTRATION hébergée. Lancé à la main :
 *   php artisan db:seed --class=DemoSeeder --force
 *
 * N'a d'effet que si DEMO_MODE=true : sans cette variable, il ne crée aucun compte ni aucune donnée.
 * Les comptes (DemoLdapAuthenticator::ACCOUNTS) ont chacun un mot de passe aléatoire, haché en base et affiché
 * UNE SEULE FOIS dans la console (jamais dans un journal ni un fichier). Relancé, le seeder remplace ces mots de passe.
 * Les clients, rendez-vous et achats ne sont créés que pour un commercial qui n'a encore aucun client.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('ldap.demo')) {
            $this->command?->warn('DEMO_MODE n\'est pas à true : aucun compte de démonstration créé.');

            return;
        }

        if (Product::count() === 0) {
            foreach (DatabaseSeeder::PRODUCTS as [$sku, $name, $description, $price, $stock]) {
                Product::factory()->create(compact('sku', 'name', 'description', 'price', 'stock'));
            }
        }
        $products = Product::all();

        $rows = [];
        foreach (DemoLdapAuthenticator::ACCOUNTS as $username => $account) {
            $password = Str::password(16, symbols: false);

            $user = User::firstOrNew(['username' => $username]);
            // forceFill : « role » n'est pas dans $fillable (protection contre l'injection de champs)
            $user->forceFill([
                'name' => $account['name'],
                'email' => $username.'@'.DemoLdapAuthenticator::DOMAIN,
                'role' => $account['role'],
                'password' => $password, // haché par le cast « hashed » du modèle
            ])->save();

            $rows[] = [$username, $account['role'], $password];

            if (! $user->isManager() && ! $user->clients()->exists()) {
                $this->seedPortfolio($user, $products);
            }
        }

        $this->command?->info('Comptes de démonstration (mots de passe affichés une seule fois, à noter maintenant) :');
        $this->command?->table(['Identifiant', 'Rôle', 'Mot de passe'], $rows);
    }

    /** 1 prospect et 2 clients, avec rendez-vous et achats. */
    private function seedPortfolio(User $user, Collection $products): void
    {
        $prospect = Client::factory()->create(['user_id' => $user->id, 'status' => 'prospect']);
        Appointment::factory()->create(
            ['user_id' => $user->id, 'client_id' => $prospect->id, 'starts_at' => now()->addDays(3)->setTime(10, 0), 'subject' => 'Découverte des besoins']
        );

        Client::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'client'])
            ->each(function (Client $c) use ($user, $products) {
                Appointment::factory()->create(
                    ['user_id' => $user->id, 'client_id' => $c->id, 'starts_at' => now()->subDays(10)->setTime(14, 0), 'subject' => 'Présentation du devis']
                );
                Appointment::factory()->create(
                    ['user_id' => $user->id, 'client_id' => $c->id, 'starts_at' => now()->addDays(7)->setTime(9, 30), 'subject' => 'Point de suivi trimestriel']
                );
                foreach ($products->random(2) as $product) {
                    Purchase::factory()->create(['client_id' => $c->id, 'product_id' => $product->id, 'unit_price' => $product->price]);
                }
            });
    }
}
