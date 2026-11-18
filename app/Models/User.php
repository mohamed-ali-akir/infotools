<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_COMMERCIAL = 'commercial';

    public const ROLE_MANAGER = 'responsable';

    protected $fillable = ['name', 'email', 'username', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => self::ROLE_COMMERCIAL];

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

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
