<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table « appointments » : les rendez-vous entre un commercial (user_id) et un client (client_id).
 */
class Appointment extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['user_id', 'client_id', 'starts_at', 'subject', 'notes'];

    // starts_at est stocké en texte dans la base ; le cast le transforme en objet date (Carbon)
    // pour pouvoir écrire $rdv->starts_at->format('d/m/Y H:i') dans les vues.
    protected $casts = ['starts_at' => 'datetime'];

    /** RDV visibles par l'utilisateur : tous pour le responsable, les siens pour un commercial. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isManager() ? $query : $query->where('user_id', $user->id);
    }

    /**
     * RDV à venir, du plus proche au plus lointain.
     * Les scopes se combinent : Appointment::visibleTo($user)->upcoming()->get()
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now())->orderBy('starts_at');
    }

    /** RDV passés, du plus récent au plus ancien (historique). */
    public function scopePast(Builder $query): Builder
    {
        return $query->where('starts_at', '<', now())->orderByDesc('starts_at');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
