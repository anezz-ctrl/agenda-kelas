<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->string('nis', 30)->unique();
            $table->string('nisn', 30)->nullable()->unique();
            $table->string('nama_lengkap', 150);
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->enum('jabatan_kelas', ['anggota', 'km', 'sekretaris'])->default('anggota');
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->index(['kelas_id', 'jabatan_kelas'], 'siswa_kelas_jabatan_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};