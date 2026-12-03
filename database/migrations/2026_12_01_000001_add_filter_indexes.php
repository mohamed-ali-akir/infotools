<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| INDEX SUR LES COLONNES FILTRÉES OU TRIÉES qui n'en avaient pas encore :
|   - clients.status : filtre « prospect / client » de la liste (le responsable voit tous les clients) ;
|   - products.name  : catalogue trié par nom (portail et API) ;
|   - users.role     : liste des commerciaux proposée au responsable, et règle de validation
|                      « le commercial choisi existe et a bien le rôle commercial ».
| Index simples, sans clé étrangère : le retour arrière (down) les retire sans risque.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->index('status'));
        Schema::table('products', fn (Blueprint $table) => $table->index('name'));
        Schema::table('users', fn (Blueprint $table) => $table->index('role'));
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->dropIndex(['status']));
        Schema::table('products', fn (Blueprint $table) => $table->dropIndex(['name']));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex(['role']));
    }
};
