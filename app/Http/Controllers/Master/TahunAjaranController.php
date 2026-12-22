<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TahunAjaranController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string)$request->string('search'));

        $tahunAjaranList = TahunAjaran::query()
            ->withCount(['kelas', 'jadwalMengajar', 'periodeAudit'])
            ->cariSemuaKolom($search)
            ->orderByDesc('aktif')
            ->orderByDesc('tanggal_mulai')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Master/TahunAjaran', [
            'tahunAjaranList' => $tahunAjaranList,
            'filters' => ['search' => $search],
            'bisaKelola' => $request->user()->adalahMasterDeveloper(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated =$request->validate([
            'nama' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tahun_ajaran', 'nama')->where(fn ($q) => $q->where('semester',$request->input('semester'))),
            ],
            'semester' => ['required', 'in:ganjil,genap'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'aktif' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            if (! empty($validated['aktif'])) {
                TahunAjaran::query()->update(['aktif' => false]);
            }

            TahunAjaran::create($validated);
        });

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(Request $request, TahunAjaran$tahunAjaran): RedirectResponse
    {
        $validated =$request->validate([
            'nama' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tahun_ajaran', 'nama')
                    ->where(fn ($q) => $q->where('semester',$request->input('semester')))
                    ->ignore($tahunAjaran->id),
            ],
            'semester' => ['required', 'in:ganjil,genap'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'aktif' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated,$tahunAjaran): void {
            if (! empty($validated['aktif'])) {
                TahunAjaran::query()->where('id', '!=', $tahunAjaran->id)->update(['aktif' => false]);
            }

            $tahunAjaran->update($validated);
        });

        return back()->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        try {
            $tahunAjaran->delete();
        } catch (QueryException) {
            return back()->with('error', 'Tahun ajaran tidak dapat dihapus karena masih digunakan.');
        }

        return back()->with('success', 'Tahun ajaran berhasil dihapus.');
    }
}