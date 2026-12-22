import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type GuruItem = {
    id: number;
    pengguna_id: number | null;
    nip: string | null;
    kode_guru: string;
    nama_lengkap: string;
    no_telepon: string | null;
    status_aktif: boolean;
    pengguna?: { email: string; role: string } | null;
    kelas_wali_aktif: string | null;
    url_paraf: string | null;
    url_ttd_digital: string | null;
};

interface Props {
    guruList: { data: GuruItem[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    akunTersedia: { id: number; name: string; email: string; role: string }[];
    filters: { search: string };
    bisaKelola: boolean;
}

export default function Guru({ guruList, akunTersedia, filters, bisaKelola }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({
        pengguna_id: '',
        nip: '',
        kode_guru: '',
        nama_lengkap: '',
        no_telepon: '',
        status_aktif: true,
        email_akun: '',
        password_akun: '',
        peran_akun: 'guru',
    });

    const cari = (val: string) => {
        setSearch(val);
        router.get('/master/guru', { search: val }, { preserveState: true, replace: true });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/guru/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/guru', { onSuccess: batal });
        }
    };

    return (
        <div className="p-4">
            <Head title="Data Guru" />
            <NavMaster judul="Data Guru" />
            <input className="mb-3 w-full max-w-sm border px-2 py-1 text-sm" placeholder="Cari semua kolom..." value={search} onChange={(e) => cari(e.target.value)} />

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap items-center gap-2 border p-3 text-sm">
                    <input className="border px-2 py-1" placeholder="Kode Guru (GR004)" value={form.data.kode_guru} onChange={(e) => form.setData('kode_guru', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="Nama Lengkap" value={form.data.nama_lengkap} onChange={(e) => form.setData('nama_lengkap', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="NIP (opsional)" value={form.data.nip} onChange={(e) => form.setData('nip', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="No Telepon" value={form.data.no_telepon} onChange={(e) => form.setData('no_telepon', e.target.value)} />
                    <select className="border px-2 py-1" value={form.data.pengguna_id} onChange={(e) => form.setData('pengguna_id', e.target.value)}>
                        <option value="">-- Tautkan Akun (opsional) --</option>
                        {akunTersedia.map((a) => <option key={a.id} value={a.id}>{a.email} ({a.role})</option>)}
                    </select>
                    {!editId && (
                        <>
                            <input className="border px-2 py-1" placeholder="Email akun baru (opsional)" value={form.data.email_akun} onChange={(e) => form.setData('email_akun', e.target.value)} />
                            <input type="password" className="border px-2 py-1" placeholder="Password min 8" value={form.data.password_akun} onChange={(e) => form.setData('password_akun', e.target.value)} />
                            <select className="border px-2 py-1" value={form.data.peran_akun} onChange={(e) => form.setData('peran_akun', e.target.value)}>
                                <option value="guru">guru</option>
                                <option value="wali_kelas">wali_kelas</option>
                            </select>
                        </>
                    )}
                    <label className="flex items-center gap-1">
                        <input type="checkbox" checked={form.data.status_aktif} onChange={(e) => form.setData('status_aktif', e.target.checked)} />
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
                        <th className="border p-2 text-left">Kode</th>
                        <th className="border p-2 text-left">Nama</th>
                        <th className="border p-2 text-left">NIP</th>
                        <th className="border p-2 text-left">Akun Login</th>
                        <th className="border p-2 text-left">Wali Kelas</th>
                        <th className="border p-2">Paraf / TTD</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {guruList.data.map((g) => (
                        <tr key={g.id}>
                            <td className="border p-2">{g.kode_guru}</td>
                            <td className="border p-2">{g.nama_lengkap}</td>
                            <td className="border p-2">{g.nip ?? '-'}</td>
                            <td className="border p-2">{g.pengguna ? `${g.pengguna.email} (${g.pengguna.role})` : '-'}</td>
                            <td className="border p-2">{g.kelas_wali_aktif ?? 'Belum memegang kelas'}</td>
                            <td className="border p-2 text-center">
                                {g.url_paraf ? <a href={g.url_paraf} target="_blank" rel="noreferrer" className="underline">Paraf</a> : '-'}
                                {' | '}
                                {g.url_ttd_digital ? <a href={g.url_ttd_digital} target="_blank" rel="noreferrer" className="underline">TTD</a> : '-'}
                            </td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => { setEditId(g.id); form.setData({ pengguna_id: g.pengguna_id ? String(g.pengguna_id) : '', nip: g.nip ?? '', kode_guru: g.kode_guru, nama_lengkap: g.nama_lengkap, no_telepon: g.no_telepon ?? '', status_aktif: g.status_aktif, email_akun: '', password_akun: '', peran_akun: 'guru' }); }}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm(`Hapus ${g.nama_lengkap}?`) && router.delete(`/master/guru/${g.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}