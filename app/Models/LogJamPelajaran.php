<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogJamPelajaran extends Model
{
    use CariSemuaKolom;

    protected $table = 'log_jam_pelajaran';

    protected $fillable = [
        'kelas_id',
        'jadwal_mengajar_id',
        'tanggal',
        'jam_ke_mulai',
        'jam_ke_selesai',
        'status_jam',
        'catatan',
        'dicatat_oleh_id',
        'diperbarui_oleh_id',
    ];

    protected array $kolomCari = ['tanggal', 'jam_ke_mulai', 'jam_ke_selesai', 'status_jam', 'catatan'];

    protected array $relasiCari = [
        'kelas' => ['nama_kelas'],
        'dicatatOleh' => ['name'],
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jam_ke_mulai' => 'integer',
            'jam_ke_selesai' => 'integer',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function jadwalMengajar(): BelongsTo
    {
        return $this->belongsTo(JadwalMengajar::class, 'jadwal_mengajar_id');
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