<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'specialty',      // Para médicos: pediatria, ginecologia, cardiologia, etc.
        'license_number', // Número de colegiado / licencia profesional
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByRole($query, string $role)
    {
        return $query->role($role);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Devuelve un array con toda la info del usuario para la API.
     */
    public function toAuthArray(): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'email'          => $this->email,
            'phone'          => $this->phone,
            'specialty'      => $this->specialty,
            'license_number' => $this->license_number,
            'is_active'      => $this->is_active,
            'roles'          => $this->roles()->pluck('name'),
            'permissions'    => $this->getAllPermissions()->pluck('name'),
        ];
    }
}
