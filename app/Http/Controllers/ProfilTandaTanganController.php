<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilTandaTanganController extends Controller
{
    public function index(Request $request): Response
    {
        $user =$request->user();

        $daftarGuru =$user->adalahMasterDeveloper()
            ? Guru::query()->with('pengguna:id,name,email,role')->orderBy('nama_lengkap')->get()
            : Guru::query()->with('pengguna:id,name,email,role')->where('pengguna_id', $user->id)->get();

        $versi = fn (Guru $g): int =>$g->updated_at?->timestamp ?? time();

        return Inertia::render('ProfilTandaTangan/Index', [
            'daftarGuru' => $daftarGuru->map(fn (Guru$g) => [
                'id' => $g->id,
                'kode_guru' => $g->kode_guru,
                'nama_lengkap' => $g->nama_lengkap,
                'peran_akun' => $g->pengguna?->role,
                'ada_paraf' => (bool) $g->path_paraf,
                'ada_ttd_digital' => (bool) $g->path_ttd_digital,
                'url_paraf' => $g->path_paraf ? "/tanda-tangan/paraf/{$g->id}?v=" . $versi($g) : null,
                'url_ttd_digital' => $g->path_ttd_digital ? "/tanda-tangan/ttd-digital/{$g->id}?v=" . $versi($g) : null,
            ])->values(),
        ]);
    }

    public function simpan(Request $request, Guru$guru): RedirectResponse
    {
        Gate::authorize('ubahTandaTangan', $guru);

        $request->validate([
            'paraf' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'ttd_digital' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        if (! $request->hasFile('paraf') && !$request->hasFile('ttd_digital')) {
            return back()->with('error', 'Pilih minimal satu file gambar paraf atau TTD digital.');
        }

        $disk = Storage::disk('local');$pembaruan = [];

        if ($request->hasFile('paraf')) {
            if ($guru->path_paraf && $disk->exists($guru->path_paraf)) {
                $disk->delete($guru->path_paraf);
            }
            $pembaruan['path_paraf'] =$request->file('paraf')->store('tanda-tangan/paraf', 'local');
        }

        if ($request->hasFile('ttd_digital')) {
            if ($guru->path_ttd_digital && $disk->exists($guru->path_ttd_digital)) {
                $disk->delete($guru->path_ttd_digital);
            }
            $pembaruan['path_ttd_digital'] =$request->file('ttd_digital')->store('tanda-tangan/ttd-digital', 'local');
        }

        $guru->update($pembaruan);

        return back()->with('success', 'Paraf / TTD digital berhasil disimpan.');
    }

    public function lihat(string $jenis, Guru$guru): StreamedResponse
    {
        Gate::authorize('lihatTandaTangan', $guru);

        $path = match ($jenis) {
            'paraf' => $guru->path_paraf,
            'ttd-digital' => $guru->path_ttd_digital,
            default => abort(404),
        };

        $disk = Storage::disk('local');

        if (! $path || ! str_starts_with($path, 'tanda-tangan/') || ! $disk->exists($path)) {
            abort(404, 'File tanda tangan belum tersedia.');
        }

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}