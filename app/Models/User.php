<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;

use Illuminate\Database\Eloquent\Relations\HasMany;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'pengguna_id');
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'pengguna_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'pengguna_id');
    }

    public function percakapanChatbot(): HasMany
    {
        return $this->hasMany(PercakapanChatbot::class, 'pengguna_id');
    }

    public function adalahMasterDeveloper(): bool
    {
        return $this->role === 'master_developer';
    }

    public function adalahWaliKelas(): bool
    {
        return $this->role === 'wali_kelas';
    }

    public function adalahGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function adalahSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function adalahPerwakilanKelas(): bool
    {
        return $this->siswa?->adalahPerwakilan() ?? false;
    }

    public function kelasWaliAktif(): ?Kelas
    {
        return $this->guru?->kelasWali()
            ->whereHas('tahunAjaran', fn ($q) => $q->where('aktif', true))
            ->first();
    }
}
