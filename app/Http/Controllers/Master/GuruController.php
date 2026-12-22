<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GuruController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Guru::class);

        $search = trim((string) $request->string('search'));

        $guruList = Guru::query()
            ->with([
                'pengguna:id,name,email,role',
                'kelasWali' => fn ($q) => $q->whereHas('tahunAjaran', fn ($tq) => $tq->where('aktif', true))->select('id', 'wali_kelas_id', 'nama_kelas'),
            ])
            ->cariSemuaKolom($search)
            ->orderBy('kode_guru')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Guru $g) => [
                'id' => $g->id,
                'pengguna_id' => $g->pengguna_id,
                'nip' => $g->nip,
                'kode_guru' => $g->kode_guru,
                'nama_lengkap' => $g->nama_lengkap,
                'no_telepon' => $g->no_telepon,
                'status_aktif' => $g->status_aktif,
                'pengguna' => $g->pengguna,
                'kelas_wali_aktif' => $g->kelasWali->first()?->nama_kelas,
                'ada_paraf' => (bool) $g->path_paraf,
                'ada_ttd_digital' => (bool) $g->path_ttd_digital,
                'url_paraf' => $g->path_paraf ? "/tanda-tangan/paraf/{$g->id}?v=" . ($g->updated_at?->timestamp ?? 1) : null,
                'url_ttd_digital' => $g->path_ttd_digital ? "/tanda-tangan/ttd-digital/{$g->id}?v=" . ($g->updated_at?->timestamp ?? 1) : null,
            ]);

        $akunTersedia = User::query()
            ->whereIn('role', ['guru', 'wali_kelas'])
            ->whereDoesntHave('guru')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return Inertia::render('Master/Guru', [
            'guruList' => $guruList,
            'akunTersedia' => $akunTersedia,
            'filters' => ['search' => $search],
            'bisaKelola' => $request->user()->adalahMasterDeveloper(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Guru::class);

        $validated = $request->validate([
            'pengguna_id' => ['nullable', 'integer', 'exists:users,id', 'unique:guru,pengguna_id'],
            'nip' => ['nullable', 'string', 'max:30', 'unique:guru,nip'],
            'kode_guru' => ['required', 'string', 'max:20', 'unique:guru,kode_guru'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'status_aktif' => ['boolean'],
            'email_akun' => ['nullable', 'email', 'unique:users,email', 'required_with:password_akun'],
            'password_akun' => ['nullable', 'string', 'min:8', 'required_with:email_akun'],
            'peran_akun' => ['nullable', 'in:guru,wali_kelas'],
        ]);

        DB::transaction(function () use ($validated): void {
            $penggunaId = $validated['pengguna_id'] ?? null;

            if (! $penggunaId && ! empty($validated['email_akun'])) {
                $akun = User::create([
                    'name' => $validated['nama_lengkap'],
                    'email' => $validated['email_akun'],
                    'password' => $validated['password_akun'],
                    'role' => $validated['peran_akun'] ?? 'guru',
                ]);
                $penggunaId = $akun->id;
            }

            Guru::create([
                'pengguna_id' => $penggunaId,
                'nip' => $validated['nip'] ?? null,
                'kode_guru' => strtoupper(trim($validated['kode_guru'])),
                'nama_lengkap' => $validated['nama_lengkap'],
                'no_telepon' => $validated['no_telepon'] ?? null,
                'status_aktif' => $validated['status_aktif'] ?? true,
            ]);
        });

        return back()->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        Gate::authorize('update', $guru);

        $validated = $request->validate([
            'pengguna_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('guru', 'pengguna_id')->ignore($guru->id)],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('guru', 'nip')->ignore($guru->id)],
            'kode_guru' => ['required', 'string', 'max:20', Rule::unique('guru', 'kode_guru')->ignore($guru->id)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'status_aktif' => ['boolean'],
        ]);

        $validated['kode_guru'] = strtoupper(trim($validated['kode_guru']));
        $guru->update($validated);

        return back()->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        Gate::authorize('delete', $guru);

        try {
            $guru->delete();
        } catch (QueryException) {
            return back()->with('error', 'Data guru tidak dapat dihapus karena masih digunakan di jadwal atau agenda.');
        }

        return back()->with('success', 'Data guru berhasil dihapus.');
    }
}