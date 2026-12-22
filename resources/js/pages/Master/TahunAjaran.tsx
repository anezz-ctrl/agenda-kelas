import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type TahunAjaranItem = {
    id: number;
    nama: string;
    semester: string;
    tanggal_mulai: string;
    tanggal_selesai: string;
    aktif: boolean;
    kelas_count: number;
    jadwal_mengajar_count: number;
};

interface Props {
    tahunAjaranList: { data: TahunAjaranItem[] };
    filters: { search: string };
    bisaKelola: boolean;
}

const tgl = (val: string) => (val ? val.slice(0, 10) : '');

export default function TahunAjaran({ tahunAjaranList, filters, bisaKelola }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({ nama: '', semester: 'ganjil', tanggal_mulai: '', tanggal_selesai: '', aktif: false });

    const cari = (val: string) => {
        setSearch(val);
        router.get('/master/tahun-ajaran', { search: val }, { preserveState: true, replace: true });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/tahun-ajaran/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/tahun-ajaran', { onSuccess: batal });
        }
    };

    return (
        <div className="p-4">
            <Head title="Tahun Ajaran" />
            <NavMaster judul="Master Tahun Ajaran" />
            <input className="mb-3 w-full max-w-sm border px-2 py-1 text-sm" placeholder="Cari semua kolom..." value={search} onChange={(e) => cari(e.target.value)} />

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap items-center gap-2 border p-3 text-sm">
                    <input className="border px-2 py-1" placeholder="2026/2027" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} />
                    <select className="border px-2 py-1" value={form.data.semester} onChange={(e) => form.setData('semester', e.target.value)}>
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                    <input type="date" className="border px-2 py-1" value={form.data.tanggal_mulai} onChange={(e) => form.setData('tanggal_mulai', e.target.value)} />
                    <input type="date" className="border px-2 py-1" value={form.data.tanggal_selesai} onChange={(e) => form.setData('tanggal_selesai', e.target.value)} />
                    <label className="flex items-center gap-1">
                        <input type="checkbox" checked={form.data.aktif} onChange={(e) => form.setData('aktif', e.target.checked)} />
                        Aktif
                    </label>
                    <button type="submit" className="border px-3 py-1" disabled={form.processing}>{editId ? 'Update' : 'Tambah'}</button>
                    {editId && <button type="button" className="border px-3 py-1" onClick={batal}>Batal</button>}
                    {Object.values(form.errors).map((err, i) => <div key={i} className="w-full text-red-600">{err}</div>)}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2 text-left">Nama</th>
                        <th className="border p-2">Semester</th>
                        <th className="border p-2">Mulai</th>
                        <th className="border p-2">Selesai</th>
                        <th className="border p-2">Status</th>
                        <th className="border p-2">Kelas / Jadwal</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {tahunAjaranList.data.map((t) => (
                        <tr key={t.id}>
                            <td className="border p-2">{t.nama}</td>
                            <td className="border p-2 text-center">{t.semester}</td>
                            <td className="border p-2 text-center">{tgl(t.tanggal_mulai)}</td>
                            <td className="border p-2 text-center">{tgl(t.tanggal_selesai)}</td>
                            <td className="border p-2 text-center">{t.aktif ? 'AKTIF' : 'Nonaktif'}</td>
                            <td className="border p-2 text-center">{t.kelas_count} / {t.jadwal_mengajar_count}</td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => { setEditId(t.id); form.setData({ nama: t.nama, semester: t.semester, tanggal_mulai: tgl(t.tanggal_mulai), tanggal_selesai: tgl(t.tanggal_selesai), aktif: t.aktif }); }}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm(`Hapus ${t.nama} ${t.semester}?`) && router.delete(`/master/tahun-ajaran/${t.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}