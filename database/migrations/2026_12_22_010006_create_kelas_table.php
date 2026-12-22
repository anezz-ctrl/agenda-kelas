<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->foreignId('program_keahlian_id')->constrained('program_keahlian')->restrictOnDelete();
            $table->foreignId('konsentrasi_keahlian_id')->nullable()->constrained('konsentrasi_keahlian')->nullOnDelete();
            $table->enum('tingkat', ['X', 'XI', 'XII']);
            $table->string('nama_kelas', 50);
            $table->foreignId('wali_kelas_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'nama_kelas'], 'kelas_tahun_nama_unique');
            $table->unique(['tahun_ajaran_id', 'wali_kelas_id'], 'kelas_tahun_wali_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};