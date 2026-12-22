<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\KonsentrasiKeahlian;
use App\Models\ProgramKeahlian;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KonsentrasiKeahlianController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $konsentrasiList = KonsentrasiKeahlian::query()
            ->with('programKeahlian:id,kode,nama')
            ->withCount('kelas')
            ->cariSemuaKolom($search)
            ->orderBy('kode')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/KonsentrasiKeahlian', [
            'konsentrasiList' => $konsentrasiList,
            'opsiProgram' => ProgramKeahlian::query()->orderBy('kode')->get(['id', 'kode', 'nama']),
            'filters' => ['search' => $search],
            'bisaKelola' => $request->user()->adalahMasterDeveloper(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated =$request->validate([
            'program_keahlian_id' => ['required', 'integer', 'exists:program_keahlian,id'],
            'kode' => ['required', 'string', 'max:20', 'unique:konsentrasi_keahlian,kode'],
            'nama' => ['required', 'string', 'max:150'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        KonsentrasiKeahlian::create($validated);

        return back()->with('success', 'Konsentrasi keahlian berhasil ditambahkan.');
    }

    public function update(Request $request, KonsentrasiKeahlian$konsentrasiKeahlian): RedirectResponse
    {
        $validated =$request->validate([
            'program_keahlian_id' => ['required', 'integer', 'exists:program_keahlian,id'],
            'kode' => ['required', 'string', 'max:20', Rule::unique('konsentrasi_keahlian', 'kode')->ignore($konsentrasiKeahlian->id)],
            'nama' => ['required', 'string', 'max:150'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        $konsentrasiKeahlian->update($validated);

        return back()->with('success', 'Konsentrasi keahlian berhasil diperbarui.');
    }

    public function destroy(KonsentrasiKeahlian $konsentrasiKeahlian): RedirectResponse
    {
        try {
            $konsentrasiKeahlian->delete();
        } catch (QueryException) {
            return back()->with('error', 'Konsentrasi keahlian gagal dihapus karena masih dipakai relasi lain.');
        }

        return back()->with('success', 'Konsentrasi keahlian berhasil dihapus.');
    }
}