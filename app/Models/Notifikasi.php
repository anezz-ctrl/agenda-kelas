<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use CariSemuaKolom;

    protected $table = 'notifikasi';

    protected $fillable = [
        'pengguna_id',
        'kelas_id',
        'judul',
        'pesan',
        'jenis',
        'tautan',
        'sudah_dibaca_pada',
    ];

    protected array $kolomCari = ['judul', 'pesan', 'jenis'];

    protected array $relasiCari = [
        'kelas' => ['nama_kelas'],
    ];

    protected function casts(): array
    {
        return [
            'sudah_dibaca_pada' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }
}