<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JadwalMengajar;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class JadwalMengajarController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $jenisJadwal = trim((string) $request->string('jenis_jadwal'));
        $kelasId = $request->integer('kelas_id') ?: null;
        $guruId = $request->integer('guru_id') ?: null;

        $jadwalList = JadwalMengajar::query()
            ->with([
                'tahunAjaran:id,nama,semester,aktif',
                'kelas:id,nama_kelas,tingkat',
                'guru:id,kode_guru,nama_lengkap',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->when(in_array($jenisJadwal, ['ganjil', 'genap'], true), fn ($q) => $q->where('jenis_jadwal', $jenisJadwal))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($guruId, fn ($q) => $q->where('guru_id', $guruId))
            ->cariSemuaKolom($search)
            ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
            ->orderBy('jam_ke_mulai')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Master/JadwalMengajar', [
            'jadwalList' => $jadwalList,
            'opsiTahunAjaran' => TahunAjaran::query()->orderByDesc('aktif')->orderByDesc('tanggal_mulai')->get(['id', 'nama', 'semester', 'aktif']),
            'opsiKelas' => Kelas::query()->orderBy('nama_kelas')->get(['id', 'nama_kelas', 'tingkat']),
            'opsiGuru' => Guru::query()->where('status_aktif', true)->orderBy('nama_lengkap')->get(['id', 'kode_guru', 'nama_lengkap']),
            'opsiMapel' => MataPelajaran::query()->orderBy('kode_mapel')->get(['id', 'kode_mapel', 'nama_mapel']),
            'filters' => [
                'search' => $search,
                'jenis_jadwal' => $jenisJadwal,
                'kelas_id' => $kelasId ? (string) $kelasId : '',
                'guru_id' => $guruId ? (string) $guruId : '',
            ],
            'bisaKelola' => $request->user()->adalahMasterDeveloper(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validasi($request);
        $this->pastikanTidakBentrok($validated);
        JadwalMengajar::create($validated);

        return back()->with('success', 'Jadwal mengajar berhasil ditambahkan.');
    }

    public function update(Request $request, JadwalMengajar $jadwalMengajar): RedirectResponse
    {
        $validated = $this->validasi($request);
        $this->pastikanTidakBentrok($validated, $jadwalMengajar->id);
        $jadwalMengajar->update($validated);

        return back()->with('success', 'Jadwal mengajar berhasil diperbarui.');
    }

    public function destroy(JadwalMengajar $jadwalMengajar): RedirectResponse
    {
        $jadwalMengajar->delete();

        return back()->with('success', 'Jadwal mengajar berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
            'guru_id' => ['required', 'integer', 'exists:guru,id'],
            'mata_pelajaran_id' => ['required', 'integer', 'exists:mata_pelajaran,id'],
            'jenis_jadwal' => ['required', 'in:ganjil,genap'],
            'hari' => ['required', 'in:senin,selasa,rabu,kamis,jumat,sabtu'],
            'jam_ke_mulai' => ['required', 'integer', 'min:1', 'max:20'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'max:20'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'ruang' => ['nullable', 'string', 'max:50'],
        ]);
    }

    private function pastikanTidakBentrok(array $data, ?int $abaikanId = null): void
    {
        $bentrokKelas = JadwalMengajar::query()
            ->where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->where('jenis_jadwal', $data['jenis_jadwal'])
            ->where('hari', $data['hari'])
            ->where('kelas_id', $data['kelas_id'])
            ->where('jam_ke_mulai', '<=', $data['jam_ke_selesai'])
            ->where('jam_ke_selesai', '>=', $data['jam_ke_mulai'])
            ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->exists();

        if ($bentrokKelas) {
            throw ValidationException::withMessages([
                'jam_ke_mulai' => 'Jadwal kelas bentrok pada hari dan rentang jam pelajaran tersebut.',
            ]);
        }

        $bentrokGuru = JadwalMengajar::query()
            ->where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->where('jenis_jadwal', $data['jenis_jadwal'])
            ->where('hari', $data['hari'])
            ->where('guru_id', $data['guru_id'])
            ->where('jam_ke_mulai', '<=', $data['jam_ke_selesai'])
            ->where('jam_ke_selesai', '>=', $data['jam_ke_mulai'])
            ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->exists();

        if ($bentrokGuru) {
            throw ValidationException::withMessages([
                'guru_id' => 'Guru sudah memiliki jadwal mengajar lain pada jam tersebut.',
            ]);
        }
    }
}