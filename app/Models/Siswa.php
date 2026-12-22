<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    use CariSemuaKolom;

    protected $table = 'siswa';

    protected $fillable = [
        'pengguna_id',
        'kelas_id',
        'nis',
        'nisn',
        'nama_lengkap',
        'jenis_kelamin',
        'jabatan_kelas',
        'status_aktif',
    ];

    protected array $kolomCari = ['nis', 'nisn', 'nama_lengkap', 'jenis_kelamin', 'jabatan_kelas'];

    protected array $relasiCari = [
        'kelas' => ['nama_kelas', 'tingkat'],
        'pengguna' => ['email'],
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function adalahPerwakilan(): bool
    {
        return in_array($this->jabatan_kelas, ['km', 'sekretaris'], true);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function absensiSiswa(): HasMany
    {
        return $this->hasMany(AbsensiSiswa::class, 'siswa_id');
    }
}