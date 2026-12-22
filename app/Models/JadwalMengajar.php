<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalMengajar extends Model
{
    use CariSemuaKolom;

    protected $table = 'jadwal_mengajar';

    protected $fillable = [
        'tahun_ajaran_id',
        'kelas_id',
        'guru_id',
        'mata_pelajaran_id',
        'jenis_jadwal',
        'hari',
        'jam_ke_mulai',
        'jam_ke_selesai',
        'jam_mulai',
        'jam_selesai',
        'ruang',
    ];

    protected array $kolomCari = [
        'jenis_jadwal',
        'hari',
        'jam_ke_mulai',
        'jam_ke_selesai',
        'jam_mulai',
        'jam_selesai',
        'ruang',
    ];

    protected array $relasiCari = [
        'kelas' => ['nama_kelas', 'tingkat'],
        'guru' => ['kode_guru', 'nama_lengkap'],
        'mataPelajaran' => ['kode_mapel', 'nama_mapel'],
    ];

    protected function casts(): array
    {
        return [
            'jam_ke_mulai' => 'integer',
            'jam_ke_selesai' => 'integer',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function logJamPelajaran(): HasMany
    {
        return $this->hasMany(LogJamPelajaran::class, 'jadwal_mengajar_id');
    }

    public function agendaKelas(): HasMany
    {
        return $this->hasMany(AgendaKelas::class, 'jadwal_mengajar_id');
    }
}