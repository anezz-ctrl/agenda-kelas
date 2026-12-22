<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AgendaKelasController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\Master\GuruController;
use App\Http\Controllers\Master\JadwalMengajarController;
use App\Http\Controllers\Master\KelasController;
use App\Http\Controllers\Master\KonsentrasiKeahlianController;
use App\Http\Controllers\Master\MataPelajaranController;
use App\Http\Controllers\Master\ProgramKeahlianController;
use App\Http\Controllers\Master\SiswaController;
use App\Http\Controllers\Master\TahunAjaranController;
use App\Http\Controllers\ProfilTandaTanganController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Tahap 4: Operasional Harian (Jadwal, Absensi & Log Jam, Agenda Kelas)
    Route::middleware(['peran:wali_kelas,guru,siswa'])->group(function () {
        Route::get('/jadwal-kelas', [JadwalController::class, 'jadwalKelas'])->name('jadwal-kelas.index');

        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');

        Route::get('/agenda-kelas', [AgendaKelasController::class, 'index'])->name('agenda-kelas.index');
        Route::get('/agenda-kelas/{agendaKelas}/paraf', [AgendaKelasController::class, 'lihatParaf'])->name('agenda-kelas.paraf');
    });

    Route::middleware(['peran:wali_kelas,guru'])->group(function () {
        Route::get('/jadwal-guru', [JadwalController::class, 'jadwalGuru'])->name('jadwal-guru.index');

        Route::post('/agenda-kelas', [AgendaKelasController::class, 'store'])->name('agenda-kelas.store');
        Route::put('/agenda-kelas/{agendaKelas}', [AgendaKelasController::class, 'update'])->name('agenda-kelas.update');
        Route::delete('/agenda-kelas/{agendaKelas}', [AgendaKelasController::class, 'destroy'])->name('agenda-kelas.destroy');
    });

    Route::middleware(['peran:wali_kelas,siswa'])->group(function () {
        Route::post('/absensi', [AbsensiController::class, 'storeAbsensi'])->name('absensi.store');
        Route::put('/absensi/{absensiSiswa}', [AbsensiController::class, 'updateAbsensi'])->name('absensi.update');
        Route::delete('/absensi/{absensiSiswa}', [AbsensiController::class, 'destroyAbsensi'])->name('absensi.destroy');

        Route::post('/log-jam', [AbsensiController::class, 'storeLogJam'])->name('log-jam.store');
        Route::put('/log-jam/{logJamPelajaran}', [AbsensiController::class, 'updateLogJam'])->name('log-jam.update');
        Route::delete('/log-jam/{logJamPelajaran}', [AbsensiController::class, 'destroyLogJam'])->name('log-jam.destroy');
    });

    // Paraf guru & TTD digital wali kelas (disimpan privat, tidak bisa diakses siswa/publik)
    Route::middleware(['peran:wali_kelas,guru'])->group(function () {
        Route::get('/profil-tanda-tangan', [ProfilTandaTanganController::class, 'index'])->name('profil-tanda-tangan.index');
        Route::post('/profil-tanda-tangan/{guru}', [ProfilTandaTanganController::class, 'simpan'])->name('profil-tanda-tangan.simpan');
        Route::get('/tanda-tangan/{jenis}/{guru}', [ProfilTandaTanganController::class, 'lihat'])->name('tanda-tangan.lihat');
    });

    // Master Data (Baca: semua peran kecuali siswa; Kelola: master_developer, khusus siswa + wali_kelas kelasnya)
    Route::prefix('master')->name('master.')->group(function () {
        Route::middleware(['peran:wali_kelas,guru'])->group(function () {
            Route::get('program-keahlian', [ProgramKeahlianController::class, 'index'])->name('program-keahlian.index');
            Route::get('konsentrasi-keahlian', [KonsentrasiKeahlianController::class, 'index'])->name('konsentrasi-keahlian.index');
            Route::get('tahun-ajaran', [TahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
            Route::get('mata-pelajaran', [MataPelajaranController::class, 'index'])->name('mata-pelajaran.index');
            Route::get('guru', [GuruController::class, 'index'])->name('guru.index');
            Route::get('kelas', [KelasController::class, 'index'])->name('kelas.index');
            Route::get('siswa', [SiswaController::class, 'index'])->name('siswa.index');
            Route::get('jadwal', [JadwalMengajarController::class, 'index'])->name('jadwal.index');
        });

        Route::middleware(['peran:wali_kelas'])->group(function () {
            Route::post('siswa', [SiswaController::class, 'store'])->name('siswa.store');
            Route::put('siswa/{siswa}', [SiswaController::class, 'update'])->name('siswa.update');
            Route::delete('siswa/{siswa}', [SiswaController::class, 'destroy'])->name('siswa.destroy');
        });

        Route::middleware(['peran:master_developer'])->group(function () {
            Route::post('program-keahlian', [ProgramKeahlianController::class, 'store'])->name('program-keahlian.store');
            Route::put('program-keahlian/{programKeahlian}', [ProgramKeahlianController::class, 'update'])->name('program-keahlian.update');
            Route::delete('program-keahlian/{programKeahlian}', [ProgramKeahlianController::class, 'destroy'])->name('program-keahlian.destroy');

            Route::post('konsentrasi-keahlian', [KonsentrasiKeahlianController::class, 'store'])->name('konsentrasi-keahlian.store');
            Route::put('konsentrasi-keahlian/{konsentrasiKeahlian}', [KonsentrasiKeahlianController::class, 'update'])->name('konsentrasi-keahlian.update');
            Route::delete('konsentrasi-keahlian/{konsentrasiKeahlian}', [KonsentrasiKeahlianController::class, 'destroy'])->name('konsentrasi-keahlian.destroy');

            Route::post('tahun-ajaran', [TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
            Route::put('tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'update'])->name('tahun-ajaran.update');
            Route::delete('tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'destroy'])->name('tahun-ajaran.destroy');

            Route::post('mata-pelajaran', [MataPelajaranController::class, 'store'])->name('mata-pelajaran.store');
            Route::put('mata-pelajaran/{mataPelajaran}', [MataPelajaranController::class, 'update'])->name('mata-pelajaran.update');
            Route::delete('mata-pelajaran/{mataPelajaran}', [MataPelajaranController::class, 'destroy'])->name('mata-pelajaran.destroy');

            Route::post('guru', [GuruController::class, 'store'])->name('guru.store');
            Route::put('guru/{guru}', [GuruController::class, 'update'])->name('guru.update');
            Route::delete('guru/{guru}', [GuruController::class, 'destroy'])->name('guru.destroy');

            Route::post('kelas', [KelasController::class, 'store'])->name('kelas.store');
            Route::put('kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
            Route::delete('kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');

            Route::post('jadwal', [JadwalMengajarController::class, 'store'])->name('jadwal.store');
            Route::put('jadwal/{jadwalMengajar}', [JadwalMengajarController::class, 'update'])->name('jadwal.update');
            Route::delete('jadwal/{jadwalMengajar}', [JadwalMengajarController::class, 'destroy'])->name('jadwal.destroy');
        });
    });
});