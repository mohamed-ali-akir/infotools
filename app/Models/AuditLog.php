<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Table « audit_logs » : le journal d'audit exigé par le cahier des charges.
 * Une ligne = qui (user_id), quand (created_at), quoi (action sur table_name / row_id),
 * et le détail avant → après (changed, stocké en JSON).
 * Les lignes sont écrites par App\Services\AuditLogger.
 */
class AuditLog extends Model
{
    // Un journal ne se modifie jamais : pas de colonne updated_at (seulement created_at)
    public const UPDATED_AT = null;

    // $guarded = [] : toutes les colonnes sont remplissables. Sans risque ici car ce
    // modèle n'est jamais rempli avec des données venant directement d'un formulaire.
    protected $guarded = [];

    // changed est stocké en JSON en base ; le cast 'array' le convertit en tableau PHP
    protected $casts = ['changed' => 'array', 'created_at' => 'datetime'];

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
