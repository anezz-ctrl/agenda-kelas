<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_cetak_rekap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('dicetak_oleh_id')->constrained('users')->restrictOnDelete();
            $table->enum('jenis_rekap', ['bulanan', 'triwulan']);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('path_ttd_wali')->nullable();
            $table->string('nomor_dokumen', 100)->nullable();
            $table->timestamp('dicetak_pada');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_cetak_rekap');
    }
};