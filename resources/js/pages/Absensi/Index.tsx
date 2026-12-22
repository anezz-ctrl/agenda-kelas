import { useState, type FormEvent } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type AbsensiItem = {
    id: number;
    kelas_id: number;
    siswa_id: number;
    tanggal: string;
    status: string;
    keterangan: string | null;
    kelas?: { nama_kelas: string };
    siswa?: { nis: string; nama_lengkap: string };
    dicatat_oleh?: { name: string };
};

type LogJamItem = {
    id: number;
    kelas_id: number;
    jadwal_mengajar_id: number | null;
    tanggal: string;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    status_jam: string;
    catatan: string | null;
    kelas?: { nama_kelas: string };
    jadwal_mengajar?: { mata_pelajaran?: { nama_mapel: string }; guru?: { nama_lengkap: string } } | null;
    dicatat_oleh?: { name: string };
};

interface Props {
    absensiList: { data: AbsensiItem[] };
    logJamList: { data: LogJamItem[] };
    opsiKelas: { id: number; nama_kelas: string; tingkat: string }[];
    opsiSiswa: { id: number; kelas_id: number; nis: string; nama_lengkap: string; jabatan_kelas: string }[];
    opsiJadwal: { id: number; jenis_jadwal: string; hari: string; jam_ke_mulai: number; jam_ke_selesai: number; mata_pelajaran?: { nama_mapel: string }; guru?: { nama_lengkap: string } }[];
    ringkasan: { sakit: number; izin: number; alfa: number; jam_terisi: number; jam_kosong: number; jam_tugas: number; jam_izin_guru: number; jam_lainnya: number };
    filters: { search: string; tanggal: string; kelas_id: string };
    bisaKelola: boolean;
    terkunciKelas: boolean;
    info: string | null;
}

