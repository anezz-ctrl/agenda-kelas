<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\ProgramKeahlian;
use App\Models\TahunAjaran;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Kelas::class);

        $search = trim((string) $request->string('search'));

        $kelasList = Kelas::query()
            ->with([
                'tahunAjaran:id,nama,semester,aktif',
                'programKeahlian:id,kode,nama',
                'konsentrasiKeahlian:id,kode,nama',
                'waliKelas:id,kode_guru,nama_lengkap',
            ])
            ->withCount('siswa')
            ->cariSemuaKolom($search)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/Kelas', [
            'kelasList' => $kelasList,
            'opsiTahunAjaran' => TahunAjaran::query()->orderByDesc('aktif')->orderByDesc('tanggal_mulai')->get(['id', 'nama', 'semester', 'aktif']),
            'opsiProgram' => ProgramKeahlian::query()->orderBy('kode')->get(['id', 'kode', 'nama']),
            'opsiKonsentrasi' => KonsentrasiKeahlian::query()->orderBy('kode')->get(['id', 'program_keahlian_id', 'kode', 'nama']),
            'opsiGuru' => Guru::query()->where('status_aktif', true)->orderBy('nama_lengkap')->get(['id', 'kode_guru', 'nama_lengkap']),
            'filters' => ['search' => $search],
            'bisaKelola' => $request->user()->adalahMasterDeveloper(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Kelas::class);

        $validated = $this->validasi($request);
        Kelas::create($validated);

        return back()->with('success', 'Data kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        Gate::authorize('update', $kelas);

        $validated = $this->validasi($request, $kelas->id);
        $kelas->update($validated);

        return back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        Gate::authorize('delete', $kelas);

        try {
            $kelas->delete();
        } catch (QueryException) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena masih memiliki data siswa.');
        }

        return back()->with('success', 'Data kelas berhasil dihapus.');
    }

    private function validasi(Request $request, ?int $kelasId = null): array
    {
        $tahunId = $request->integer('tahun_ajaran_id');
        $programId = $request->integer('program_keahlian_id');

        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'program_keahlian_id' => ['required', 'integer', 'exists:program_keahlian,id'],
            'konsentrasi_keahlian_id' => [
                'nullable',
                'integer',
                Rule::exists('konsentrasi_keahlian', 'id')->where(fn ($q) => $q->where('program_keahlian_id', $programId)),
            ],
            'tingkat' => ['required', 'in:X,XI,XII'],
            'nama_kelas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kelas', 'nama_kelas')
                    ->where(fn ($q) => $q->where('tahun_ajaran_id', $tahunId))
                    ->ignore($kelasId),
            ],
            'wali_kelas_id' => [
                'nullable',
                'integer',
                'exists:guru,id',
                Rule::unique('kelas', 'wali_kelas_id')
                    ->where(fn ($q) => $q->where('tahun_ajaran_id', $tahunId))
                    ->ignore($kelasId),
            ],
        ], [
            'wali_kelas_id.unique' => 'Guru tersebut sudah menjadi wali kelas di kelas lain pada tahun ajaran ini.',
            'konsentrasi_keahlian_id.exists' => 'Konsentrasi keahlian tidak sesuai dengan program keahlian yang dipilih.',
        ]);

        $validated['nama_kelas'] = trim($validated['nama_kelas']);

        return $validated;
    }
}