<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanChatbot extends Model
{
    protected $table = 'pesan_chatbot';

    protected $fillable = [
        'percakapan_id',
        'peran_pengirim',
        'isi_pesan',
        'sumber_rag',
    ];

    protected function casts(): array
    {
        return [
            'sumber_rag' => 'array',
        ];
    }

    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(PercakapanChatbot::class, 'percakapan_id');
    }
}