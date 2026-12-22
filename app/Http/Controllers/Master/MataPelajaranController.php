<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MataPelajaranController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string)$request->string('search'));

        $mapelList = MataPelajaran::query()
            ->withCount('jadwalMengajar')
            ->cariSemuaKolom($search)
            ->orderBy('kode_mapel')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/MataPelajaran', [
            'mapelList' => $mapelList,
            'filters' => ['search' => $search],
            'bisaKelola' => $request->user()->adalahMasterDeveloper(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated =$request->validate([
            'kode_mapel' => ['required', 'string', 'max:20', 'unique:mata_pelajaran,kode_mapel'],
            'nama_mapel' => ['required', 'string', 'max:150'],
            'kelompok' => ['nullable', 'string', 'max:50'],
        ]);

        $validated['kode_mapel'] = strtoupper(trim($validated['kode_mapel']));
        MataPelajaran::create($validated);

        return back()->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, MataPelajaran$mataPelajaran): RedirectResponse
    {
        $validated =$request->validate([
            'kode_mapel' => ['required', 'string', 'max:20', Rule::unique('mata_pelajaran', 'kode_mapel')->ignore($mataPelajaran->id)],
            'nama_mapel' => ['required', 'string', 'max:150'],
            'kelompok' => ['nullable', 'string', 'max:50'],
        ]);

        $validated['kode_mapel'] = strtoupper(trim($validated['kode_mapel']));
        $mataPelajaran->update($validated);

        return back()->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mataPelajaran): RedirectResponse
    {
        try {
            $mataPelajaran->delete();
        } catch (QueryException) {
            return back()->with('error', 'Mata pelajaran tidak dapat dihapus karena masih digunakan di jadwal atau agenda.');
        }

        return back()->with('success', 'Mata pelajaran berhasil dihapus.');
    }
}