<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    use CariSemuaKolom;

    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'nama',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'aktif',
    ];

    protected array $kolomCari = ['nama', 'semester', 'tanggal_mulai', 'tanggal_selesai'];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'aktif' => 'boolean',
        ];
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'tahun_ajaran_id');
    }

    public function jadwalMengajar(): HasMany
    {
        return $this->hasMany(JadwalMengajar::class, 'tahun_ajaran_id');
    }

    public function periodeAudit(): HasMany
    {
        return $this->hasMany(PeriodeAudit::class, 'tahun_ajaran_id');
    }
}