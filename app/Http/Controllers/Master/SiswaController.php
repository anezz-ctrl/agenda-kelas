<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SiswaController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Siswa::class);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $kelasFilter = $request->integer('kelas_id') ?: null;

        $kelasWali = $user->adalahWaliKelas() ? $user->kelasWaliAktif() : null;
        $info = null;

        $query = Siswa::query()
            ->with(['kelas:id,nama_kelas,tingkat', 'pengguna:id,name,email,role'])
            ->cariSemuaKolom($search);

        if ($user->adalahWaliKelas()) {
            if ($kelasWali) {
                $query->where('kelas_id', $kelasWali->id);
            } else {
                $query->whereRaw('1 = 0');
                $info = 'Anda belum memiliki kelas binaan pada tahun ajaran aktif.';
            }
        } elseif ($kelasFilter) {
            $query->where('kelas_id', $kelasFilter);
        }

        $siswaList = $query
            ->orderBy('kelas_id')
            ->orderBy('nama_lengkap')
            ->paginate(20)
            ->withQueryString();

        $opsiKelas = $user->adalahWaliKelas()
            ? ($kelasWali ? collect([$kelasWali->only(['id', 'nama_kelas', 'tingkat'])]) : collect())
            : Kelas::query()->orderBy('nama_kelas')->get(['id', 'nama_kelas', 'tingkat']);

        $akunTersedia = User::query()
            ->where('role', 'siswa')
            ->whereDoesntHave('siswa')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Master/Siswa', [
            'siswaList' => $siswaList,
            'opsiKelas' => $opsiKelas,
            'akunTersedia' => $akunTersedia,
            'filters' => [
                'search' => $search,
                'kelas_id' => $kelasFilter ? (string) $kelasFilter : '',
            ],
            'bisaKelola' => $user->adalahMasterDeveloper() || ($user->adalahWaliKelas() && $kelasWali !== null),
            'info' => $info,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Siswa::class);

        $user = $request->user();

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'pengguna_id' => ['nullable', 'integer', 'exists:users,id', 'unique:siswa,pengguna_id'],
            'nis' => ['required', 'string', 'max:30', 'unique:siswa,nis'],
            'nisn' => ['nullable', 'string', 'max:30', 'unique:siswa,nisn'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'jabatan_kelas' => ['required', 'in:anggota,km,sekretaris'],
            'status_aktif' => ['boolean'],
            'email_akun' => ['nullable', 'email', 'unique:users,email', 'required_with:password_akun'],
            'password_akun' => ['nullable', 'string', 'min:8', 'required_with:email_akun'],
        ]);

        if ($user->adalahWaliKelas()) {
            $kelasWali = $user->kelasWaliAktif();
            if (! $kelasWali || (int) $validated['kelas_id'] !== $kelasWali->id) {
                abort(403, 'Wali kelas hanya dapat menambahkan siswa di kelas binaannya sendiri.');
            }
        }

        $statusAktif = $validated['status_aktif'] ?? true;
        if ($statusAktif) {
            $this->pastikanKuotaPerwakilan((int) $validated['kelas_id'], $validated['jabatan_kelas']);
        }

        DB::transaction(function () use ($validated, $statusAktif): void {
            $penggunaId = $validated['pengguna_id'] ?? null;

            if (! $penggunaId && ! empty($validated['email_akun'])) {
                $akun = User::create([
                    'name' => $validated['nama_lengkap'],
                    'email' => $validated['email_akun'],
                    'password' => $validated['password_akun'],
                    'role' => 'siswa',
                ]);
                $penggunaId = $akun->id;
            }

            Siswa::create([
                'pengguna_id' => $penggunaId,
                'kelas_id' => $validated['kelas_id'],
                'nis' => trim($validated['nis']),
                'nisn' => $validated['nisn'] ?? null,
                'nama_lengkap' => $validated['nama_lengkap'],
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
                'jabatan_kelas' => $validated['jabatan_kelas'],
                'status_aktif' => $statusAktif,
            ]);
        });

        return back()->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        Gate::authorize('update', $siswa);

        $user = $request->user();

        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'pengguna_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('siswa', 'pengguna_id')->ignore($siswa->id)],
            'nis' => ['required', 'string', 'max:30', Rule::unique('siswa', 'nis')->ignore($siswa->id)],
            'nisn' => ['nullable', 'string', 'max:30', Rule::unique('siswa', 'nisn')->ignore($siswa->id)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'jabatan_kelas' => ['required', 'in:anggota,km,sekretaris'],
            'status_aktif' => ['boolean'],
        ]);

        if ($user->adalahWaliKelas()) {
            $kelasWali = $user->kelasWaliAktif();
            if (! $kelasWali || (int) $validated['kelas_id'] !== $kelasWali->id) {
                abort(403, 'Wali kelas tidak dapat memindahkan siswa ke luar kelas binaannya.');
            }
        }

        $statusAktif = $validated['status_aktif'] ?? true;
        if ($statusAktif) {
            $this->pastikanKuotaPerwakilan((int) $validated['kelas_id'], $validated['jabatan_kelas'], $siswa->id);
        }

        $siswa->update([
            'pengguna_id' => $validated['pengguna_id'] ?? null,
            'kelas_id' => $validated['kelas_id'],
            'nis' => trim($validated['nis']),
            'nisn' => $validated['nisn'] ?? null,
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'jabatan_kelas' => $validated['jabatan_kelas'],
            'status_aktif' => $statusAktif,
        ]);

        return back()->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        Gate::authorize('delete', $siswa);

        $siswa->delete();

        return back()->with('success', 'Data siswa berhasil dihapus.');
    }

    private function pastikanKuotaPerwakilan(int $kelasId, string $jabatan, ?int $abaikanSiswaId = null): void
    {
        if (! in_array($jabatan, ['km', 'sekretaris'], true)) {
            return;
        }

        $sudahAda = Siswa::query()
            ->where('kelas_id', $kelasId)
            ->where('status_aktif', true)
            ->where('jabatan_kelas', $jabatan)
            ->when($abaikanSiswaId, fn ($q) => $q->where('id', '!=', $abaikanSiswaId))
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'jabatan_kelas' => 'Jabatan ' . strtoupper($jabatan) . ' di kelas ini sudah terisi (maksimal 1 KM dan 1 Sekretaris per kelas).',
            ]);
        }

        $jumlahPerwakilan = Siswa::query()
            ->where('kelas_id', $kelasId)
            ->where('status_aktif', true)
            ->whereIn('jabatan_kelas', ['km', 'sekretaris'])
            ->when($abaikanSiswaId, fn ($q) => $q->where('id', '!=', $abaikanSiswaId))
            ->count();

        if ($jumlahPerwakilan >= 2) {
            throw ValidationException::withMessages([
                'jabatan_kelas' => 'Satu kelas maksimal memiliki 2 perwakilan aktif (KM dan Sekretaris).',
            ]);
        }
    }
}