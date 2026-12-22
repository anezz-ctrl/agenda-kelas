<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiSiswa extends Model
{
    use CariSemuaKolom;

    protected $table = 'absensi_siswa';

    protected $fillable = [
        'kelas_id',
        'siswa_id',
        'tanggal',
        'status',
        'keterangan',
        'dicatat_oleh_id',
        'diperbarui_oleh_id',
    ];

    protected array $kolomCari = ['tanggal', 'status', 'keterangan'];

    protected array $relasiCari = [
        'kelas' => ['nama_kelas'],
        'siswa' => ['nis', 'nama_lengkap'],
        'dicatatOleh' => ['name'],
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh_id');
    }

    public function diperbaruiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh_id');
    }
}