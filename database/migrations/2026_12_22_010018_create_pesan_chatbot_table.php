<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_chatbot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')->constrained('percakapan_chatbot')->cascadeOnDelete();
            $table->enum('peran_pengirim', ['pengguna', 'asisten']);
            $table->longText('isi_pesan');
            $table->json('sumber_rag')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_chatbot');
    }
};