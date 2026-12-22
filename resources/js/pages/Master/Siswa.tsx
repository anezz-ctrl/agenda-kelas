import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type SiswaItem = {
    id: number;
    pengguna_id: number | null;
    kelas_id: number;
    nis: string;
    nisn: string | null;
    nama_lengkap: string;
    jenis_kelamin: string | null;
    jabatan_kelas: string;
    status_aktif: boolean;
    kelas?: { nama_kelas: string };
    pengguna?: { email: string } | null;
};

interface Props {
    siswaList: { data: SiswaItem[]; current_page: number; last_page: number; prev_page_url: string | null; next_page_url: string | null };
    opsiKelas: { id: number; nama_kelas: string; tingkat: string }[];
    akunTersedia: { id: number; name: string; email: string }[];
    filters: { search: string; kelas_id: string };
    bisaKelola: boolean;
    info: string | null;
}

export default function Siswa({ siswaList, opsiKelas, akunTersedia, filters, bisaKelola, info }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({
        kelas_id: opsiKelas.length === 1 ? String(opsiKelas[0].id) : '',
        pengguna_id: '',
        nis: '',
        nisn: '',
        nama_lengkap: '',
        jenis_kelamin: '',
        jabatan_kelas: 'anggota',
        status_aktif: true,
        email_akun: '',
        password_akun: '',
    });

    const cari = (val: string, kelasId = filters.kelas_id) => {
        setSearch(val);
        router.get('/master/siswa', { search: val, kelas_id: kelasId }, { preserveState: true, replace: true });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/siswa/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/siswa', { onSuccess: batal });
        }
    };

    return (
        <div className="p-4">
            <Head title="Data Siswa" />
            <NavMaster judul="Data Siswa" />
            {info && <div className="mb-3 border border-yellow-600 p-2 text-sm">{info}</div>}

            <div className="mb-3 flex flex-wrap gap-2 text-sm">
                <input className="w-full max-w-sm border px-2 py-1" placeholder="Cari semua kolom..." value={search} onChange={(e) => cari(e.target.value)} />
                {opsiKelas.length > 1 && (
                    <select className="border px-2 py-1" value={filters.kelas_id} onChange={(e) => cari(search, e.target.value)}>
                        <option value="">Semua Kelas</option>
                        {opsiKelas.map((k) => <option key={k.id} value={k.id}>{k.nama_kelas}</option>)}
                    </select>
                )}
            </div>

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap items-center gap-2 border p-3 text-sm">
                    <select className="border px-2 py-1" value={form.data.kelas_id} onChange={(e) => form.setData('kelas_id', e.target.value)}>
                        <option value="">-- Kelas --</option>
                        {opsiKelas.map((k) => <option key={k.id} value={k.id}>{k.nama_kelas}</option>)}
                    </select>
                    <input className="border px-2 py-1" placeholder="NIS" value={form.data.nis} onChange={(e) => form.setData('nis', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="NISN (opsional)" value={form.data.nisn} onChange={(e) => form.setData('nisn', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="Nama Lengkap" value={form.data.nama_lengkap} onChange={(e) => form.setData('nama_lengkap', e.target.value)} />
                    <select className="border px-2 py-1" value={form.data.jenis_kelamin} onChange={(e) => form.setData('jenis_kelamin', e.target.value)}>
                        <option value="">L/P</option>
                        <option value="L">L</option>
                        <option value="P">P</option>
                    </select>
                    <select className="border px-2 py-1" value={form.data.jabatan_kelas} onChange={(e) => form.setData('jabatan_kelas', e.target.value)}>
                        <option value="anggota">anggota</option>
                        <option value="km">km (perwakilan)</option>
                        <option value="sekretaris">sekretaris (perwakilan)</option>
                    </select>
                    <select className="border px-2 py-1" value={form.data.pengguna_id} onChange={(e) => form.setData('pengguna_id', e.target.value)}>
                        <option value="">-- Tautkan Akun --</option>
                        {akunTersedia.map((a) => <option key={a.id} value={a.id}>{a.email}</option>)}
                    </select>
                    {!editId && (
                        <>
                            <input className="border px-2 py-1" placeholder="Email akun baru" value={form.data.email_akun} onChange={(e) => form.setData('email_akun', e.target.value)} />
                            <input type="password" className="border px-2 py-1" placeholder="Password min 8" value={form.data.password_akun} onChange={(e) => form.setData('password_akun', e.target.value)} />
                        </>
                    )}
                    <button type="submit" className="border px-3 py-1" disabled={form.processing}>{editId ? 'Update' : 'Tambah'}</button>
                    {editId && <button type="button" className="border px-3 py-1" onClick={batal}>Batal</button>}
                    {Object.values(form.errors).map((err, i) => <div key={i} className="w-full text-red-600">{err}</div>)}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2 text-left">NIS</th>
                        <th className="border p-2 text-left">Nama</th>
                        <th className="border p-2">Kelas</th>
                        <th className="border p-2">L/P</th>
                        <th className="border p-2">Jabatan</th>
                        <th className="border p-2 text-left">Akun Login</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {siswaList.data.map((s) => (
                        <tr key={s.id}>
                            <td className="border p-2">{s.nis}</td>
                            <td className="border p-2">{s.nama_lengkap}</td>
                            <td className="border p-2 text-center">{s.kelas?.nama_kelas}</td>
                            <td className="border p-2 text-center">{s.jenis_kelamin ?? '-'}</td>
                            <td className="border p-2 text-center">{s.jabatan_kelas}</td>
                            <td className="border p-2">{s.pengguna?.email ?? '-'}</td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => { setEditId(s.id); form.setData({ kelas_id: String(s.kelas_id), pengguna_id: s.pengguna_id ? String(s.pengguna_id) : '', nis: s.nis, nisn: s.nisn ?? '', nama_lengkap: s.nama_lengkap, jenis_kelamin: s.jenis_kelamin ?? '', jabatan_kelas: s.jabatan_kelas, status_aktif: s.status_aktif, email_akun: '', password_akun: '' }); }}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm(`Hapus ${s.nama_lengkap}?`) && router.delete(`/master/siswa/${s.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}