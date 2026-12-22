<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSiswa;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use App\Models\LogJamPelajaran;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AbsensiSiswa::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $tanggal = trim((string) $request->string('tanggal'));
        $kelasFilter = $request->integer('kelas_id') ?: null;
        $info = null;

        $kelasTerkunciId = $this->tentukanKelasTerkunci($user);

        if ($kelasTerkunciId === -1) {
            $info = $user->adalahWaliKelas()
                ? 'Anda belum memiliki kelas binaan pada tahun ajaran aktif.'
                : 'Akun Anda belum terhubung dengan data siswa.';
            $kelasAktifId = -1;
            $opsiKelas = collect();
        } elseif ($kelasTerkunciId !== null) {
            $kelasAktifId = $kelasTerkunciId;
            $opsiKelas = Kelas::query()->where('id', $kelasTerkunciId)->get(['id', 'nama_kelas', 'tingkat']);
        } else {
            $opsiKelas = Kelas::query()
                ->whereHas('tahunAjaran', fn ($q) => $q->where('aktif', true))
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'tingkat']);
            $kelasAktifId = $kelasFilter ?: $opsiKelas->first()?->id;
        }

        $absensiQuery = AbsensiSiswa::query()
            ->with([
                'kelas:id,nama_kelas',
                'siswa:id,nis,nama_lengkap,jabatan_kelas',
                'dicatatOleh:id,name',
                'diperbaruiOleh:id,name',
            ])
            ->when($kelasAktifId === -1, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($kelasAktifId && $kelasAktifId > 0, fn ($q) => $q->where('kelas_id', $kelasAktifId))
            ->when($tanggal !== '', fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->cariSemuaKolom($search);

        $logJamQuery = LogJamPelajaran::query()
            ->with([
                'kelas:id,nama_kelas',
                'jadwalMengajar.mataPelajaran:id,kode_mapel,nama_mapel',
                'jadwalMengajar.guru:id,nama_lengkap',
                'dicatatOleh:id,name',
            ])
            ->when($kelasAktifId === -1, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($kelasAktifId && $kelasAktifId > 0, fn ($q) => $q->where('kelas_id', $kelasAktifId))
            ->when($tanggal !== '', fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->cariSemuaKolom($search);

        $ringkasanAbsensi = (clone $absensiQuery)
            ->reorder()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ringkasanJam = (clone $logJamQuery)
            ->reorder()
            ->selectRaw('status_jam, COUNT(*) as total')
            ->groupBy('status_jam')
            ->pluck('total', 'status_jam');

        $opsiSiswa = ($kelasAktifId && $kelasAktifId > 0)
            ? Siswa::query()
                ->where('kelas_id', $kelasAktifId)
                ->where('status_aktif', true)
                ->orderBy('nama_lengkap')
                ->get(['id', 'kelas_id', 'nis', 'nama_lengkap', 'jabatan_kelas'])
            : collect();

        $opsiJadwal = ($kelasAktifId && $kelasAktifId > 0)
            ? JadwalMengajar::query()
                ->with(['mataPelajaran:id,nama_mapel', 'guru:id,nama_lengkap'])
                ->where('kelas_id', $kelasAktifId)
                ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
                ->orderBy('jam_ke_mulai')
                ->get(['id', 'kelas_id', 'guru_id', 'mata_pelajaran_id', 'jenis_jadwal', 'hari', 'jam_ke_mulai', 'jam_ke_selesai'])
            : collect();

        return Inertia::render('Absensi/Index', [
            'absensiList' => $absensiQuery->orderByDesc('tanggal')->orderByDesc('id')->paginate(20)->withQueryString(),
            'logJamList' => $logJamQuery->orderByDesc('tanggal')->orderBy('jam_ke_mulai')->paginate(20, ['*'], 'jam_page')->withQueryString(),
            'opsiKelas' => $opsiKelas,
            'opsiSiswa' => $opsiSiswa,
            'opsiJadwal' => $opsiJadwal,
            'ringkasan' => [
                'sakit' => (int) ($ringkasanAbsensi['sakit'] ?? 0),
                'izin' => (int) ($ringkasanAbsensi['izin'] ?? 0),
                'alfa' => (int) ($ringkasanAbsensi['alfa'] ?? 0),
                'jam_terisi' => (int) ($ringkasanJam['terisi'] ?? 0),
                'jam_kosong' => (int) ($ringkasanJam['kosong'] ?? 0),
                'jam_tugas' => (int) ($ringkasanJam['tugas'] ?? 0),
                'jam_izin_guru' => (int) ($ringkasanJam['izin_guru'] ?? 0),
                'jam_lainnya' => (int) ($ringkasanJam['lainnya'] ?? 0),
            ],
            'filters' => [
                'search' => $search,
                'tanggal' => $tanggal,
                'kelas_id' => $kelasAktifId && $kelasAktifId > 0 ? (string) $kelasAktifId : '',
            ],
            'bisaKelola' => Gate::forUser($user)->allows('create', AbsensiSiswa::class),
            'terkunciKelas' => $kelasTerkunciId !== null,
            'info' => $info,
        ]);
    }

    public function storeAbsensi(Request $request): RedirectResponse
    {
        Gate::authorize('create', AbsensiSiswa::class);

        $user = $request->user();
        $kelasId = $this->ambilKelasTujuan($request, $user);

        $validated = $request->validate([
            'siswa_id' => [
                'required',
                'integer',
                Rule::exists('siswa', 'id')->where(fn ($q) => $q->where('kelas_id', $kelasId)),
            ],
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'in:sakit,izin,alfa'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'siswa_id.exists' => 'Siswa tidak terdaftar pada kelas yang dipilih.',
        ]);

        $sudahAda = AbsensiSiswa::query()
            ->where('siswa_id', $validated['siswa_id'])
            ->whereDate('tanggal', $validated['tanggal'])
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa tersebut sudah memiliki catatan absensi pada tanggal yang dipilih.',
            ]);
        }

        AbsensiSiswa::create([
            'kelas_id' => $kelasId,
            'siswa_id' => $validated['siswa_id'],
            'tanggal' => $validated['tanggal'],
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
            'dicatat_oleh_id' => $user->id,
        ]);

        return back()->with('success', 'Absensi siswa berhasil dicatat.');
    }

    public function updateAbsensi(Request $request, AbsensiSiswa $absensiSiswa): RedirectResponse
    {
        Gate::authorize('update', $absensiSiswa);

        $validated = $request->validate([
            'siswa_id' => [
                'required',
                'integer',
                Rule::exists('siswa', 'id')->where(fn ($q) => $q->where('kelas_id', $absensiSiswa->kelas_id)),
            ],
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'in:sakit,izin,alfa'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $duplikat = AbsensiSiswa::query()
            ->where('siswa_id', $validated['siswa_id'])
            ->whereDate('tanggal', $validated['tanggal'])
            ->where('id', '!=', $absensiSiswa->id)
            ->exists();

        if ($duplikat) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa tersebut sudah memiliki catatan absensi lain pada tanggal yang dipilih.',
            ]);
        }

        $absensiSiswa->update([
            'siswa_id' => $validated['siswa_id'],
            'tanggal' => $validated['tanggal'],
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
            'diperbarui_oleh_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Data absensi siswa berhasil diperbarui.');
    }

    public function destroyAbsensi(AbsensiSiswa $absensiSiswa): RedirectResponse
    {
        Gate::authorize('delete', $absensiSiswa);

        $absensiSiswa->delete();

        return back()->with('success', 'Data absensi siswa berhasil dihapus.');
    }

    public function storeLogJam(Request $request): RedirectResponse
    {
        Gate::authorize('create', LogJamPelajaran::class);

        $user = $request->user();
        $kelasId = $this->ambilKelasTujuan($request, $user);

        $validated = $request->validate([
            'jadwal_mengajar_id' => [
                'nullable',
                'integer',
                Rule::exists('jadwal_mengajar', 'id')->where(fn ($q) => $q->where('kelas_id', $kelasId)),
            ],
            'tanggal' => ['required', 'date'],
            'jam_ke_mulai' => ['required', 'integer', 'min:1', 'max:20'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'max:20'],
            'status_jam' => ['required', 'in:terisi,kosong,tugas,izin_guru,lainnya'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'jadwal_mengajar_id.exists' => 'Jadwal tidak sesuai dengan kelas yang dipilih.',
        ]);

        LogJamPelajaran::create([
            'kelas_id' => $kelasId,
            'jadwal_mengajar_id' => $validated['jadwal_mengajar_id'] ?? null,
            'tanggal' => $validated['tanggal'],
            'jam_ke_mulai' => $validated['jam_ke_mulai'],
            'jam_ke_selesai' => $validated['jam_ke_selesai'],
            'status_jam' => $validated['status_jam'],
            'catatan' => $validated['catatan'] ?? null,
            'dicatat_oleh_id' => $user->id,
        ]);

        return back()->with('success', 'Log jam pelajaran berhasil dicatat.');
    }

    public function updateLogJam(Request $request, LogJamPelajaran $logJamPelajaran): RedirectResponse
    {
        Gate::authorize('update', $logJamPelajaran);

        $validated = $request->validate([
            'jadwal_mengajar_id' => [
                'nullable',
                'integer',
                Rule::exists('jadwal_mengajar', 'id')->where(fn ($q) => $q->where('kelas_id', $logJamPelajaran->kelas_id)),
            ],
            'tanggal' => ['required', 'date'],
            'jam_ke_mulai' => ['required', 'integer', 'min:1', 'max:20'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'max:20'],
            'status_jam' => ['required', 'in:terisi,kosong,tugas,izin_guru,lainnya'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $logJamPelajaran->update([
            'jadwal_mengajar_id' => $validated['jadwal_mengajar_id'] ?? null,
            'tanggal' => $validated['tanggal'],
            'jam_ke_mulai' => $validated['jam_ke_mulai'],
            'jam_ke_selesai' => $validated['jam_ke_selesai'],
            'status_jam' => $validated['status_jam'],
            'catatan' => $validated['catatan'] ?? null,
            'diperbarui_oleh_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Log jam pelajaran berhasil diperbarui.');
    }

    public function destroyLogJam(LogJamPelajaran $logJamPelajaran): RedirectResponse
    {
        Gate::authorize('delete', $logJamPelajaran);

        $logJamPelajaran->delete();

        return back()->with('success', 'Log jam pelajaran berhasil dihapus.');
    }

    private function tentukanKelasTerkunci($user): ?int
    {
        if ($user->adalahSiswa()) {
            return $user->siswa?->kelas_id ?? -1;
        }

        if ($user->adalahWaliKelas()) {
            return $user->kelasWaliAktif()?->id ?? -1;
        }

        return null;
    }

    private function ambilKelasTujuan(Request $request, $user): int
    {
        $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
        ]);

        $kelasId = $request->integer('kelas_id');

        if ($user->adalahSiswa() && $user->siswa?->kelas_id !== $kelasId) {
            abort(403, 'Perwakilan siswa hanya dapat mengisi absensi untuk kelasnya sendiri.');
        }

        if ($user->adalahWaliKelas() && $user->kelasWaliAktif()?->id !== $kelasId) {
            abort(403, 'Wali kelas hanya dapat mengisi absensi untuk kelas binaannya.');
        }

        return $kelasId;
    }
}