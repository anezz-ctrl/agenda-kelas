<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KonsentrasiKeahlian extends Model
{
    use CariSemuaKolom;

    protected $table = 'konsentrasi_keahlian';

    protected $fillable = [
        'program_keahlian_id',
        'kode',
        'nama',
    ];

    protected array $kolomCari = ['kode', 'nama'];

    protected array $relasiCari = [
        'programKeahlian' => ['kode', 'nama'],
    ];

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'program_keahlian_id');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'konsentrasi_keahlian_id');
    }
}