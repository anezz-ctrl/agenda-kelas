<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['sakit', 'izin', 'alfa']);
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('diperbarui_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['siswa_id', 'tanggal'], 'absensi_siswa_tanggal_unique');
            $table->index(['kelas_id', 'tanggal'], 'absensi_kelas_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_siswa');
    }
};