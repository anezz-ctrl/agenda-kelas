<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaKelas extends Model
{
    use CariSemuaKolom;

    protected $table = 'agenda_kelas';

    protected $fillable = [
        'jadwal_mengajar_id',
        'kelas_id',
        'guru_id',
        'mata_pelajaran_id',
        'tanggal',
        'jam_ke_mulai',
        'jam_ke_selesai',
        'program_diklat',
        'pokok_bahasan',
        'bahan_ajar',
        'tugas',
        'jenis_tugas',
        'sumber_paraf',
        'path_paraf',
    ];

    protected array $kolomCari = [
        'tanggal',
        'jam_ke_mulai',
        'jam_ke_selesai',
        'program_diklat',
        'pokok_bahasan',
        'bahan_ajar',
        'tugas',
        'jenis_tugas',
        'sumber_paraf',
    ];

    protected array $relasiCari = [
        'kelas' => ['nama_kelas'],
        'guru' => ['kode_guru', 'nama_lengkap'],
        'mataPelajaran' => ['kode_mapel', 'nama_mapel'],
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jam_ke_mulai' => 'integer',
            'jam_ke_selesai' => 'integer',
        ];
    }

    public function jadwalMengajar(): BelongsTo
    {
        return $this->belongsTo(JadwalMengajar::class, 'jadwal_mengajar_id');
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
}