<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Ligne du journal d'audit. Immuable : ni modification ni suppression via l'application. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['changed' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Le journal d\'audit est en lecture seule.'));
        static::deleting(fn () => throw new LogicException('Le journal d\'audit est en lecture seule.'));
    }
}
