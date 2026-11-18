<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * MODÈLE = une classe PHP qui représente UNE TABLE de la base de données.
 * Ici : la table « users » (Laravel déduit le nom : User → users).
 * Un objet User = une ligne de la table. On lit/écrit la base sans écrire de SQL :
 *   User::find(3)                       → SELECT * FROM users WHERE id = 3
 *   User::where('role', 'responsable')  → ... WHERE role = 'responsable'
 *   $user->name = 'Alice'; $user->save() → UPDATE users SET name = 'Alice' ...
 * Ce système s'appelle « Eloquent » (l'ORM de Laravel).
 *
 * Les comptes sont créés automatiquement à la 1re connexion via l'Active Directory
 * (voir App\Services\CommercialAuthService) : on ne crée jamais d'utilisateur à la main.
 */
class User extends Authenticatable // Authenticatable = un User qui peut « se connecter »
{
    // « use » dans une classe = on ajoute des fonctionnalités toutes prêtes (des traits) :
    //  - HasApiTokens : jetons d'API (Sanctum) pour l'appli mobile → $user->createToken()
    //  - HasFactory   : permet User::factory() pour créer de faux utilisateurs dans les tests
    //  - Notifiable   : envoi de notifications (non utilisé ici, fourni par Laravel)
    use HasApiTokens, HasFactory, Notifiable;

    // Constantes pour éviter de taper les chaînes à la main partout (et les fautes de frappe)
    public const ROLE_COMMERCIAL = 'commercial';

    public const ROLE_MANAGER = 'responsable';

    // $fillable = liste blanche des colonnes qu'on a le droit de remplir « en masse »
    // avec User::create([...]). Protection contre l'injection de champs : si un pirate
    // envoie role=responsable dans un formulaire, il sera ignoré car « role » n'y est pas.
    protected $fillable = ['name', 'email', 'username', 'password'];

    // $hidden = colonnes jamais renvoyées quand on transforme l'objet en JSON (API).
    protected $hidden = ['password', 'remember_token'];

    // Valeur par défaut d'un nouvel utilisateur (le moins de droits possible)
    protected $attributes = ['role' => self::ROLE_COMMERCIAL];

    // casts = conversion automatique des colonnes :
    // email_verified_at devient un objet date (Carbon), password est haché automatiquement.
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Le responsable a accès à toutes les données ; un commercial à ses seules données. */
    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    // RELATIONS : décrivent les clés étrangères pour naviguer entre les tables.
    // hasMany = « un utilisateur A PLUSIEURS clients » (clients.user_id pointe vers users.id).
    // Utilisation : $user->clients (collection) ou $user->clients()->where(...) (requête).
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
