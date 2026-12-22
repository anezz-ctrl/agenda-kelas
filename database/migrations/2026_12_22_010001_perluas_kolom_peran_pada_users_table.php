<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('user')->change();
        });
    }

    public function down(): void
    {
        // Dibiarkan string agar rollback aman bila sudah ada peran baru (master_developer/wali_kelas/guru/siswa)
    }
};