import { useState, type FormEvent } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type GuruTtd = {
    id: number;
    kode_guru: string;
    nama_lengkap: string;
    peran_akun: string | null;
    ada_paraf: boolean;
    ada_ttd_digital: boolean;
    url_paraf: string | null;
    url_ttd_digital: string | null;
};

interface Props {
    daftarGuru: GuruTtd[];
}

function KartuTandaTangan({ guru }: { guru: GuruTtd }) {
    const [fileParaf, setFileParaf] = useState<File | null>(null);
    const [fileTtd, setFileTtd] = useState<File | null>(null);
    const [sedangKirim, setSedangKirim] = useState(false);

    const simpan = (e: FormEvent) => {
        e.preventDefault();
        if (!fileParaf && !fileTtd) return;

        const fd = new FormData();
        if (fileParaf) fd.append('paraf', fileParaf);
        if (fileTtd) fd.append('ttd_digital', fileTtd);

        setSedangKirim(true);
        router.post(`/profil-tanda-tangan/${guru.id}`, fd, {
            forceFormData: true,
            onSuccess: () => {
                setFileParaf(null);
                setFileTtd(null);
            },
            onFinish: () => setSedangKirim(false),
        });
    };

    return (
        <form onSubmit={simpan} className="max-w-2xl space-y-4 border p-4 text-sm">
            <div className="border-b pb-2">
                <div className="font-semibold">
                    {guru.kode_guru} - {guru.nama_lengkap}
                </div>
                {guru.peran_akun && <div className="text-xs text-gray-500">Peran akun: {guru.peran_akun}</div>}
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                <div className="space-y-2 border p-3">
                    <div className="font-semibold">1. Paraf Mengajar</div>
                    <p className="text-xs text-gray-600">Dipakai otomatis saat guru mengisi Agenda Kelas harian.</p>
                    {guru.url_paraf ? (
                        <div className="border bg-white p-2 text-center">
                            <img src={guru.url_paraf} alt="Paraf saat ini" className="mx-auto max-h-20" />
                            <div className="mt-1 text-xs text-green-700">Sudah tersimpan</div>
                        </div>
                    ) : (
                        <div className="border border-dashed p-2 text-center text-xs text-gray-500">Belum di-upload</div>
                    )}
                    <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        className="block w-full text-xs"
                        onChange={(e) => setFileParaf(e.target.files?.[0] ?? null)}
                    />
                    <div className="text-xs text-gray-500">PNG / JPG / WEBP, maks 2 MB</div>
                </div>

                <div className="space-y-2 border p-3">
                    <div className="font-semibold">2. Tanda Tangan Wali Kelas</div>
                    <p className="text-xs text-gray-600">Hanya untuk wali kelas. Dipakai otomatis di laporan bulanan.</p>
                    {guru.url_ttd_digital ? (
                        <div className="border bg-white p-2 text-center">
                            <img src={guru.url_ttd_digital} alt="TTD Wali saat ini" className="mx-auto max-h-20" />
                            <div className="mt-1 text-xs text-green-700">Sudah tersimpan</div>
                        </div>
                    ) : (
                        <div className="border border-dashed p-2 text-center text-xs text-gray-500">Belum di-upload</div>
                    )}
                    <input
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        className="block w-full text-xs"
                        onChange={(e) => setFileTtd(e.target.files?.[0] ?? null)}
                    />
                    <div className="text-xs text-gray-500">PNG / JPG / WEBP, maks 2 MB</div>
                </div>
            </div>

            <button
                type="submit"
                disabled={sedangKirim || (!fileParaf && !fileTtd)}
                className="border bg-black px-4 py-1.5 text-white disabled:opacity-50"
            >
                {sedangKirim ? 'Menyimpan...' : 'Simpan Gambar'}
            </button>
        </form>
    );
}

export default function ProfilTandaTanganIndex({ daftarGuru }: Props) {
    const { props } = usePage();
    const errors = (props.errors ?? {}) as Record<string, string>;
    const flash = (props.flash ?? {}) as { success?: string; error?: string };

    return (
        <div className="space-y-4 p-4">
            <Head title="Tanda Tangan Digital" />
            <NavMaster judul="Tanda Tangan Digital" />

            <div className="max-w-2xl border bg-gray-50 p-3 text-sm leading-relaxed">
                <div className="font-semibold">Fungsi halaman ini (cukup upload sekali):</div>
                <p className="mt-1 text-gray-700">
                    Simpan foto tanda tangan Anda di sini agar nanti langsung menempel otomatis di <b>Agenda Kelas</b> dan <b>laporan bulanan</b> tanpa perlu upload ulang setiap hari.
                </p>
            </div>

            {flash.success && <div className="max-w-2xl border border-green-600 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash.error && <div className="max-w-2xl border border-red-600 bg-red-50 p-2 text-sm">{flash.error}</div>}
            {Object.values(errors).map((err, i) => (err ? <div key={i} className="max-w-2xl text-sm text-red-600">{err}</div> : null))}

            {daftarGuru.length === 0 ? (
                <div className="max-w-2xl border p-4 text-sm text-gray-600">
                    Akun ini belum terhubung ke data guru.
                </div>
            ) : (
                <div className="space-y-4">
                    {daftarGuru.map((g) => (
                        <KartuTandaTangan key={g.id} guru={g} />
                    ))}
                </div>
            )}
        </div>
    );
}