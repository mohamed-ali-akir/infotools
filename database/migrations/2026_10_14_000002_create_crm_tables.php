<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| MIGRATION = un fichier PHP qui crée ou modifie des tables. C'est le « script SQL » du projet,
| versionné avec le code : chaque membre de l'équipe obtient la même base avec
|   php artisan migrate               (applique les migrations pas encore jouées)
|   php artisan migrate:fresh --seed  (supprime tout, recrée les tables, remplit le jeu d'essai)
| up() crée, down() annule. Les fichiers sont exécutés dans l'ordre de leur nom (date en préfixe).
|
| Ce fichier crée les tables du CRM. Schéma :
|   users 1──n clients 1──n appointments n──1 users
|               clients 1──n purchases n──1 products
|   audit_logs : journal indépendant (pas de clé étrangère)
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id(); // clé primaire auto-incrémentée « id »
            // foreignId('user_id')->constrained() = colonne user_id + clé étrangère vers users.id
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // commercial propriétaire
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('company')->nullable();
            $table->string('address')->nullable();
            $table->string('status', 20)->default('prospect'); // prospect | client
            $table->timestamps(); // colonnes created_at et updated_at, remplies automatiquement
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique(); // référence produit, unique
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2); // 10 chiffres dont 2 après la virgule
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2); // prix au moment de l'achat (le catalogue peut changer)
            $table->dateTime('purchased_at');
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at')->index(); // index : la recherche des RDV à venir reste rapide
            $table->string('subject');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Journal d'audit (exigence transversale du cahier des charges) : une ligne par
        // INSERT/UPDATE/DELETE sur une table critique, plus les événements de connexion.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index(); // pas de FK : le journal survit à l'utilisateur
            $table->string('table_name', 64)->nullable();
            $table->unsignedBigInteger('row_id')->nullable();
            $table->string('action', 16)->index(); // INSERT | UPDATE | DELETE | LOGIN | LOGIN_FAILED | LOGOUT | ACCESS_DENIED
            $table->json('changed')->nullable();   // {"before": {...}, "after": {...}}
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['table_name', 'row_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'appointments', 'purchases', 'products', 'clients'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
