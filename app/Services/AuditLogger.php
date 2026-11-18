<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Écrit une ligne dans audit_logs (qui / quand / quoi / avant → après). */
class AuditLogger
{
    public function log(string $action, ?Model $model = null, ?array $changed = null, ?int $userId = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'table_name' => $model?->getTable(),
            'row_id' => $model?->getKey(),
            'action' => $action,
            'changed' => $changed,
            'ip' => request()->ip(),
        ]);
    }

    /** Événements Eloquent → INSERT / UPDATE / DELETE avec le diff avant/après. */
    public function created(Model $model): void
    {
        $this->log('INSERT', $model, ['after' => $this->clean($model, $model->getAttributes())]);
    }

    public function updated(Model $model): void
    {
        $after = $this->clean($model, $model->getChanges());
        if ($after === []) {
            return; // seul updated_at a changé : rien d'utile à tracer
        }

        $before = array_intersect_key($model->getRawOriginal(), $after);
        $this->log('UPDATE', $model, ['before' => $before, 'after' => $after]);
    }

    public function deleted(Model $model): void
    {
        $this->log('DELETE', $model, ['before' => $this->clean($model, $model->getRawOriginal())]);
    }

    /** Retire les horodatages et les champs cachés (mots de passe, jetons). */
    private function clean(Model $model, array $attributes): array
    {
        return array_diff_key($attributes, array_flip(['created_at', 'updated_at', ...$model->getHidden()]));
    }
}
