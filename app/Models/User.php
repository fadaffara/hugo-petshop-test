<?php

namespace App\Models;

use App\Notifications\ResetPasswordHugo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_CUSTOMER = 'customer';

    /**
     * "role" SENGAJA tidak ada di sini: form registrasi publik tidak boleh bisa menentukan role.
     * Pelanggan baru selalu 'customer' (diisi RegisteredUserController); admin dibuat lewat seeder/tinker
     * dengan forceFill(['role' => 'admin']).
     */
    protected $fillable = [
        'name',
        'email',
        'no_wa',
        'password',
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

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    /** Halaman utama sesuai role: admin ke Beranda admin (/admin/dashboard), pelanggan ke /dashboard. */
    public function halamanAwal(): string
    {
        return $this->isAdmin() ? route('admin.dashboard') : route('dashboard');
    }

    /** Email reset kata sandi berbahasa Indonesia. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordHugo($token));
    }

    public function pets(): HasMany
    {
        return $this->hasMany(Pet::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
