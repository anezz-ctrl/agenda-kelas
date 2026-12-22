<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    use CariSemuaKolom;

    protected $table = 'kelas';

    protected $fillable = [
        'tahun_ajaran_id',
        'program_keahlian_id',
        'konsentrasi_keahlian_id',
        'tingkat',
        'nama_kelas',
        'wali_kelas_id',
    ];

    protected array $kolomCari = ['tingkat', 'nama_kelas'];

    protected array $relasiCari = [
        'tahunAjaran' => ['nama', 'semester'],
        'programKeahlian' => ['kode', 'nama'],
        'konsentrasiKeahlian' => ['kode', 'nama'],
        'waliKelas' => ['kode_guru', 'nama_lengkap'],
    ];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'program_keahlian_id');
    }

    public function konsentrasiKeahlian(): BelongsTo
    {
        return $this->belongsTo(KonsentrasiKeahlian::class, 'konsentrasi_keahlian_id');
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'kelas_id');
    }

    public function jadwalMengajar(): HasMany
    {
        return $this->hasMany(JadwalMengajar::class, 'kelas_id');
    }

    public function absensiSiswa(): HasMany
    {
        return $this->hasMany(AbsensiSiswa::class, 'kelas_id');
    }

    public function logJamPelajaran(): HasMany
    {
        return $this->hasMany(LogJamPelajaran::class, 'kelas_id');
    }

    public function agendaKelas(): HasMany
    {
        return $this->hasMany(AgendaKelas::class, 'kelas_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'kelas_id');
    }

    public function riwayatCetakRekap(): HasMany
    {
        return $this->hasMany(RiwayatCetakRekap::class, 'kelas_id');
    }
}