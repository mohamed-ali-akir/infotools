<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
        $this->keepForeignKeyIndex('appointments', 'user_id');
        Schema::table('appointments', fn (Blueprint $table) => $table->dropIndex(['user_id', 'starts_at']));
        $this->keepForeignKeyIndex('clients', 'user_id');
        Schema::table('clients', fn (Blueprint $table) => $table->dropIndex(['user_id', 'name']));
        $this->keepForeignKeyIndex('purchases', 'client_id');
        Schema::table('purchases', fn (Blueprint $table) => $table->dropIndex(['client_id', 'purchased_at']));
    }

    /**
     * MySQL exige un index qui commence par la colonne d'une clé étrangère. À la création de la clé,
     * il en pose un tout seul (nommé comme la clé : appointments_user_id_foreign), mais il peut le
     * retirer sans prévenir quand un autre index commence par la même colonne : ici, l'index composite.
     * Retirer ensuite le composite échouerait (« needed in a foreign key constraint »). On repose donc
     * l'index simple, sous le nom que MySQL lui donnait, avant de retirer le composite.
     * SQLite n'a pas cette exigence : rien à faire.
     */
    private function keepForeignKeyIndex(string $table, string $column): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $hasSimpleIndex = collect(Schema::getIndexes($table))->contains(fn (array $index) => $index['columns'] === [$column]);
        if (! $hasSimpleIndex) {
            Schema::table($table, fn (Blueprint $t) => $t->index($column, "{$table}_{$column}_foreign"));
        }
    }
};
