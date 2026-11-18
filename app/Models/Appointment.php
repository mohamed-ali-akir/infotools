<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['user_id', 'client_id', 'starts_at', 'subject', 'notes'];

    protected $casts = ['starts_at' => 'datetime'];

    /** RDV visibles par l'utilisateur : tous pour le responsable, les siens pour un commercial. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isManager() ? $query : $query->where('user_id', $user->id);
    }

    /** RDV à venir, du plus proche au plus lointain. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now())->orderBy('starts_at');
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
