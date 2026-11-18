<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;

// Export du journal d'audit en CSV (livrable « export des logs d'audit »)
Artisan::command('audit:export {path=storage/app/audit-logs.csv}', function (string $path) {
    $file = fopen(base_path($path), 'w');
    fputcsv($file, ['id', 'created_at', 'user_id', 'action', 'table_name', 'row_id', 'changed', 'ip']);

    $count = 0;
    foreach (AuditLog::orderBy('id')->lazy() as $log) {
        fputcsv($file, [$log->id, $log->created_at, $log->user_id, $log->action, $log->table_name,
            $log->row_id, json_encode($log->changed, JSON_UNESCAPED_UNICODE), $log->ip]);
        $count++;
    }
    fclose($file);

    $this->info("{$count} lignes exportées dans {$path}");
})->purpose('Exporte le journal d\'audit en CSV');
