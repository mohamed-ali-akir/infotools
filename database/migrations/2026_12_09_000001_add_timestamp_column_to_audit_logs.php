<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| COLONNE « timestamp » DU JOURNAL D'AUDIT : le cahier des charges demande les champs minimum
| user_id, table_name, row_id, action, changed et timestamp. La date de l'action était déjà
| enregistrée dans created_at (convention de Laravel) ; cette colonne l'expose sous le nom exact
| du cahier des charges.
|
| Colonne GÉNÉRÉE (virtualAs) : la base la calcule elle-même à partir de created_at, elle ne
| s'écrit jamais. Aucun code d'écriture ne change (AuditLogger, application C#, triggers), les
| deux valeurs ne peuvent pas diverger, et les lignes déjà présentes l'ont immédiatement.
| « virtual » (et non « stored ») : seul type que SQLite accepte d'ajouter à une table existante.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->timestamp('timestamp')->nullable()->virtualAs('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', fn (Blueprint $table) => $table->dropColumn('timestamp'));
    }
};
