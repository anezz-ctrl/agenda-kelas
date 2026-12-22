import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type Konsentrasi = {
    id: number;
    program_keahlian_id: number;
    kode: string;
    nama: string;
    kelas_count: number;
    program_keahlian?: { kode: string; nama: string };
};

interface Props {
    konsentrasiList: { data: Konsentrasi[] };
    opsiProgram: { id: number; kode: string; nama: string }[];
    filters: { search: string };
    bisaKelola: boolean;
}

export default function KonsentrasiKeahlian({ konsentrasiList, opsiProgram, filters, bisaKelola }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({ program_keahlian_id: '', kode: '', nama: '' });

    const cari = (val: string) => {
        setSearch(val);
        router.get('/master/konsentrasi-keahlian', { search: val }, { preserveState: true, replace: true });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/konsentrasi-keahlian/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/konsentrasi-keahlian', { onSuccess: batal });
        }
    };

    return (
        <div className="p-4">
            <Head title="Konsentrasi Keahlian" />
            <NavMaster judul="Master Konsentrasi Keahlian" />
            <input className="mb-3 w-full max-w-sm border px-2 py-1 text-sm" placeholder="Cari semua kolom..." value={search} onChange={(e) => cari(e.target.value)} />

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap gap-2 border p-3 text-sm">
                    <select className="border px-2 py-1" value={form.data.program_keahlian_id} onChange={(e) => form.setData('program_keahlian_id', e.target.value)}>
                        <option value="">-- Program Keahlian --</option>
                        {opsiProgram.map((p) => <option key={p.id} value={p.id}>{p.kode} - {p.nama}</option>)}
                    </select>
                    <input className="border px-2 py-1" placeholder="Kode (RPL)" value={form.data.kode} onChange={(e) => form.setData('kode', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="Nama Konsentrasi" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} />
                    <button type="submit" className="border px-3 py-1" disabled={form.processing}>{editId ? 'Update' : 'Tambah'}</button>
                    {editId && <button type="button" className="border px-3 py-1" onClick={batal}>Batal</button>}
                    {Object.values(form.errors).map((err, i) => <div key={i} className="w-full text-red-600">{err}</div>)}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2 text-left">Kode</th>
                        <th className="border p-2 text-left">Nama</th>
                        <th className="border p-2 text-left">Program Keahlian</th>
                        <th className="border p-2">Jumlah Kelas</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {konsentrasiList.data.map((k) => (
                        <tr key={k.id}>
                            <td className="border p-2">{k.kode}</td>
                            <td className="border p-2">{k.nama}</td>
                            <td className="border p-2">{k.program_keahlian?.kode} - {k.program_keahlian?.nama}</td>
                            <td className="border p-2 text-center">{k.kelas_count}</td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => { setEditId(k.id); form.setData({ program_keahlian_id: String(k.program_keahlian_id), kode: k.kode, nama: k.nama }); }}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm(`Hapus ${k.nama}?`) && router.delete(`/master/konsentrasi-keahlian/${k.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}