<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JadwalController extends Controller
{
    public function jadwalKelas(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $jenisJadwal = trim((string) $request->string('jenis_jadwal'));
        $info = null;
        $terkunciKelas = false;

        $kelasId = $request->integer('kelas_id') ?: null;

        if ($user->adalahSiswa()) {
            $terkunciKelas = true;
            $siswa = $user->siswa()->with('kelas:id,nama_kelas,tingkat')->first();

            if (! $siswa) {
                $kelasId = -1;
                $opsiKelas = collect();
                $info = 'Akun Anda belum terhubung dengan data siswa.';
            } else {
                $kelasId = $siswa->kelas_id;
                $opsiKelas = collect([$siswa->kelas]);
            }
        } else {
            $opsiKelas = Kelas::query()
                ->whereHas('tahunAjaran', fn ($q) => $q->where('aktif', true))
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'tingkat']);

            if ($user->adalahWaliKelas() && ! $kelasId) {
                $kelasWali = $user->kelasWaliAktif();
                if ($kelasWali) {
                    $kelasId = $kelasWali->id;
                } else {
                    $info = 'Anda belum memiliki kelas binaan aktif. Anda tetap dapat memilih kelas lain untuk melihat jadwal.';
                }
            }
        }

        $jadwalList = JadwalMengajar::query()
            ->with([
                'tahunAjaran:id,nama,semester,aktif',
                'kelas:id,nama_kelas,tingkat',
                'guru:id,kode_guru,nama_lengkap',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->when($kelasId === -1, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($kelasId && $kelasId > 0, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when(in_array($jenisJadwal, ['ganjil', 'genap'], true), fn ($q) => $q->where('jenis_jadwal', $jenisJadwal))
            ->cariSemuaKolom($search)
            ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('jam_ke_mulai')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Jadwal/JadwalKelas', [
            'jadwalList' => $jadwalList,
            'opsiKelas' => $opsiKelas,
            'filters' => [
                'search' => $search,
                'jenis_jadwal' => $jenisJadwal,
                'kelas_id' => $kelasId && $kelasId > 0 ? (string) $kelasId : '',
            ],
            'terkunciKelas' => $terkunciKelas,
            'info' => $info,
        ]);
    }

    public function jadwalGuru(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $jenisJadwal = trim((string) $request->string('jenis_jadwal'));
        $info = null;
        $terkunciGuru = false;

        $guruId = $request->integer('guru_id') ?: null;

        if ($user->adalahGuru() || $user->adalahWaliKelas()) {
            $terkunciGuru = true;
            $guru = $user->guru;

            if (! $guru) {
                $guruId = -1;
                $opsiGuru = collect();
                $info = 'Akun Anda belum terhubung dengan data guru.';
            } else {
                $guruId = $guru->id;
                $opsiGuru = collect([$guru->only(['id', 'kode_guru', 'nama_lengkap'])]);
            }
        } else {
            $opsiGuru = Guru::query()
                ->where('status_aktif', true)
                ->orderBy('nama_lengkap')
                ->get(['id', 'kode_guru', 'nama_lengkap']);
        }

        $jadwalList = JadwalMengajar::query()
            ->with([
                'tahunAjaran:id,nama,semester,aktif',
                'kelas:id,nama_kelas,tingkat',
                'guru:id,kode_guru,nama_lengkap',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->when($guruId === -1, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($guruId && $guruId > 0, fn ($q) => $q->where('guru_id', $guruId))
            ->when(in_array($jenisJadwal, ['ganjil', 'genap'], true), fn ($q) => $q->where('jenis_jadwal', $jenisJadwal))
            ->cariSemuaKolom($search)
            ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('jam_ke_mulai')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Jadwal/JadwalGuru', [
            'jadwalList' => $jadwalList,
            'opsiGuru' => $opsiGuru,
            'filters' => [
                'search' => $search,
                'jenis_jadwal' => $jenisJadwal,
                'guru_id' => $guruId && $guruId > 0 ? (string) $guruId : '',
            ],
            'terkunciGuru' => $terkunciGuru,
            'info' => $info,
        ]);
    }
}