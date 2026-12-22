import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type Program = {
    id: number;
    kode: string;
    nama: string;
    jumlah_siswa_x: number;
    jumlah_siswa_xi: number;
    jumlah_siswa_xii: number;
    jumlah_total: number;
    keterangan: string | null;
    konsentrasi_keahlian_count: number;
    kelas_count: number;
};

interface Props {
    programList: { data: Program[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    totalSiswaTarget: number;
    filters: { search: string };
    bisaKelola: boolean;
}

export default function ProgramKeahlian({ programList, totalSiswaTarget, filters, bisaKelola }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({ kode: '', nama: '', jumlah_siswa_x: 0, jumlah_siswa_xi: 0, jumlah_siswa_xii: 0, keterangan: '' });

    const cari = (val: string) => {
        setSearch(val);
        router.get('/master/program-keahlian', { search: val }, { preserveState: true, replace: true });
    };

    const pilihEdit = (item: Program) => {
        setEditId(item.id);
        form.setData({
            kode: item.kode,
            nama: item.nama,
            jumlah_siswa_x: item.jumlah_siswa_x,
            jumlah_siswa_xi: item.jumlah_siswa_xi,
            jumlah_siswa_xii: item.jumlah_siswa_xii,
            keterangan: item.keterangan ?? '',
        });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/program-keahlian/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/program-keahlian', { onSuccess: batal });
        }
    };

    return (
        <div className="p-4">
            <Head title="Program Keahlian" />
            <NavMaster judul="Master Program Keahlian" />
            <p className="mb-2 text-sm">Total Target Peserta Didik: {totalSiswaTarget}</p>

            <input
                className="mb-3 w-full max-w-sm border px-2 py-1 text-sm"
                placeholder="Cari semua kolom..."
                value={search}
                onChange={(e) => cari(e.target.value)}
            />

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap gap-2 border p-3 text-sm">
                    <input className="border px-2 py-1" placeholder="Kode (PPLG)" value={form.data.kode} onChange={(e) => form.setData('kode', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="Nama Program" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} />
                    <input type="number" className="w-20 border px-2 py-1" placeholder="X" value={form.data.jumlah_siswa_x} onChange={(e) => form.setData('jumlah_siswa_x', Number(e.target.value))} />
                    <input type="number" className="w-20 border px-2 py-1" placeholder="XI" value={form.data.jumlah_siswa_xi} onChange={(e) => form.setData('jumlah_siswa_xi', Number(e.target.value))} />
                    <input type="number" className="w-20 border px-2 py-1" placeholder="XII" value={form.data.jumlah_siswa_xii} onChange={(e) => form.setData('jumlah_siswa_xii', Number(e.target.value))} />
                    <input className="border px-2 py-1" placeholder="Keterangan" value={form.data.keterangan} onChange={(e) => form.setData('keterangan', e.target.value)} />
                    <button type="submit" className="border px-3 py-1" disabled={form.processing}>{editId ? 'Update' : 'Tambah'}</button>
                    {editId && <button type="button" className="border px-3 py-1" onClick={batal}>Batal</button>}
                    {Object.values(form.errors).map((err, i) => <div key={i} className="w-full text-red-600">{err}</div>)}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr className="border">
                        <th className="border p-2 text-left">Kode</th>
                        <th className="border p-2 text-left">Nama</th>
                        <th className="border p-2">X</th>
                        <th className="border p-2">XI</th>
                        <th className="border p-2">XII</th>
                        <th className="border p-2">Jumlah</th>
                        <th className="border p-2">Konsentrasi / Kelas</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {programList.data.map((p) => (
                        <tr key={p.id}>
                            <td className="border p-2">{p.kode}</td>
                            <td className="border p-2">{p.nama}</td>
                            <td className="border p-2 text-center">{p.jumlah_siswa_x}</td>
                            <td className="border p-2 text-center">{p.jumlah_siswa_xi}</td>
                            <td className="border p-2 text-center">{p.jumlah_siswa_xii}</td>
                            <td className="border p-2 text-center font-bold">{p.jumlah_total}</td>
                            <td className="border p-2 text-center">{p.konsentrasi_keahlian_count} / {p.kelas_count}</td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => pilihEdit(p)}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm(`Hapus ${p.nama}?`) && router.delete(`/master/program-keahlian/${p.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}