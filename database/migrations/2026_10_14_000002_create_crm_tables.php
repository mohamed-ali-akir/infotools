<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // commercial propriétaire
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('company')->nullable();
            $table->string('address')->nullable();
            $table->string('status', 20)->default('prospect'); // prospect | client
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->dateTime('purchased_at');
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at')->index();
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
            $table->string('action', 16)->index(); // INSERT | UPDATE | DELETE | LOGIN | LOGIN_FAILED | LOGOUT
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
