<?php

namespace App\Http\Controllers;

use App\Models\AgendaKelas;
use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgendaKelasController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AgendaKelas::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $tanggal = trim((string) $request->string('tanggal'));
        $kelasFilter = $request->integer('kelas_id') ?: null;
        $info = null;

        $guru = $user->guru;
        $kelasWali = $user->adalahWaliKelas() ? $user->kelasWaliAktif() : null;

        $query = AgendaKelas::query()
            ->with([
                'kelas:id,nama_kelas,tingkat',
                'guru:id,kode_guru,nama_lengkap',
                'mataPelajaran:id,kode_mapel,nama_mapel',
                'jadwalMengajar:id,jenis_jadwal,hari,jam_ke_mulai,jam_ke_selesai',
            ])
            ->when($tanggal !== '', fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->cariSemuaKolom($search);

        if ($user->adalahSiswa()) {
            if (! $user->siswa) {
                $query->whereRaw('1 = 0');
                $info = 'Akun Anda belum terhubung dengan data siswa.';
            } else {
                $query->where('kelas_id', $user->siswa->kelas_id);
            }
        } elseif ($user->adalahGuru()) {
            if (! $guru) {
                $query->whereRaw('1 = 0');
                $info = 'Akun Anda belum terhubung dengan data guru.';
            } else {
                $query->where('guru_id', $guru->id);
            }
        } elseif ($user->adalahWaliKelas()) {
            if (! $kelasWali && ! $guru) {
                $query->whereRaw('1 = 0');
                $info = 'Akun Anda belum memiliki kelas binaan maupun jadwal mengajar.';
            } else {
                $query->where(function ($sub) use ($kelasWali, $guru): void {
                    if ($kelasWali) {
                        $sub->orWhere('kelas_id', $kelasWali->id);
                    }
                    if ($guru) {
                        $sub->orWhere('guru_id', $guru->id);
                    }
                });
            }
        } elseif ($kelasFilter) {
            $query->where('kelas_id', $kelasFilter);
        }

        $agendaList = $query
            ->orderByDesc('tanggal')
            ->orderBy('jam_ke_mulai')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AgendaKelas $a) => [
                'id' => $a->id,
                'jadwal_mengajar_id' => $a->jadwal_mengajar_id,
                'kelas_id' => $a->kelas_id,
                'guru_id' => $a->guru_id,
                'mata_pelajaran_id' => $a->mata_pelajaran_id,
                'tanggal' => $a->tanggal?->format('Y-m-d'),
                'jam_ke_mulai' => $a->jam_ke_mulai,
                'jam_ke_selesai' => $a->jam_ke_selesai,
                'program_diklat' => $a->program_diklat,
                'pokok_bahasan' => $a->pokok_bahasan,
                'bahan_ajar' => $a->bahan_ajar,
                'tugas' => $a->tugas,
                'jenis_tugas' => $a->jenis_tugas,
                'sumber_paraf' => $a->sumber_paraf,
                'url_paraf' => $a->path_paraf ? "/agenda-kelas/{$a->id}/paraf?v=" . ($a->updated_at?->timestamp ?? 1) : null,
                'kelas' => $a->kelas,
                'guru' => $a->guru,
                'mata_pelajaran' => $a->mataPelajaran,
                'jadwal_mengajar' => $a->jadwalMengajar,
                'bisa_ubah' => Gate::forUser($user)->allows('update', $a),
            ]);

        $opsiJadwal = collect();
        if (Gate::forUser($user)->allows('create', AgendaKelas::class)) {
            $jadwalQuery = JadwalMengajar::query()
                ->with([
                    'kelas:id,nama_kelas',
                    'guru:id,kode_guru,nama_lengkap,path_paraf',
                    'mataPelajaran:id,kode_mapel,nama_mapel',
                ])
                ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
                ->orderBy('jam_ke_mulai');

            if ($user->adalahGuru()) {
                $jadwalQuery->where('guru_id', $guru?->id ?? -1);
            } elseif ($user->adalahWaliKelas()) {
                $jadwalQuery->where(function ($sub) use ($kelasWali, $guru): void {
                    if ($kelasWali) {
                        $sub->orWhere('kelas_id', $kelasWali->id);
                    }
                    if ($guru) {
                        $sub->orWhere('guru_id', $guru->id);
                    }
                });
            }

            $opsiJadwal = $jadwalQuery->get()->map(fn (JadwalMengajar $j) => [
                'id' => $j->id,
                'jenis_jadwal' => $j->jenis_jadwal,
                'hari' => $j->hari,
                'jam_ke_mulai' => $j->jam_ke_mulai,
                'jam_ke_selesai' => $j->jam_ke_selesai,
                'kelas_nama' => $j->kelas?->nama_kelas,
                'mapel_nama' => $j->mataPelajaran?->nama_mapel,
                'guru_nama' => $j->guru?->nama_lengkap,
                'guru_punya_paraf' => (bool) $j->guru?->path_paraf,
            ])->values();
        }

        $opsiKelas = $user->adalahMasterDeveloper()
            ? Kelas::query()->orderBy('nama_kelas')->get(['id', 'nama_kelas'])
            : collect();

        return Inertia::render('Agenda/Index', [
            'agendaList' => $agendaList,
            'opsiJadwal' => $opsiJadwal,
            'opsiKelas' => $opsiKelas,
            'filters' => [
                'search' => $search,
                'tanggal' => $tanggal,
                'kelas_id' => $kelasFilter ? (string) $kelasFilter : '',
            ],
            'bisaBuat' => Gate::forUser($user)->allows('create', AgendaKelas::class),
            'info' => $info,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', AgendaKelas::class);

        $user = $request->user();

        $validated = $request->validate([
            'jadwal_mengajar_id' => ['required', 'integer', 'exists:jadwal_mengajar,id'],
            'tanggal' => ['required', 'date'],
            'jam_ke_mulai' => ['required', 'integer', 'min:1', 'max:20'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'max:20'],
            'program_diklat' => ['required', 'string', 'max:200'],
            'pokok_bahasan' => ['required', 'string'],
            'bahan_ajar' => ['required', 'string'],
            'tugas' => ['nullable', 'string'],
            'jenis_tugas' => ['nullable', 'in:individu,kelompok'],
            'sumber_paraf' => ['required', 'in:profil,manual'],
            'file_paraf' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'required_if:sumber_paraf,manual'],
        ]);

        $jadwal = JadwalMengajar::query()->with('guru')->findOrFail($validated['jadwal_mengajar_id']);

        if ($user->adalahGuru() && $jadwal->guru_id !== $user->guru?->id) {
            abort(403, 'Guru hanya dapat mengisi agenda sesuai jadwal mengajarnya sendiri.');
        }

        if ($user->adalahWaliKelas()) {
            $diKelasWali = $user->kelasWaliAktif()?->id === $jadwal->kelas_id;
            $milikSendiri = $user->guru?->id === $jadwal->guru_id;
            if (! $diKelasWali && ! $milikSendiri) {
                abort(403, 'Wali kelas hanya dapat mengisi agenda kelas binaannya atau jadwal mengajarnya sendiri.');
            }
        }

        $this->pastikanHariCocok($validated['tanggal'], $jadwal->hari);

        $pathParaf = $this->prosesParaf($request, $jadwal->guru, $validated['sumber_paraf'], null);

        AgendaKelas::create([
            'jadwal_mengajar_id' => $jadwal->id,
            'kelas_id' => $jadwal->kelas_id,
            'guru_id' => $jadwal->guru_id,
            'mata_pelajaran_id' => $jadwal->mata_pelajaran_id,
            'tanggal' => $validated['tanggal'],
            'jam_ke_mulai' => $validated['jam_ke_mulai'],
            'jam_ke_selesai' => $validated['jam_ke_selesai'],
            'program_diklat' => $validated['program_diklat'],
            'pokok_bahasan' => $validated['pokok_bahasan'],
            'bahan_ajar' => $validated['bahan_ajar'],
            'tugas' => $validated['tugas'] ?? null,
            'jenis_tugas' => ! empty($validated['tugas']) ? ($validated['jenis_tugas'] ?? null) : null,
            'sumber_paraf' => $validated['sumber_paraf'],
            'path_paraf' => $pathParaf,
        ]);

        return back()->with('success', 'Agenda kelas berhasil disimpan.');
    }

    public function update(Request $request, AgendaKelas $agendaKelas): RedirectResponse
    {
        Gate::authorize('update', $agendaKelas);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_ke_mulai' => ['required', 'integer', 'min:1', 'max:20'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'max:20'],
            'program_diklat' => ['required', 'string', 'max:200'],
            'pokok_bahasan' => ['required', 'string'],
            'bahan_ajar' => ['required', 'string'],
            'tugas' => ['nullable', 'string'],
            'jenis_tugas' => ['nullable', 'in:individu,kelompok'],
            'sumber_paraf' => ['required', 'in:profil,manual'],
            'file_paraf' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $jadwal = $agendaKelas->jadwalMengajar;
        if ($jadwal) {
            $this->pastikanHariCocok($validated['tanggal'], $jadwal->hari);
        }

        $pathParaf = $agendaKelas->path_paraf;
        $gantiParaf = $request->hasFile('file_paraf') || $validated['sumber_paraf'] !== $agendaKelas->sumber_paraf;

        if ($gantiParaf) {
            if ($validated['sumber_paraf'] === 'manual' && ! $request->hasFile('file_paraf') && ! $agendaKelas->path_paraf) {
                throw ValidationException::withMessages([
                    'file_paraf' => 'Unggah file paraf manual terlebih dahulu.',
                ]);
            }
            $guru = $agendaKelas->guru;
            if ($validated['sumber_paraf'] === 'profil' || $request->hasFile('file_paraf')) {
                $pathParaf = $this->prosesParaf($request, $guru, $validated['sumber_paraf'], $agendaKelas->path_paraf);
            }
        }

        $agendaKelas->update([
            'tanggal' => $validated['tanggal'],
            'jam_ke_mulai' => $validated['jam_ke_mulai'],
            'jam_ke_selesai' => $validated['jam_ke_selesai'],
            'program_diklat' => $validated['program_diklat'],
            'pokok_bahasan' => $validated['pokok_bahasan'],
            'bahan_ajar' => $validated['bahan_ajar'],
            'tugas' => $validated['tugas'] ?? null,
            'jenis_tugas' => ! empty($validated['tugas']) ? ($validated['jenis_tugas'] ?? null) : null,
            'sumber_paraf' => $validated['sumber_paraf'],
            'path_paraf' => $pathParaf,
        ]);

        return back()->with('success', 'Agenda kelas berhasil diperbarui.');
    }

    public function destroy(AgendaKelas $agendaKelas): RedirectResponse
    {
        Gate::authorize('delete', $agendaKelas);

        $this->hapusSnapshotJikaAda($agendaKelas->path_paraf);
        $agendaKelas->delete();

        return back()->with('success', 'Agenda kelas berhasil dihapus.');
    }

    public function lihatParaf(AgendaKelas $agendaKelas): StreamedResponse
    {
        Gate::authorize('view', $agendaKelas);

        $path = $agendaKelas->path_paraf;
        $disk = Storage::disk('local');

        if (! $path || ! str_starts_with($path, 'tanda-tangan/') || ! $disk->exists($path)) {
            abort(404, 'Gambar paraf agenda tidak tersedia.');
        }

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function pastikanHariCocok(string $tanggal, string $hariJadwal): void
    {
        $petaHari = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu', 7 => 'minggu'];
        $hariTanggal = $petaHari[Carbon::parse($tanggal)->dayOfWeekIso] ?? '';

        if ($hariTanggal !== $hariJadwal) {
            throw ValidationException::withMessages([
                'tanggal' => "Tanggal tersebut jatuh pada hari {$hariTanggal}, tidak sesuai dengan hari jadwal ({$hariJadwal}).",
            ]);
        }
    }

    private function prosesParaf(Request $request, ?Guru $guru, string $sumberParaf, ?string $pathLama): string
    {
        $disk = Storage::disk('local');

        if ($sumberParaf === 'profil') {
            if (! $guru || ! $guru->path_paraf || ! $disk->exists($guru->path_paraf)) {
                throw ValidationException::withMessages([
                    'sumber_paraf' => 'Paraf profil guru belum diunggah. Unggah di menu Paraf & TTD atau pilih Upload Manual.',
                ]);
            }

            $ekstensi = pathinfo($guru->path_paraf, PATHINFO_EXTENSION) ?: 'png';
            $pathBaru = 'tanda-tangan/agenda-paraf/' . Str::uuid() . '.' . $ekstensi;
            $disk->copy($guru->path_paraf, $pathBaru);
            $this->hapusSnapshotJikaAda($pathLama);

            return $pathBaru;
        }

        $pathBaru = $request->file('file_paraf')->store('tanda-tangan/agenda-paraf', 'local');
        $this->hapusSnapshotJikaAda($pathLama);

        return $pathBaru;
    }

    private function hapusSnapshotJikaAda(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'tanda-tangan/agenda-paraf/')) {
            return;
        }

        $disk = Storage::disk('local');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }
}