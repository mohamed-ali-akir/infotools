<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

/**
 * TRAIT = un morceau de code qu'on « colle » dans plusieurs classes avec « use Auditable; ».
 *
 * Ajouté sur un modèle (Client, Appointment, Product, Purchase), il branche 3 événements
 * Eloquent : après chaque création, modification ou suppression, AuditLogger écrit une
 * ligne dans audit_logs. Avantage : aucun contrôleur ne peut « oublier » de journaliser.
 *
 * Laravel appelle automatiquement une méthode nommée boot + NomDuTrait (ici bootAuditable)
 * au démarrage de chaque modèle qui utilise ce trait.
 */
trait Auditable
{
    protected static function bootAuditable(): void
    {
        // app(AuditLogger::class) demande à Laravel une instance du service
        static::created(fn ($model) => app(AuditLogger::class)->created($model));
        static::updated(fn ($model) => app(AuditLogger::class)->updated($model));
        static::deleted(fn ($model) => app(AuditLogger::class)->deleted($model));
    }
}
