<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

/**
 * À ajouter sur les modèles des tables critiques : toute création, modification
 * ou suppression faite via Eloquent est tracée automatiquement dans audit_logs.
 */
trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(fn ($model) => app(AuditLogger::class)->created($model));
        static::updated(fn ($model) => app(AuditLogger::class)->updated($model));
        static::deleted(fn ($model) => app(AuditLogger::class)->deleted($model));
    }
}
