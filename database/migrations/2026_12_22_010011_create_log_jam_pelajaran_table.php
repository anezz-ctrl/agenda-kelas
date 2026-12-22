<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_jam_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('jadwal_mengajar_id')->nullable()->constrained('jadwal_mengajar')->nullOnDelete();
            $table->date('tanggal');
            $table->unsignedTinyInteger('jam_ke_mulai');
            $table->unsignedTinyInteger('jam_ke_selesai');
            $table->enum('status_jam', ['terisi', 'kosong', 'tugas', 'izin_guru', 'lainnya']);
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('diperbarui_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['kelas_id', 'tanggal'], 'log_jam_kelas_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_jam_pelajaran');
    }
};