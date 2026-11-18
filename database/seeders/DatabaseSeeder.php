<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::factory()->count(8)->create();

        foreach (['alice.martin' => 'Alice Martin', 'bob.durand' => 'Bob Durand'] as $username => $name) {
            $user = User::factory()->create([
                'username' => $username,
                'name' => $name,
                'email' => $username.'@corp.local',
            ]);

            Client::factory()->count(3)->create(['user_id' => $user->id])->each(function (Client $client) use ($user, $products) {
                Appointment::factory()->count(2)->create(['user_id' => $user->id, 'client_id' => $client->id]);
                Purchase::factory()->count(3)->create([
                    'client_id' => $client->id,
                    'product_id' => $products->random()->id,
                ]);
            });
        }
    }
}
