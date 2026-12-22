<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    use CariSemuaKolom;

    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'kode_mapel',
        'nama_mapel',
        'kelompok',
    ];

    protected array $kolomCari = ['kode_mapel', 'nama_mapel', 'kelompok'];

    public function jadwalMengajar(): HasMany
    {
        return $this->hasMany(JadwalMengajar::class, 'mata_pelajaran_id');
    }

    public function agendaKelas(): HasMany
    {
        return $this->hasMany(AgendaKelas::class, 'mata_pelajaran_id');
    }
}