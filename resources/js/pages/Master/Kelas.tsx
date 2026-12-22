import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type KelasItem = {
    id: number;
    tahun_ajaran_id: number;
    program_keahlian_id: number;
    konsentrasi_keahlian_id: number | null;
    tingkat: string;
    nama_kelas: string;
    wali_kelas_id: number | null;
    siswa_count: number;
    tahun_ajaran?: { nama: string; semester: string };
    program_keahlian?: { kode: string };
    konsentrasi_keahlian?: { kode: string } | null;
    wali_kelas?: { nama_lengkap: string } | null;
};

interface Props {
    kelasList: { data: KelasItem[] };
    opsiTahunAjaran: { id: number; nama: string; semester: string; aktif: boolean }[];
    opsiProgram: { id: number; kode: string; nama: string }[];
    opsiKonsentrasi: { id: number; program_keahlian_id: number; kode: string; nama: string }[];
    opsiGuru: { id: number; kode_guru: string; nama_lengkap: string }[];
    filters: { search: string };
    bisaKelola: boolean;
}

export default function Kelas({ kelasList, opsiTahunAjaran, opsiProgram, opsiKonsentrasi, opsiGuru, filters, bisaKelola }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({ tahun_ajaran_id: '', program_keahlian_id: '', konsentrasi_keahlian_id: '', tingkat: 'X', nama_kelas: '', wali_kelas_id: '' });

    const cari = (val: string) => {
        setSearch(val);
        router.get('/master/kelas', { search: val }, { preserveState: true, replace: true });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/kelas/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/kelas', { onSuccess: batal });
        }
    };

    const konsentrasiTerfilter = opsiKonsentrasi.filter((k) => !form.data.program_keahlian_id || String(k.program_keahlian_id) === form.data.program_keahlian_id);

    return (
        <div className="p-4">
            <Head title="Data Kelas" />
            <NavMaster judul="Data Kelas" />
            <input className="mb-3 w-full max-w-sm border px-2 py-1 text-sm" placeholder="Cari semua kolom..." value={search} onChange={(e) => cari(e.target.value)} />

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap gap-2 border p-3 text-sm">
                    <select className="border px-2 py-1" value={form.data.tahun_ajaran_id} onChange={(e) => form.setData('tahun_ajaran_id', e.target.value)}>
                        <option value="">-- Tahun Ajaran --</option>
                        {opsiTahunAjaran.map((t) => <option key={t.id} value={t.id}>{t.nama} ({t.semester})</option>)}
                    </select>
                    <select className="border px-2 py-1" value={form.data.program_keahlian_id} onChange={(e) => { form.setData('program_keahlian_id', e.target.value); form.setData('konsentrasi_keahlian_id', ''); }}>
                        <option value="">-- Program --</option>
                        {opsiProgram.map((p) => <option key={p.id} value={p.id}>{p.kode}</option>)}
                    </select>
                    <select className="border px-2 py-1" value={form.data.konsentrasi_keahlian_id} onChange={(e) => form.setData('konsentrasi_keahlian_id', e.target.value)}>
                        <option value="">-- Konsentrasi (opsional) --</option>
                        {konsentrasiTerfilter.map((k) => <option key={k.id} value={k.id}>{k.kode} - {k.nama}</option>)}
                    </select>
                    <select className="border px-2 py-1" value={form.data.tingkat} onChange={(e) => form.setData('tingkat', e.target.value)}>
                        <option value="X">X</option>
                        <option value="XI">XI</option>
                        <option value="XII">XII</option>
                    </select>
                    <input className="border px-2 py-1" placeholder="Nama Kelas (X RPL 1)" value={form.data.nama_kelas} onChange={(e) => form.setData('nama_kelas', e.target.value)} />
                    <select className="border px-2 py-1" value={form.data.wali_kelas_id} onChange={(e) => form.setData('wali_kelas_id', e.target.value)}>
                        <option value="">-- Wali Kelas (opsional) --</option>
                        {opsiGuru.map((g) => <option key={g.id} value={g.id}>{g.kode_guru} - {g.nama_lengkap}</option>)}
                    </select>
                    <button type="submit" className="border px-3 py-1" disabled={form.processing}>{editId ? 'Update' : 'Tambah'}</button>
                    {editId && <button type="button" className="border px-3 py-1" onClick={batal}>Batal</button>}
                    {Object.values(form.errors).map((err, i) => <div key={i} className="w-full text-red-600">{err}</div>)}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2 text-left">Kelas</th>
                        <th className="border p-2">Tingkat</th>
                        <th className="border p-2 text-left">Program / Konsentrasi</th>
                        <th className="border p-2 text-left">Wali Kelas</th>
                        <th className="border p-2">Tahun Ajaran</th>
                        <th className="border p-2">Siswa</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {kelasList.data.map((k) => (
                        <tr key={k.id}>
                            <td className="border p-2 font-medium">{k.nama_kelas}</td>
                            <td className="border p-2 text-center">{k.tingkat}</td>
                            <td className="border p-2">{k.program_keahlian?.kode}{k.konsentrasi_keahlian ? ` / ${k.konsentrasi_keahlian.kode}` : ''}</td>
                            <td className="border p-2">{k.wali_kelas?.nama_lengkap ?? '-'}</td>
                            <td className="border p-2 text-center">{k.tahun_ajaran?.nama} ({k.tahun_ajaran?.semester})</td>
                            <td className="border p-2 text-center">{k.siswa_count}</td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => { setEditId(k.id); form.setData({ tahun_ajaran_id: String(k.tahun_ajaran_id), program_keahlian_id: String(k.program_keahlian_id), konsentrasi_keahlian_id: k.konsentrasi_keahlian_id ? String(k.konsentrasi_keahlian_id) : '', tingkat: k.tingkat, nama_kelas: k.nama_kelas, wali_kelas_id: k.wali_kelas_id ? String(k.wali_kelas_id) : '' }); }}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm(`Hapus ${k.nama_kelas}?`) && router.delete(`/master/kelas/${k.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}