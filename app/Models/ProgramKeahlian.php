<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramKeahlian extends Model
{
    use CariSemuaKolom;

    protected $table = 'program_keahlian';

    protected $fillable = [
        'kode',
        'nama',
        'jumlah_siswa_x',
        'jumlah_siswa_xi',
        'jumlah_siswa_xii',
        'keterangan',
    ];

    protected $appends = ['jumlah_total'];

    protected array $kolomCari = [
        'kode',
        'nama',
        'jumlah_siswa_x',
        'jumlah_siswa_xi',
        'jumlah_siswa_xii',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_siswa_x' => 'integer',
            'jumlah_siswa_xi' => 'integer',
            'jumlah_siswa_xii' => 'integer',
        ];
    }

    public function getJumlahTotalAttribute(): int
    {
        return (int) $this->jumlah_siswa_x + (int) $this->jumlah_siswa_xi + (int) $this->jumlah_siswa_xii;
    }

    public function konsentrasiKeahlian(): HasMany
    {
        return $this->hasMany(KonsentrasiKeahlian::class, 'program_keahlian_id');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'program_keahlian_id');
    }
}