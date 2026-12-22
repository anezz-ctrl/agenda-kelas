import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type Mapel = {
    id: number;
    kode_mapel: string;
    nama_mapel: string;
    kelompok: string | null;
    jadwal_mengajar_count: number;
};

interface Props {
    mapelList: { data: Mapel[] };
    filters: { search: string };
    bisaKelola: boolean;
}

export default function MataPelajaran({ mapelList, filters, bisaKelola }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({ kode_mapel: '', nama_mapel: '', kelompok: '' });

    const cari = (val: string) => {
        setSearch(val);
        router.get('/master/mata-pelajaran', { search: val }, { preserveState: true, replace: true });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/mata-pelajaran/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/mata-pelajaran', { onSuccess: batal });
        }
    };

    return (
        <div className="p-4">
            <Head title="Mata Pelajaran" />
            <NavMaster judul="Master Mata Pelajaran" />
            <input className="mb-3 w-full max-w-sm border px-2 py-1 text-sm" placeholder="Cari semua kolom..." value={search} onChange={(e) => cari(e.target.value)} />

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap gap-2 border p-3 text-sm">
                    <input className="border px-2 py-1" placeholder="Kode Mapel" value={form.data.kode_mapel} onChange={(e) => form.setData('kode_mapel', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="Nama Mata Pelajaran" value={form.data.nama_mapel} onChange={(e) => form.setData('nama_mapel', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="Kelompok (Umum/Kejuruan)" value={form.data.kelompok} onChange={(e) => form.setData('kelompok', e.target.value)} />
                    <button type="submit" className="border px-3 py-1" disabled={form.processing}>{editId ? 'Update' : 'Tambah'}</button>
                    {editId && <button type="button" className="border px-3 py-1" onClick={batal}>Batal</button>}
                    {Object.values(form.errors).map((err, i) => <div key={i} className="w-full text-red-600">{err}</div>)}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2 text-left">Kode</th>
                        <th className="border p-2 text-left">Nama Mapel</th>
                        <th className="border p-2 text-left">Kelompok</th>
                        <th className="border p-2">Dipakai di Jadwal</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {mapelList.data.map((m) => (
                        <tr key={m.id}>
                            <td className="border p-2">{m.kode_mapel}</td>
                            <td className="border p-2">{m.nama_mapel}</td>
                            <td className="border p-2">{m.kelompok ?? '-'}</td>
                            <td className="border p-2 text-center">{m.jadwal_mengajar_count}</td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => { setEditId(m.id); form.setData({ kode_mapel: m.kode_mapel, nama_mapel: m.nama_mapel, kelompok: m.kelompok ?? '' }); }}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm(`Hapus ${m.nama_mapel}?`) && router.delete(`/master/mata-pelajaran/${m.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}