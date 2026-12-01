<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Table « clients » : clients ET prospects (futurs clients) d'un commercial.
 * La colonne status vaut « prospect » ou « client ».
 * La colonne user_id indique le commercial qui suit ce client (son « propriétaire »).
 */
class Client extends Model
{
    // Auditable : chaque création / modification / suppression est écrite
    // automatiquement dans la table audit_logs (voir app/Models/Concerns/Auditable.php).
    use Auditable, HasFactory;

    public const STATUSES = ['prospect', 'client'];

    // Longueur maximale prise en compte pour la recherche (scopeFilter)
    public const SEARCH_MAX_LENGTH = 100;

    // Colonnes remplissables via Client::create([...]) ou $client->update([...])
    protected $fillable = ['user_id', 'name', 'email', 'phone', 'company', 'address', 'status'];

    // Un nouveau client est un prospect tant qu'on ne dit pas le contraire
    protected $attributes = ['status' => 'prospect'];

    /**
     * booted() est appelée une fois par Laravel au chargement du modèle.
     * On y branche des « événements » : du code exécuté automatiquement
     * avant/après une création, une modification, une suppression...
     */
    protected static function booted(): void
    {
        // Juste AVANT de supprimer un client, on supprime ses RDV et ses achats (cascade).
        // On le fait ici en PHP (et non avec la clé étrangère SQL ON DELETE CASCADE)
        // pour que chaque RDV / achat supprimé passe par Eloquent et laisse donc
        // sa propre trace DELETE dans le journal d'audit.
        static::deleting(function (Client $client) {
            $client->appointments()->get()->each->delete();
            $client->purchases()->get()->each->delete();
        });

        // Quand le responsable réattribue le client à un autre commercial, ses RDV le suivent :
        // le nouveau commercial reprend tout le dossier, l'ancien n'y a plus accès (AppointmentPolicy
        // compare le user_id du RDV). Chaque RDV passe par Eloquent : un UPDATE par RDV dans l'audit.
        static::updated(function (Client $client) {
            if ($client->wasChanged('user_id')) {
                $client->appointments()->where('user_id', '!=', $client->user_id)->get()
                    ->each->update(['user_id' => $client->user_id]);
            }
        });
    }

    /**
     * SCOPE = un filtre réutilisable. Laravel le rend disponible sous le nom visibleTo() :
     *   Client::visibleTo($user)->get()
     * Le responsable voit tous les clients, un commercial seulement les siens.
     * C'est LA règle anti-IDOR pour les listes : on l'écrit une seule fois ici.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isManager() ? $query : $query->where('user_id', $user->id);
    }

    /**
     * Recherche (nom, société ou email) et filtre par statut, utilisés par la liste
     * du portail et par l'API : Client::filter(['q' => 'garage', 'status' => 'prospect']).
     * Les valeurs vides sont ignorées ; un statut inconnu aussi. La recherche est coupée à
     * 100 caractères : un texte géant ferait trois LIKE '%…%' coûteux pour rien.
     * Une recherche envoyée en tableau (?q[]=x) est ignorée : la convertir en texte plantait (500).
     * Dans LIKE, « % » et « _ » sont des jokers : chercher « 50% » ou « a_b » doit trouver ce texte
     * exact, pas « 500 » ni « axb ». On les précède du caractère d'échappement « ! » (ESCAPE '!'),
     * choisi parce qu'il s'écrit pareil en SQLite et en MySQL (la barre « \ » ne s'écrit pas pareil).
     *
     * @param  array{q?: mixed, status?: mixed}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $q = $filters['q'] ?? '';
        $search = is_string($q) ? mb_substr(trim($q), 0, self::SEARCH_MAX_LENGTH) : '';
        $status = $filters['status'] ?? null;
        $motif = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return $query
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereRaw("name LIKE ? ESCAPE '!'", [$motif])
                ->orWhereRaw("company LIKE ? ESCAPE '!'", [$motif])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$motif])))
            ->when(in_array($status, self::STATUSES, true), fn (Builder $q) => $q->where('status', $status));
    }

    /**
     * Crée un client. Il est rattaché au commercial choisi par le responsable (user_id, obligatoire
     * pour lui : voir StoreClientRequest), sinon au commercial qui le crée.
     * Utilisé par le portail ET par l'API : une seule règle.
     *
     * @param  array<string, mixed>  $data  données validées par StoreClientRequest
     */
    public static function createFor(User $creator, array $data): self
    {
        // + fusionne les tableaux, celui de gauche est prioritaire
        return static::create(['user_id' => $data['user_id'] ?? $creator->id] + $data);
    }

    /**
     * Prend un RDV avec ce client. Il est attribué au commercial qui suit le client :
     * quand le responsable crée un RDV, il apparaît dans l'agenda du bon commercial.
     *
     * @param  array<string, mixed>  $data  données validées par StoreAppointmentRequest
     */
    public function scheduleAppointment(array $data): Appointment
    {
        // créer via la relation remplit client_id automatiquement
        return $this->appointments()->create(['user_id' => $this->user_id] + $data);
    }

    /**
     * Achats du client, du plus récent au plus ancien, avec le produit acheté.
     * with('product:...') charge les produits en UNE requête (évite une requête par achat).
     * Utilisé par l'API et par le portail : une seule requête à maintenir.
     */
    public function purchaseHistory(): Collection
    {
        return $this->purchases()->with('product:id,name,sku')->orderByDesc('purchased_at')->get();
    }

    /**
     * Modifie le client, en TRANSACTION : si le commercial change, ses RDV sont transférés
     * dans la même transaction (événement updated de booted()). Si un transfert échoue,
     * le client garde son ancien commercial : jamais un client chez Bob et ses RDV chez Alice.
     *
     * @param  array<string, mixed>  $data  données validées par UpdateClientRequest
     */
    public function updateWithAppointments(array $data): void
    {
        DB::transaction(fn () => $this->update($data));
    }

    /** Supprime le client avec ses RDV et achats, en TRANSACTION : tout ou rien. */
    public function deleteWithHistory(): void
    {
        DB::transaction(fn () => $this->delete());
    }

    // belongsTo = « ce client APPARTIENT À un utilisateur » (via la colonne user_id)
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
