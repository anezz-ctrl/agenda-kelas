<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->enum('jenis', ['cek_akhir_bulan', 'kolom_kosong', 'audit_3_bulan', 'info']);
            $table->string('tautan')->nullable();
            $table->timestamp('sudah_dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['pengguna_id', 'sudah_dibaca_pada'], 'notif_pengguna_baca_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};