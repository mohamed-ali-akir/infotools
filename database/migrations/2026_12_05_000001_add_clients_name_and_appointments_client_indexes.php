<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| DEUX INDEX QUI MANQUAIENT :
|   - clients.name : le responsable voit tous les clients, triés par nom, sans filtre « user_id » :
|     l'index composite (user_id, name) ne peut pas servir à ce tri ;
|   - appointments.client_id : sert à retrouver les RDV d'un client (suppression en cascade).
|     MySQL le crée tout seul avec la clé étrangère, SQLite non : on ne l'ajoute que s'il manque,
|     sous un nom fixe pour que le retour arrière ne retire jamais l'index implicite de MySQL.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->index('name'));

        if (! Schema::hasIndex('appointments', ['client_id'])) {
            Schema::table('appointments', fn (Blueprint $table) => $table->index('client_id', 'appointments_client_id_index'));
        }
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->dropIndex(['name']));

        if (Schema::hasIndex('appointments', 'appointments_client_id_index')) {
            Schema::table('appointments', fn (Blueprint $table) => $table->dropIndex('appointments_client_id_index'));
        }
    }
};
