<?php

namespace App\Models;

use App\Models\Concerns\CariSemuaKolom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenRag extends Model
{
    use CariSemuaKolom;

    protected $table = 'dokumen_rag';

    protected $fillable = [
        'judul',
        'kategori',
        'path_file',
        'status_indeks',
        'diunggah_oleh_id',
    ];

    protected array $kolomCari = ['judul', 'kategori', 'status_indeks'];

    protected array $relasiCari = [
        'diunggahOleh' => ['name'],
    ];

    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh_id');
    }
}