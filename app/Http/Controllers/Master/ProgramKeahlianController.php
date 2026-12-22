<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ProgramKeahlian;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProgramKeahlianController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $programList = ProgramKeahlian::query()
            ->withCount(['konsentrasiKeahlian', 'kelas'])
            ->cariSemuaKolom($search)
            ->orderBy('kode')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/ProgramKeahlian', [
            'programList' => $programList,
            'totalSiswaTarget' => (int) ProgramKeahlian::query()
                ->selectRaw('COALESCE(SUM(jumlah_siswa_x + jumlah_siswa_xi + jumlah_siswa_xii), 0) as total')
                ->value('total'),
            'filters' => ['search' => $search],
            'bisaKelola' => $request->user()->adalahMasterDeveloper(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:program_keahlian,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'jumlah_siswa_x' => ['required', 'integer', 'min:0'],
            'jumlah_siswa_xi' => ['required', 'integer', 'min:0'],
            'jumlah_siswa_xii' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        ProgramKeahlian::create($validated);

        return back()->with('success', 'Program keahlian berhasil ditambahkan.');
    }

    public function update(Request $request, ProgramKeahlian $programKeahlian): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('program_keahlian', 'kode')->ignore($programKeahlian->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jumlah_siswa_x' => ['required', 'integer', 'min:0'],
            'jumlah_siswa_xi' => ['required', 'integer', 'min:0'],
            'jumlah_siswa_xii' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        $programKeahlian->update($validated);

        return back()->with('success', 'Program keahlian berhasil diperbarui.');
    }

    public function destroy(ProgramKeahlian $programKeahlian): RedirectResponse
    {
        try {
            $programKeahlian->delete();
        } catch (QueryException) {
            return back()->with('error', 'Program keahlian tidak dapat dihapus karena masih digunakan oleh data kelas.');
        }

        return back()->with('success', 'Program keahlian berhasil dihapus.');
    }
}