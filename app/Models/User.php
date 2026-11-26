<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_SEKRETARIS = 'sekretaris';
    public const ROLE_USER = 'user';

    public const ROLE_LABELS = [
        self::ROLE_ADMIN => 'Admin (Akses Penuh)',
        self::ROLE_SEKRETARIS => 'Sekretaris (Dokumen & Surat)',
        self::ROLE_USER => 'User Biasa',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSekretaris(): bool
    {
        return $this->role === self::ROLE_SEKRETARIS;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function usahas()
    {
        return $this->belongsToMany(Usaha::class, 'usaha_user')->withPivot('role');
    }
}
