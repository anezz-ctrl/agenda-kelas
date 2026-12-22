<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_mengajar_id')->nullable()->constrained('jadwal_mengajar')->nullOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('guru')->restrictOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedTinyInteger('jam_ke_mulai');
            $table->unsignedTinyInteger('jam_ke_selesai');
            $table->string('program_diklat', 200);
            $table->text('pokok_bahasan');
            $table->text('bahan_ajar');
            $table->text('tugas')->nullable();
            $table->enum('jenis_tugas', ['individu', 'kelompok'])->nullable();
            $table->enum('sumber_paraf', ['profil', 'manual'])->default('profil');
            $table->string('path_paraf')->nullable();
            $table->timestamps();

            $table->index(['kelas_id', 'tanggal'], 'agenda_kelas_tanggal_idx');
            $table->index(['guru_id', 'tanggal'], 'agenda_guru_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_kelas');
    }
};