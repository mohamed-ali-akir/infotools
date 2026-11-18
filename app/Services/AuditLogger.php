<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * SERVICE = une classe qui contient de la logique métier réutilisable, rangée hors des
 * contrôleurs pour qu'ils restent courts. Celui-ci écrit dans le journal d'audit.
 *
 * Deux façons de l'utiliser :
 *  - automatiquement, via le trait Auditable (méthodes created / updated / deleted) ;
 *  - à la main, pour les connexions : $audit->log('LOGIN', userId: $user->id).
 */
class AuditLogger
{
    /**
     * Écrit une ligne dans audit_logs (qui / quand / quoi / avant → après).
     *
     * @param  string  $action  INSERT, UPDATE, DELETE, LOGIN, LOGIN_FAILED, LOGOUT ou ACCESS_DENIED
     * @param  Model|null  $model  la ligne concernée (donne table_name et row_id)
     * @param  array|null  $changed  ['before' => [...], 'after' => [...]]
     * @param  int|null  $userId  par défaut : l'utilisateur connecté
     */
    public function log(string $action, ?Model $model = null, ?array $changed = null, ?int $userId = null): AuditLog
    {
        return AuditLog::create([
            // ?? = « si la valeur de gauche est null, prendre celle de droite »
            'user_id' => $userId ?? auth()->id(),
            // ?-> = « si $model est null, renvoyer null au lieu de planter »
            'table_name' => $model?->getTable(),
            'row_id' => $model?->getKey(),
            'action' => $action,
            'changed' => $changed,
            'ip' => request()->ip(),
            // created_at est rempli automatiquement par Laravel
        ]);
    }

    /** Après une création : on garde toutes les nouvelles valeurs. */
    public function created(Model $model): void
    {
        $this->log('INSERT', $model, ['after' => $this->clean($model, $model->getAttributes())]);
    }

    /** Après une modification : on garde uniquement les colonnes modifiées, avant et après. */
    public function updated(Model $model): void
    {
        // getChanges() = les colonnes qui viennent d'être modifiées (nouvelles valeurs)
        $after = $this->clean($model, $model->getChanges());
        if ($after === []) {
            return; // seul updated_at a changé : rien d'utile à tracer
        }

        // getRawOriginal() = les valeurs AVANT la modification ;
        // array_intersect_key garde seulement les colonnes qui ont changé
        $before = array_intersect_key($model->getRawOriginal(), $after);
        $this->log('UPDATE', $model, ['before' => $before, 'after' => $after]);
    }

    /** Après une suppression : on garde les anciennes valeurs (sinon elles sont perdues). */
    public function deleted(Model $model): void
    {
        $this->log('DELETE', $model, ['before' => $this->clean($model, $model->getRawOriginal())]);
    }

    /** Retire les horodatages et les champs cachés (mots de passe, jetons) avant de journaliser. */
    private function clean(Model $model, array $attributes): array
    {
        // ... (spread) déplie le tableau des champs cachés du modèle dans la liste
        return array_diff_key($attributes, array_flip(['created_at', 'updated_at', ...$model->getHidden()]));
    }
}
