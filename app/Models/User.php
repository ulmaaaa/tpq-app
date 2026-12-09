<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = ['nama', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isKepala(): bool
    {
        return $this->role === 'kepala';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    /** Halaman pertama setelah login, sesuai peran. */
    public function halamanAwal(): string
    {
        return match ($this->role) {
            'admin' => '/admin/dashboard',
            'kepala' => '/kepala/dashboard',
            default => '/guru/kelas-saya',
        };
    }
}
