<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| INDEX COMPOSITES : les listes filtrent toujours par propriétaire puis trient par date ou par nom.
| Un index sur (user_id, starts_at) sert les deux à la fois : la base lit directement les lignes
| du commercial, déjà dans l'ordre, au lieu de trier tous ses RDV à chaque affichage.
|   - agenda et historique : appointments (user_id, starts_at) ;
|   - liste des clients    : clients (user_id, name) ;
|   - achats d'un client   : purchases (client_id, purchased_at).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->index(['user_id', 'starts_at']));
        Schema::table('clients', fn (Blueprint $table) => $table->index(['user_id', 'name']));
        Schema::table('purchases', fn (Blueprint $table) => $table->index(['client_id', 'purchased_at']));
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropIndex(['user_id', 'starts_at']));
        Schema::table('clients', fn (Blueprint $table) => $table->dropIndex(['user_id', 'name']));
        Schema::table('purchases', fn (Blueprint $table) => $table->dropIndex(['client_id', 'purchased_at']));
    }
};
