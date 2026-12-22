<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_rag', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('kategori', 100)->nullable();
            $table->string('path_file');
            $table->enum('status_indeks', ['menunggu', 'terindeks', 'gagal'])->default('menunggu');
            $table->foreignId('diunggah_oleh_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_rag');
    }
};