<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Table « audit_logs » : le journal d'audit exigé par le cahier des charges.
 * Une ligne = qui (user_id), quand (created_at, repris dans la colonne « timestamp » exigée par le
 * cahier des charges), quoi (action sur table_name / row_id),
 * et le détail avant → après (changed, stocké en JSON).
 * Les lignes sont écrites par App\Services\AuditLogger.
 */
class AuditLog extends Model
{
    // Un journal ne se modifie jamais : pas de colonne updated_at (seulement created_at)
    public const UPDATED_AT = null;

    // Colonnes remplissables par AuditLogger::log(). Liste explicite plutôt que $guarded = [] :
    // ni id ni created_at ne peuvent être fixés, même si un jour un tableau venu d'ailleurs arrive ici.
    protected $fillable = ['user_id', 'table_name', 'row_id', 'action', 'changed', 'ip'];

    // changed est stocké en JSON en base ; le cast 'array' le convertit en tableau PHP
    // timestamp : colonne calculée par la base (copie de created_at), jamais écrite par l'application
    protected $casts = ['changed' => 'array', 'created_at' => 'datetime', 'timestamp' => 'datetime'];

    /** Auteur de l'action (null pour un échec de connexion). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        // Journal en lecture seule : toute tentative de modification ou de suppression
        // via l'application provoque une erreur (personne ne peut effacer ses traces).
        static::updating(fn () => throw new LogicException('Le journal d\'audit est en lecture seule.'));
        static::deleting(fn () => throw new LogicException('Le journal d\'audit est en lecture seule.'));
    }
}
