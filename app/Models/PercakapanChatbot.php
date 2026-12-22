<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PercakapanChatbot extends Model
{
    protected $table = 'percakapan_chatbot';

    protected $fillable = [
        'pengguna_id',
        'judul',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanChatbot::class, 'percakapan_id');
    }
}