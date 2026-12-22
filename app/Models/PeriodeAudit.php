<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodeAudit extends Model
{
    use CariSemuaKolom;

    protected $table = 'periode_audit';

    protected $fillable = [
        'tahun_ajaran_id',
        'nama_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'batas_verifikasi',
        'status',
    ];

    protected array $kolomCari = ['nama_periode', 'tanggal_mulai', 'tanggal_selesai', 'batas_verifikasi', 'status'];

    protected array $relasiCari = [
        'tahunAjaran' => ['nama', 'semester'],
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'batas_verifikasi' => 'date',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}