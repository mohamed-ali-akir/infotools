<?php

/*
| COMMANDES ARTISAN personnalisées (lancées dans le terminal avec « php artisan ... »).
*/

use App\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;

// php artisan audit:export [chemin]
// Exporte le journal d'audit en CSV (livrable « export des logs d'audit »), lisible dans Excel.
Artisan::command('audit:export {path=storage/app/audit-logs.csv}', function (string $path) {
    $file = fopen(base_path($path), 'w');
    fputcsv($file, ['id', 'created_at', 'user_id', 'action', 'table_name', 'row_id', 'changed', 'ip']); // en-têtes

    $count = 0;
    // lazy() lit les lignes par paquets : la mémoire reste faible même avec un gros journal
    foreach (AuditLog::orderBy('id')->lazy() as $log) {
        fputcsv($file, [$log->id, $log->created_at, $log->user_id, $log->action, $log->table_name,
            $log->row_id, json_encode($log->changed, JSON_UNESCAPED_UNICODE), $log->ip]);
        $count++;
    }
    fclose($file);

    $this->info("{$count} lignes exportées dans {$path}");
})->purpose('Exporte le journal d\'audit en CSV');
