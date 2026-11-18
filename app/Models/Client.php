<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use Auditable, HasFactory;

    public const STATUSES = ['prospect', 'client'];

    protected $fillable = ['user_id', 'name', 'email', 'phone', 'company', 'address', 'status'];

    protected $attributes = ['status' => 'prospect'];

    protected static function booted(): void
    {
        // Suppression en cascade côté application (et non par la clé étrangère)
        // pour que chaque RDV / achat supprimé laisse aussi sa trace DELETE dans l'audit.
        static::deleting(function (Client $client) {
            $client->appointments()->get()->each->delete();
            $client->purchases()->get()->each->delete();
        });
    }

    /** Clients visibles par l'utilisateur : tous pour le responsable, les siens pour un commercial. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isManager() ? $query : $query->where('user_id', $user->id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
