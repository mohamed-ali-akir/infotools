<?php

/*
| COMMANDES ARTISAN personnalisées (lancées dans le terminal avec « php artisan ... »).
*/

use App\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// php artisan audit:export [chemin]
// Exporte le journal d'audit en CSV (livrable « export des logs d'audit »), lisible dans Excel.
// Le fichier doit être un .csv sous storage/ : le journal (adresses IP, historique) ne doit pas
// pouvoir être écrit dans public/ (lisible par tous) ni écraser un autre fichier du serveur.
Artisan::command('audit:export {path=storage/app/audit-logs.csv}', function (string $path) {
    $dir = realpath(dirname(base_path($path)));
    $storage = realpath(storage_path());
    if ($dir === false || ! str_starts_with($dir.DIRECTORY_SEPARATOR, $storage.DIRECTORY_SEPARATOR)
        || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'csv') {
        $this->error('Chemin refusé : indiquer un fichier .csv dans un dossier existant de storage/.');

        return 1;
    }

    $file = @fopen(base_path($path), 'w'); // @ : l'échec est traité juste en dessous
    if ($file === false) {
        $this->error('Impossible d\'écrire le fichier (droits du dossier ?).');

        return 1;
    }

    // escape: '' = format CSV standard : un guillemet est doublé, même précédé d'une barre
    // oblique inverse. Avec l'ancien réglage par défaut (déprécié en PHP 8.4), les \" du JSON
    // de la colonne « changed » n'étaient pas doublés et Excel coupait la cellule.
    fputcsv($file, ['id', 'created_at', 'user_id', 'action', 'table_name', 'row_id', 'changed', 'ip'], escape: ''); // en-têtes

    $count = 0;
    // lazy() lit les lignes par paquets : la mémoire reste faible même avec un gros journal
    foreach (AuditLog::orderBy('id')->lazy() as $log) {
        fputcsv($file, [$log->id, $log->created_at, $log->user_id, $log->action, $log->table_name,
            $log->row_id, json_encode($log->changed, JSON_UNESCAPED_UNICODE), $log->ip], escape: '');
        $count++;
    }
    fclose($file);

    $this->info("{$count} lignes exportées dans {$path}");
})->purpose('Exporte le journal d\'audit en CSV');

// php artisan audit:analyse
// Exécute les requêtes d'analyse de docs/requetes-audit*.sql et affiche les résultats en tableau.
Artisan::command('audit:analyse', function () {
    $file = DB::getDriverName() === 'sqlite' ? 'requetes-audit.sql' : 'requetes-audit-mysql.sql';
    $sql = preg_replace('/^--.*$/m', '', file_get_contents(base_path('docs/'.$file)));
    $titles = ['RDV modifiés plus de 2 fois dans la même semaine', 'Suppressions par utilisateur',
        'Tentatives d\'accès refusées par utilisateur (IDOR)'];

    foreach (array_values(array_filter(array_map('trim', explode(';', $sql)))) as $i => $query) {
        $rows = array_map(fn ($row) => (array) $row, DB::select($query));
        $this->info(($i + 1).') '.$titles[$i]);
        $rows ? $this->table(array_keys($rows[0]), $rows) : $this->line('   (aucun résultat)');
    }
})->purpose('Affiche les résultats des requêtes d\'analyse du journal d\'audit');

// Tâche planifiée (php artisan schedule:run, lancé chaque minute par cron en production) :
// les jetons d'API expirés depuis plus de 24 h sont supprimés de la base chaque nuit.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
