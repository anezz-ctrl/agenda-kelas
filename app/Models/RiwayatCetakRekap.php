<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatCetakRekap extends Model
{
    use CariSemuaKolom;

    protected $table = 'riwayat_cetak_rekap';

    protected $fillable = [
        'kelas_id',
        'dicetak_oleh_id',
        'jenis_rekap',
        'tanggal_mulai',
        'tanggal_selesai',
        'path_ttd_wali',
        'nomor_dokumen',
        'dicetak_pada',
    ];

    protected array $kolomCari = ['jenis_rekap', 'tanggal_mulai', 'tanggal_selesai', 'nomor_dokumen'];

    protected array $relasiCari = [
        'kelas' => ['nama_kelas'],
        'dicetakOleh' => ['name'],
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'dicetak_pada' => 'datetime',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function dicetakOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicetak_oleh_id');
    }
}