import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type JadwalItem = {
    id: number;
    tahun_ajaran_id: number;
    kelas_id: number;
    guru_id: number;
    mata_pelajaran_id: number;
    jenis_jadwal: string;
    hari: string;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    jam_mulai: string | null;
    jam_selesai: string | null;
    ruang: string | null;
    kelas?: { nama_kelas: string };
    guru?: { kode_guru: string; nama_lengkap: string };
    mata_pelajaran?: { nama_mapel: string };
};

interface Props {
    jadwalList: { data: JadwalItem[] };
    opsiTahunAjaran: { id: number; nama: string; semester: string }[];
    opsiKelas: { id: number; nama_kelas: string }[];
    opsiGuru: { id: number; kode_guru: string; nama_lengkap: string }[];
    opsiMapel: { id: number; kode_mapel: string; nama_mapel: string }[];
    filters: { search: string; jenis_jadwal: string; kelas_id: string; guru_id: string };
    bisaKelola: boolean;
}

const jamPendek = (v: string | null) => (v ? v.slice(0, 5) : '');

export default function JadwalMengajar({ jadwalList, opsiTahunAjaran, opsiKelas, opsiGuru, opsiMapel, filters, bisaKelola }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const form = useForm({
        tahun_ajaran_id: '',
        kelas_id: '',
        guru_id: '',
        mata_pelajaran_id: '',
        jenis_jadwal: 'ganjil',
        hari: 'senin',
        jam_ke_mulai: 1,
        jam_ke_selesai: 2,
        jam_mulai: '',
        jam_selesai: '',
        ruang: '',
    });

    const terapkanFilter = (next: Partial<typeof filters>) => {
        router.get('/master/jadwal', { ...filters, search, ...next }, { preserveState: true, replace: true });
    };

    const batal = () => {
        setEditId(null);
        form.reset();
        form.clearErrors();
    };

    const simpan = (e: React.FormEvent) => {
        e.preventDefault();
        if (editId) {
            form.put(`/master/jadwal/${editId}`, { onSuccess: batal });
        } else {
            form.post('/master/jadwal', { onSuccess: batal });
        }
    };

    return (
        <div className="p-4">
            <Head title="Master Jadwal" />
            <NavMaster judul="Master Jadwal Mengajar (Ganjil / Genap)" />

            <div className="mb-3 flex flex-wrap gap-2 text-sm">
                <input className="w-full max-w-sm border px-2 py-1" placeholder="Cari semua kolom..." value={search} onChange={(e) => { setSearch(e.target.value); terapkanFilter({ search: e.target.value }); }} />
                <select className="border px-2 py-1" value={filters.jenis_jadwal} onChange={(e) => terapkanFilter({ jenis_jadwal: e.target.value })}>
                    <option value="">Semua Jenis</option>
                    <option value="ganjil">Ganjil</option>
                    <option value="genap">Genap</option>
                </select>
                <select className="border px-2 py-1" value={filters.kelas_id} onChange={(e) => terapkanFilter({ kelas_id: e.target.value })}>
                    <option value="">Semua Kelas</option>
                    {opsiKelas.map((k) => <option key={k.id} value={k.id}>{k.nama_kelas}</option>)}
                </select>
                <select className="border px-2 py-1" value={filters.guru_id} onChange={(e) => terapkanFilter({ guru_id: e.target.value })}>
                    <option value="">Semua Guru</option>
                    {opsiGuru.map((g) => <option key={g.id} value={g.id}>{g.nama_lengkap}</option>)}
                </select>
            </div>

            {bisaKelola && (
                <form onSubmit={simpan} className="mb-4 flex flex-wrap gap-2 border p-3 text-sm">
                    <select className="border px-2 py-1" value={form.data.tahun_ajaran_id} onChange={(e) => form.setData('tahun_ajaran_id', e.target.value)}>
                        <option value="">-- Tahun Ajaran --</option>
                        {opsiTahunAjaran.map((t) => <option key={t.id} value={t.id}>{t.nama} ({t.semester})</option>)}
                    </select>
                    <select className="border px-2 py-1" value={form.data.jenis_jadwal} onChange={(e) => form.setData('jenis_jadwal', e.target.value)}>
                        <option value="ganjil">ganjil</option>
                        <option value="genap">genap</option>
                    </select>
                    <select className="border px-2 py-1" value={form.data.hari} onChange={(e) => form.setData('hari', e.target.value)}>
                        {['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'].map((h) => <option key={h} value={h}>{h}</option>)}
                    </select>
                    <select className="border px-2 py-1" value={form.data.kelas_id} onChange={(e) => form.setData('kelas_id', e.target.value)}>
                        <option value="">-- Kelas --</option>
                        {opsiKelas.map((k) => <option key={k.id} value={k.id}>{k.nama_kelas}</option>)}
                    </select>
                    <select className="border px-2 py-1" value={form.data.guru_id} onChange={(e) => form.setData('guru_id', e.target.value)}>
                        <option value="">-- Guru --</option>
                        {opsiGuru.map((g) => <option key={g.id} value={g.id}>{g.nama_lengkap}</option>)}
                    </select>
                    <select className="border px-2 py-1" value={form.data.mata_pelajaran_id} onChange={(e) => form.setData('mata_pelajaran_id', e.target.value)}>
                        <option value="">-- Mapel --</option>
                        {opsiMapel.map((m) => <option key={m.id} value={m.id}>{m.kode_mapel} - {m.nama_mapel}</option>)}
                    </select>
                    <input type="number" className="w-20 border px-2 py-1" placeholder="Jam dr" value={form.data.jam_ke_mulai} onChange={(e) => form.setData('jam_ke_mulai', Number(e.target.value))} />
                    <input type="number" className="w-20 border px-2 py-1" placeholder="Jam sd" value={form.data.jam_ke_selesai} onChange={(e) => form.setData('jam_ke_selesai', Number(e.target.value))} />
                    <input type="time" className="border px-2 py-1" value={form.data.jam_mulai} onChange={(e) => form.setData('jam_mulai', e.target.value)} />
                    <input type="time" className="border px-2 py-1" value={form.data.jam_selesai} onChange={(e) => form.setData('jam_selesai', e.target.value)} />
                    <input className="border px-2 py-1" placeholder="Ruang" value={form.data.ruang} onChange={(e) => form.setData('ruang', e.target.value)} />
                    <button type="submit" className="border px-3 py-1" disabled={form.processing}>{editId ? 'Update' : 'Tambah'}</button>
                    {editId && <button type="button" className="border px-3 py-1" onClick={batal}>Batal</button>}
                    {Object.values(form.errors).map((err, i) => <div key={i} className="w-full text-red-600">{err}</div>)}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2">Jenis</th>
                        <th className="border p-2">Hari</th>
                        <th className="border p-2">Jam Ke</th>
                        <th className="border p-2">Waktu</th>
                        <th className="border p-2 text-left">Kelas</th>
                        <th className="border p-2 text-left">Mapel</th>
                        <th className="border p-2 text-left">Guru</th>
                        <th className="border p-2">Ruang</th>
                        {bisaKelola && <th className="border p-2">Aksi</th>}
                    </tr>
                </thead>
                <tbody>
                    {jadwalList.data.map((j) => (
                        <tr key={j.id}>
                            <td className="border p-2 text-center">{j.jenis_jadwal}</td>
                            <td className="border p-2 text-center">{j.hari}</td>
                            <td className="border p-2 text-center">{j.jam_ke_mulai}-{j.jam_ke_selesai}</td>
                            <td className="border p-2 text-center">{jamPendek(j.jam_mulai)} - {jamPendek(j.jam_selesai)}</td>
                            <td className="border p-2">{j.kelas?.nama_kelas}</td>
                            <td className="border p-2">{j.mata_pelajaran?.nama_mapel}</td>
                            <td className="border p-2">{j.guru?.nama_lengkap}</td>
                            <td className="border p-2 text-center">{j.ruang ?? '-'}</td>
                            {bisaKelola && (
                                <td className="space-x-2 border p-2 text-center">
                                    <button type="button" className="border px-2 py-0.5" onClick={() => { setEditId(j.id); form.setData({ tahun_ajaran_id: String(j.tahun_ajaran_id), kelas_id: String(j.kelas_id), guru_id: String(j.guru_id), mata_pelajaran_id: String(j.mata_pelajaran_id), jenis_jadwal: j.jenis_jadwal, hari: j.hari, jam_ke_mulai: j.jam_ke_mulai, jam_ke_selesai: j.jam_ke_selesai, jam_mulai: jamPendek(j.jam_mulai), jam_selesai: jamPendek(j.jam_selesai), ruang: j.ruang ?? '' }); }}>Edit</button>
                                    <button type="button" className="border px-2 py-0.5" onClick={() => confirm('Hapus jadwal ini?') && router.delete(`/master/jadwal/${j.id}`)}>Hapus</button>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}