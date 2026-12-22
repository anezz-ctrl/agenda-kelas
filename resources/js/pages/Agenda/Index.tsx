import { useState, type FormEvent } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type AgendaItem = {
    id: number;
    jadwal_mengajar_id: number | null;
    tanggal: string;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    program_diklat: string;
    pokok_bahasan: string;
    bahan_ajar: string;
    tugas: string | null;
    jenis_tugas: string | null;
    sumber_paraf: string;
    url_paraf: string | null;
    bisa_ubah: boolean;
    kelas?: { nama_kelas: string };
    guru?: { nama_lengkap: string };
    mata_pelajaran?: { nama_mapel: string };
};

type OpsiJadwal = {
    id: number;
    jenis_jadwal: string;
    hari: string;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    kelas_nama: string;
    mapel_nama: string;
    guru_nama: string;
    guru_punya_paraf: boolean;
};

interface Props {
    agendaList: { data: AgendaItem[]; prev_page_url?: string | null; next_page_url?: string | null };
    opsiJadwal: OpsiJadwal[];
    opsiKelas: { id: number; nama_kelas: string }[];
    filters: { search: string; tanggal: string; kelas_id: string };
    bisaBuat: boolean;
    info: string | null;
}

const hariIni = () => {
    const d = new Date();
    const bln = String(d.getMonth() + 1).padStart(2, '0');
    const hr = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${bln}-${hr}`;
};

export default function AgendaIndex({ agendaList, opsiJadwal, opsiKelas, filters, bisaBuat, info }: Props) {
    const errors = (usePage().props.errors ?? {}) as Record<string, string>;
    const [search, setSearch] = useState(filters.search ?? '');
    const [editId, setEditId] = useState<number | null>(null);
    const [jadwalId, setJadwalId] = useState('');
    const [tanggal, setTanggal] = useState(hariIni());
    const [jamMulai, setJamMulai] = useState(1);
    const [jamSelesai, setJamSelesai] = useState(2);
    const [programDiklat, setProgramDiklat] = useState('');
    const [pokokBahasan, setPokokBahasan] = useState('');
    const [bahanAjar, setBahanAjar] = useState('');
    const [tugas, setTugas] = useState('');
    const [jenisTugas, setJenisTugas] = useState('');
    const [sumberParaf, setSumberParaf] = useState<'profil' | 'manual'>('profil');
    const [fileParaf, setFileParaf] = useState<File | null>(null);

    const jadwalTerpilih = opsiJadwal.find((j) => String(j.id) === jadwalId) ?? null;

    const terapkanFilter = (next: Partial<typeof filters>) => {
        router.get('/agenda-kelas', { ...filters, search, ...next }, { preserveState: true, replace: true });
    };

    const resetForm = () => {
        setEditId(null);
        setJadwalId('');
        setTanggal(hariIni());
        setJamMulai(1);
        setJamSelesai(2);
        setProgramDiklat('');
        setPokokBahasan('');
        setBahanAjar('');
        setTugas('');
        setJenisTugas('');
        setSumberParaf('profil');
        setFileParaf(null);
    };

    const pilihJadwal = (id: string) => {
        setJadwalId(id);
        const found = opsiJadwal.find((j) => String(j.id) === id);
        if (found) {
            setJamMulai(found.jam_ke_mulai);
            setJamSelesai(found.jam_ke_selesai);
            if (!programDiklat) setProgramDiklat(found.mapel_nama);
            setSumberParaf(found.guru_punya_paraf ? 'profil' : 'manual');
        }
    };

    const pilihEdit = (a: AgendaItem) => {
        setEditId(a.id);
        setJadwalId(a.jadwal_mengajar_id ? String(a.jadwal_mengajar_id) : '');
        setTanggal(a.tanggal);
        setJamMulai(a.jam_ke_mulai);
        setJamSelesai(a.jam_ke_selesai);
        setProgramDiklat(a.program_diklat);
        setPokokBahasan(a.pokok_bahasan);
        setBahanAjar(a.bahan_ajar);
        setTugas(a.tugas ?? '');
        setJenisTugas(a.jenis_tugas ?? '');
        setSumberParaf(a.sumber_paraf === 'manual' ? 'manual' : 'profil');
        setFileParaf(null);
    };

    const simpan = (e: FormEvent) => {
        e.preventDefault();
        const fd = new FormData();
        if (!editId) fd.append('jadwal_mengajar_id', jadwalId);
        fd.append('tanggal', tanggal);
        fd.append('jam_ke_mulai', String(jamMulai));
        fd.append('jam_ke_selesai', String(jamSelesai));
        fd.append('program_diklat', programDiklat);
        fd.append('pokok_bahasan', pokokBahasan);
        fd.append('bahan_ajar', bahanAjar);
        fd.append('tugas', tugas);
        fd.append('jenis_tugas', jenisTugas);
        fd.append('sumber_paraf', sumberParaf);
        if (fileParaf) fd.append('file_paraf', fileParaf);

        if (editId) {
            fd.append('_method', 'PUT');
            router.post(`/agenda-kelas/${editId}`, fd, { forceFormData: true, onSuccess: resetForm });
        } else {
            router.post('/agenda-kelas', fd, { forceFormData: true, onSuccess: resetForm });
        }
    };

    return (
        <div className="p-4">
            <Head title="Agenda Kelas" />
            <NavMaster judul="Agenda Kelas" />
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
                {opsiKelas.length > 0 && (
                    <select className="border px-2 py-1" value={filters.kelas_id} onChange={(e) => terapkanFilter({ kelas_id: e.target.value })}>
                        <option value="">Semua Kelas</option>
                        {opsiKelas.map((k) => <option key={k.id} value={k.id}>{k.nama_kelas}</option>)}
                    </select>
                )}
            </div>

            {(bisaBuat || editId !== null) && (
                <form onSubmit={simpan} className="mb-4 space-y-2 border p-3 text-sm">
                    <div className="font-bold">{editId ? 'Edit Agenda Kelas' : 'Isi Agenda Kelas Baru'}</div>
                    <div className="flex flex-wrap gap-2">
                        {!editId && (
                            <select className="border px-2 py-1" value={jadwalId} onChange={(e) => pilihJadwal(e.target.value)}>
                                <option value="">-- Pilih Jadwal Mengajar --</option>
                                {opsiJadwal.map((j) => (
                                    <option key={j.id} value={j.id}>
                                        [{j.jenis_jadwal}/{j.hari}] {j.kelas_nama} - {j.mapel_nama} ({j.guru_nama}) Jam {j.jam_ke_mulai}-{j.jam_ke_selesai}
                                    </option>
                                ))}
                            </select>
                        )}
                        <input type="date" className="border px-2 py-1" value={tanggal} onChange={(e) => setTanggal(e.target.value)} />
                        <input type="number" className="w-20 border px-2 py-1" placeholder="Jam dr" value={jamMulai} onChange={(e) => setJamMulai(Number(e.target.value))} />
                        <input type="number" className="w-20 border px-2 py-1" placeholder="Jam sd" value={jamSelesai} onChange={(e) => setJamSelesai(Number(e.target.value))} />
                    </div>
                    {!editId && jadwalTerpilih && (
                        <div className="text-xs">
                            Otomatis terisi: <b>{jadwalTerpilih.kelas_nama}</b> | <b>{jadwalTerpilih.mapel_nama}</b> | Guru: <b>{jadwalTerpilih.guru_nama}</b> | Hari: <b className="capitalize">{jadwalTerpilih.hari}</b>
                        </div>
                    )}
                    <div className="grid gap-2 md:grid-cols-2">
                        <input className="border px-2 py-1" placeholder="Program Diklat" value={programDiklat} onChange={(e) => setProgramDiklat(e.target.value)} />
                        <input className="border px-2 py-1" placeholder="Bahan Ajar" value={bahanAjar} onChange={(e) => setBahanAjar(e.target.value)} />
                        <textarea className="border px-2 py-1" placeholder="Pokok Bahasan / Materi" value={pokokBahasan} onChange={(e) => setPokokBahasan(e.target.value)} />
                        <textarea className="border px-2 py-1" placeholder="Tugas (opsional, kosongkan jika full materi)" value={tugas} onChange={(e) => setTugas(e.target.value)} />
                    </div>
                    <div className="flex flex-wrap items-center gap-3">
                        <select className="border px-2 py-1" value={jenisTugas} onChange={(e) => setJenisTugas(e.target.value)}>
                            <option value="">Jenis Tugas (opsional)</option>
                            <option value="individu">Individu</option>
                            <option value="kelompok">Kelompok</option>
                        </select>
                        <select className="border px-2 py-1" value={sumberParaf} onChange={(e) => setSumberParaf(e.target.value as 'profil' | 'manual')}>
                            <option value="profil">Paraf Otomatis dari Profil</option>
                            <option value="manual">Upload Paraf Real Manual</option>
                        </select>
                        {sumberParaf === 'manual' && (
                            <input type="file" accept="image/*" onChange={(e) => setFileParaf(e.target.files?.[0] ?? null)} />
                        )}
                        <button type="submit" className="border px-3 py-1">{editId ? 'Update Agenda' : 'Simpan Agenda'}</button>
                        {editId && <button type="button" className="border px-3 py-1" onClick={resetForm}>Batal</button>}
                    </div>
                    {Object.values(errors).map((err, i) => (err ? <div key={i} className="text-red-600">{err}</div> : null))}
                </form>
            )}

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2">Tanggal / Jam</th>
                        <th className="border p-2 text-left">Kelas / Mapel</th>
                        <th className="border p-2 text-left">Guru</th>
                        <th className="border p-2 text-left">Program Diklat & Materi</th>
                        <th className="border p-2 text-left">Tugas</th>
                        <th className="border p-2">Paraf</th>
                        <th className="border p-2">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {agendaList.data.length === 0 && <tr><td colSpan={7} className="border p-3 text-center">Belum ada agenda kelas.</td></tr>}
                    {agendaList.data.map((a) => (
                        <tr key={a.id}>
                            <td className="border p-2 text-center">
                                {a.tanggal}
                                <br />
                                Jam {a.jam_ke_mulai}-{a.jam_ke_selesai}
                            </td>
                            <td className="border p-2">
                                <b>{a.kelas?.nama_kelas}</b>
                                <br />
                                {a.mata_pelajaran?.nama_mapel}
                            </td>
                            <td className="border p-2">{a.guru?.nama_lengkap}</td>
                            <td className="border p-2">
                                <b>{a.program_diklat}</b>
                                <br />
                                {a.pokok_bahasan}
                                <br />
                                <span className="text-xs">Bahan: {a.bahan_ajar}</span>
                            </td>
                            <td className="border p-2">
                                {a.tugas ? `${a.tugas}${a.jenis_tugas ? ` (${a.jenis_tugas})` : ''}` : 'Full materi'}
                            </td>
                            <td className="border p-2 text-center">
                                {a.url_paraf ? <img src={a.url_paraf} alt="Paraf" className="mx-auto max-h-12 border" /> : '-'}
                            </td>
                            <td className="space-x-2 border p-2 text-center">
                                {a.bisa_ubah ? (
                                    <>
                                        <button type="button" className="border px-2 py-0.5" onClick={() => pilihEdit(a)}>Edit</button>
                                        <button type="button" className="border px-2 py-0.5" onClick={() => confirm('Hapus agenda ini?') && router.delete(`/agenda-kelas/${a.id}`)}>Hapus</button>
                                    </>
                                ) : '-'}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}