const tgl = (v: string) => (v ? v.slice(0, 10) : '');
const hariIni = () => {
    const d = new Date();
    const bln = String(d.getMonth() + 1).padStart(2, '0');
    const hr = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${bln}-${hr}`;
};

export default function AbsensiIndex({ absensiList, logJamList, opsiKelas, opsiSiswa, opsiJadwal, ringkasan, filters, bisaKelola, terkunciKelas, info }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editAbsensiId, setEditAbsensiId] = useState<number | null>(null);
    const [editJamId, setEditJamId] = useState<number | null>(null);

    const formAbsensi = useForm({
        kelas_id: filters.kelas_id || (opsiKelas[0] ? String(opsiKelas[0].id) : ''),
        siswa_id: '',
        tanggal: filters.tanggal || hariIni(),
        status: 'sakit',
        keterangan: '',
    });

    const formJam = useForm({
        kelas_id: filters.kelas_id || (opsiKelas[0] ? String(opsiKelas[0].id) : ''),
        jadwal_mengajar_id: '',
        tanggal: filters.tanggal || hariIni(),
        jam_ke_mulai: 1,
        jam_ke_selesai: 2,
        status_jam: 'terisi',
        catatan: '',
    });

    const terapkanFilter = (next: Partial<typeof filters>) => {
        router.get('/absensi', { ...filters, search, ...next }, { preserveState: true, replace: true });
    };

    const submitAbsensi = (e: FormEvent) => {
        e.preventDefault();
        if (editAbsensiId) {
            formAbsensi.put(`/absensi/${editAbsensiId}`, {
                onSuccess: () => {
                    setEditAbsensiId(null);
                    formAbsensi.reset('siswa_id', 'keterangan');
                },
            });
        } else {
            formAbsensi.post('/absensi', {
                onSuccess: () => formAbsensi.reset('siswa_id', 'keterangan'),
            });
        }
    };

    const submitJam = (e: FormEvent) => {
        e.preventDefault();
        if (editJamId) {
            formJam.put(`/log-jam/${editJamId}`, {
                onSuccess: () => {
                    setEditJamId(null);
                    formJam.reset('jadwal_mengajar_id', 'catatan');
                },
            });
        } else {
            formJam.post('/log-jam', {
                onSuccess: () => formJam.reset('jadwal_mengajar_id', 'catatan'),
            });
        }
    };

    const pilihJadwalLog = (jadwalId: string) => {
        const found = opsiJadwal.find((j) => String(j.id) === jadwalId);
        if (found) {
            formJam.setData((prev) => ({
                ...prev,
                jadwal_mengajar_id: jadwalId,
                jam_ke_mulai: found.jam_ke_mulai,
                jam_ke_selesai: found.jam_ke_selesai,
            }));
        } else {
            formJam.setData('jadwal_mengajar_id', jadwalId);
        }
    };

    return (
        <div className="space-y-6 p-4">
            <div>
                <Head title="Absensi & Log Jam" />
                <NavMaster judul="Absensi Siswa & Status Jam Pelajaran" />
                {info && <div className="mb-3 border border-yellow-600 p-2 text-sm">{info}</div>}

                <div className="mb-3 flex flex-wrap gap-2 text-sm">
                    <input
                        className="w-full max-w-sm border px-2 py-1"
                        placeholder="Cari semua kolom..."
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            terapkanFilter({ search: e.target.value });
                        }}
                    />
                    <input type="date" className="border px-2 py-1" value={filters.tanggal} onChange={(e) => terapkanFilter({ tanggal: e.target.value })} />
                    {filters.tanggal && <button type="button" className="border px-2 py-1" onClick={() => terapkanFilter({ tanggal: '' })}>Reset Tgl</button>}
                    {!terkunciKelas && (
                        <select
                            className="border px-2 py-1"
                            value={filters.kelas_id}
                            onChange={(e) => {
                                const val = e.target.value;
                                formAbsensi.setData((prev) => ({ ...prev, kelas_id: val, siswa_id: '' }));
                                formJam.setData((prev) => ({ ...prev, kelas_id: val, jadwal_mengajar_id: '' }));
                                terapkanFilter({ kelas_id: val });
                            }}
                        >
                            {opsiKelas.map((k) => <option key={k.id} value={k.id}>{k.nama_kelas}</option>)}
                        </select>
                    )}
                </div>

                <div className="flex flex-wrap gap-4 border p-2 text-sm">
                    <span>Sakit: <b>{ringkasan.sakit}</b></span>
                    <span>Izin: <b>{ringkasan.izin}</b></span>
                    <span>Alfa: <b>{ringkasan.alfa}</b></span>
                    <span>| Jam Terisi: <b>{ringkasan.jam_terisi}</b></span>
                    <span>Kosong: <b>{ringkasan.jam_kosong}</b></span>
                    <span>Tugas: <b>{ringkasan.jam_tugas}</b></span>
                    <span>Izin Guru: <b>{ringkasan.jam_izin_guru}</b></span>
                    <span>Lainnya: <b>{ringkasan.jam_lainnya}</b></span>
                </div>
            </div>

            <section className="space-y-3">
                <h2 className="text-lg font-bold">1. Absensi Siswa (Sakit / Izin / Alfa)</h2>
                {bisaKelola && (
                    <form onSubmit={submitAbsensi} className="flex flex-wrap gap-2 border p-3 text-sm">
                        <input type="date" className="border px-2 py-1" value={formAbsensi.data.tanggal} onChange={(e) => formAbsensi.setData('tanggal', e.target.value)} />
                        <select className="border px-2 py-1" value={formAbsensi.data.siswa_id} onChange={(e) => formAbsensi.setData('siswa_id', e.target.value)}>
                            <option value="">-- Pilih Siswa --</option>
                            {opsiSiswa.map((s) => <option key={s.id} value={s.id}>{s.nis} - {s.nama_lengkap}</option>)}
                        </select>
                        <select className="border px-2 py-1" value={formAbsensi.data.status} onChange={(e) => formAbsensi.setData('status', e.target.value)}>
                            <option value="sakit">Sakit</option>
                            <option value="izin">Izin</option>
                            <option value="alfa">Alfa</option>
                        </select>
                        <input className="border px-2 py-1" placeholder="Keterangan (opsional)" value={formAbsensi.data.keterangan} onChange={(e) => formAbsensi.setData('keterangan', e.target.value)} />
                        <button type="submit" className="border px-3 py-1" disabled={formAbsensi.processing}>{editAbsensiId ? 'Update' : 'Tambah'}</button>
                        {editAbsensiId && <button type="button" className="border px-3 py-1" onClick={() => { setEditAbsensiId(null); formAbsensi.reset('siswa_id', 'keterangan'); }}>Batal</button>}
                        {Object.values(formAbsensi.errors).map((err, i) => (err ? <div key={i} className="w-full text-red-600">{err}</div> : null))}
                    </form>
                )}

                <table className="w-full border-collapse border text-sm">
                    <thead>
                        <tr>
                            <th className="border p-2">Tanggal</th>
                            <th className="border p-2 text-left">Siswa</th>
                            <th className="border p-2">Status</th>
                            <th className="border p-2 text-left">Keterangan</th>
                            <th className="border p-2 text-left">Dicatat Oleh</th>
                            {bisaKelola && <th className="border p-2">Aksi</th>}
                        </tr>
                    </thead>
                    <tbody>
                        {absensiList.data.length === 0 && <tr><td colSpan={bisaKelola ? 6 : 5} className="border p-3 text-center">Belum ada catatan ketidakhadiran.</td></tr>}
                        {absensiList.data.map((a) => (
                            <tr key={a.id}>
                                <td className="border p-2 text-center">{tgl(a.tanggal)}</td>
                                <td className="border p-2">{a.siswa?.nis} - {a.siswa?.nama_lengkap}</td>
                                <td className="border p-2 text-center uppercase">{a.status}</td>
                                <td className="border p-2">{a.keterangan ?? '-'}</td>
                                <td className="border p-2">{a.dicatat_oleh?.name ?? '-'}</td>
                                {bisaKelola && (
                                    <td className="space-x-2 border p-2 text-center">
                                        <button type="button" className="border px-2 py-0.5" onClick={() => { setEditAbsensiId(a.id); formAbsensi.setData({ kelas_id: String(a.kelas_id), siswa_id: String(a.siswa_id), tanggal: tgl(a.tanggal), status: a.status, keterangan: a.keterangan ?? '' }); }}>Edit</button>
                                        <button type="button" className="border px-2 py-0.5" onClick={() => confirm('Hapus catatan absensi ini?') && router.delete(`/absensi/${a.id}`)}>Hapus</button>
                                    </td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </section>

            <section className="space-y-3">
                <h2 className="text-lg font-bold">2. Log Jam Pelajaran (Terisi / Kosong / Tugas)</h2>
                {bisaKelola && (
                    <form onSubmit={submitJam} className="flex flex-wrap gap-2 border p-3 text-sm">
                        <input type="date" className="border px-2 py-1" value={formJam.data.tanggal} onChange={(e) => formJam.setData('tanggal', e.target.value)} />
                        <select className="border px-2 py-1" value={formJam.data.jadwal_mengajar_id} onChange={(e) => pilihJadwalLog(e.target.value)}>
                            <option value="">-- Jadwal (opsional) --</option>
                            {opsiJadwal.map((j) => (
                                <option key={j.id} value={j.id}>[{j.jenis_jadwal}/{j.hari}] Jam {j.jam_ke_mulai}-{j.jam_ke_selesai} {j.mata_pelajaran?.nama_mapel}</option>
                            ))}
                        </select>
                        <input type="number" className="w-20 border px-2 py-1" placeholder="Dr" value={formJam.data.jam_ke_mulai} onChange={(e) => formJam.setData('jam_ke_mulai', Number(e.target.value))} />
                        <input type="number" className="w-20 border px-2 py-1" placeholder="Sd" value={formJam.data.jam_ke_selesai} onChange={(e) => formJam.setData('jam_ke_selesai', Number(e.target.value))} />
                        <select className="border px-2 py-1" value={formJam.data.status_jam} onChange={(e) => formJam.setData('status_jam', e.target.value)}>
                            <option value="terisi">Terisi</option>
                            <option value="kosong">Kosong</option>
                            <option value="tugas">Tugas</option>
                            <option value="izin_guru">Izin Guru</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        <input className="border px-2 py-1" placeholder="Catatan (opsional)" value={formJam.data.catatan} onChange={(e) => formJam.setData('catatan', e.target.value)} />
                        <button type="submit" className="border px-3 py-1" disabled={formJam.processing}>{editJamId ? 'Update' : 'Tambah'}</button>
                        {editJamId && <button type="button" className="border px-3 py-1" onClick={() => { setEditJamId(null); formJam.reset('jadwal_mengajar_id', 'catatan'); }}>Batal</button>}
                        {Object.values(formJam.errors).map((err, i) => (err ? <div key={i} className="w-full text-red-600">{err}</div> : null))}
                    </form>
                )}

                <table className="w-full border-collapse border text-sm">
                    <thead>
                        <tr>
                            <th className="border p-2">Tanggal</th>
                            <th className="border p-2">Jam Ke</th>
                            <th className="border p-2 text-left">Jadwal / Mapel</th>
                            <th className="border p-2">Status Jam</th>
                            <th className="border p-2 text-left">Catatan</th>
                            <th className="border p-2 text-left">Dicatat Oleh</th>
                            {bisaKelola && <th className="border p-2">Aksi</th>}
                        </tr>
                    </thead>
                    <tbody>
                        {logJamList.data.length === 0 && <tr><td colSpan={bisaKelola ? 7 : 6} className="border p-3 text-center">Belum ada catatan jam pelajaran.</td></tr>}
                        {logJamList.data.map((l) => (
                            <tr key={l.id}>
                                <td className="border p-2 text-center">{tgl(l.tanggal)}</td>
                                <td className="border p-2 text-center">{l.jam_ke_mulai}-{l.jam_ke_selesai}</td>
                                <td className="border p-2">{l.jadwal_mengajar?.mata_pelajaran?.nama_mapel ?? '-'}</td>
                                <td className="border p-2 text-center uppercase">{l.status_jam.replace('_', ' ')}</td>
                                <td className="border p-2">{l.catatan ?? '-'}</td>
                                <td className="border p-2">{l.dicatat_oleh?.name ?? '-'}</td>
                                {bisaKelola && (
                                    <td className="space-x-2 border p-2 text-center">
                                        <button type="button" className="border px-2 py-0.5" onClick={() => { setEditJamId(l.id); formJam.setData({ kelas_id: String(l.kelas_id), jadwal_mengajar_id: l.jadwal_mengajar_id ? String(l.jadwal_mengajar_id) : '', tanggal: tgl(l.tanggal), jam_ke_mulai: l.jam_ke_mulai, jam_ke_selesai: l.jam_ke_selesai, status_jam: l.status_jam, catatan: l.catatan ?? '' }); }}>Edit</button>
                                        <button type="button" className="border px-2 py-0.5" onClick={() => confirm('Hapus log jam ini?') && router.delete(`/log-jam/${l.id}`)}>Hapus</button>
                                    </td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </section>
        </div>
    );
}