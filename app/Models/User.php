<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = ['admin', 'manager', 'viewer'];

    protected $fillable = ['name', 'email', 'password', 'role', 'locale', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Peut créer / modifier (admin et gestionnaire). */
    public function canEdit(): bool
    {
        return in_array($this->role, ['admin', 'manager'], true);
    }
}
