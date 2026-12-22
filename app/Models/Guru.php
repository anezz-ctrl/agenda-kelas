<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    use CariSemuaKolom;

    protected $table = 'guru';

    protected $fillable = [
        'pengguna_id',
        'nip',
        'kode_guru',
        'nama_lengkap',
        'no_telepon',
        'path_paraf',
        'path_ttd_digital',
        'status_aktif',
    ];

    protected array $kolomCari = ['nip', 'kode_guru', 'nama_lengkap', 'no_telepon'];

    protected array $relasiCari = [
        'pengguna' => ['name', 'email', 'role'],
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function kelasWali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function jadwalMengajar(): HasMany
    {
        return $this->hasMany(JadwalMengajar::class, 'guru_id');
    }

    public function agendaKelas(): HasMany
    {
        return $this->hasMany(AgendaKelas::class, 'guru_id');
    }
}