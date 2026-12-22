import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import NavMaster from '@/components/master/nav-master';

type JadwalItem = {
    id: number;
    jenis_jadwal: string;
    hari: string;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    jam_mulai: string | null;
    jam_selesai: string | null;
    ruang: string | null;
    kelas?: { nama_kelas: string };
    guru?: { kode_guru: string; nama_lengkap: string };
    mata_pelajaran?: { kode_mapel: string; nama_mapel: string };
};

interface Props {
    jadwalList: { data: JadwalItem[]; prev_page_url: string | null; next_page_url: string | null };
    opsiKelas: { id: number; nama_kelas: string; tingkat: string }[];
    filters: { search: string; jenis_jadwal: string; kelas_id: string };
    terkunciKelas: boolean;
    info: string | null;
}

const jamPendek = (v: string | null) => (v ? v.slice(0, 5) : '-');

export default function JadwalKelas({ jadwalList, opsiKelas, filters, terkunciKelas, info }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    const terapkanFilter = (next: Partial<typeof filters>) => {
        router.get('/jadwal-kelas', { ...filters, search, ...next }, { preserveState: true, replace: true });
    };

    return (
        <div className="p-4">
            <Head title="Jadwal Kelas" />
            <NavMaster judul="Jadwal Kelas (Ganjil / Genap)" />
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
                <select className="border px-2 py-1" value={filters.jenis_jadwal} onChange={(e) => terapkanFilter({ jenis_jadwal: e.target.value })}>
                    <option value="">Semua Jadwal (Ganjil & Genap)</option>
                    <option value="ganjil">Jadwal Ganjil</option>
                    <option value="genap">Jadwal Genap</option>
                </select>
                {!terkunciKelas && (
                    <select className="border px-2 py-1" value={filters.kelas_id} onChange={(e) => terapkanFilter({ kelas_id: e.target.value })}>
                        <option value="">Semua Kelas</option>
                        {opsiKelas.map((k) => (
                            <option key={k.id} value={k.id}>{k.nama_kelas}</option>
                        ))}
                    </select>
                )}
            </div>

            <table className="w-full border-collapse border text-sm">
                <thead>
                    <tr>
                        <th className="border p-2">Jenis</th>
                        <th className="border p-2">Hari</th>
                        <th className="border p-2">Jam Ke</th>
                        <th className="border p-2">Waktu</th>
                        <th className="border p-2 text-left">Kelas</th>
                        <th className="border p-2 text-left">Mata Pelajaran</th>
                        <th className="border p-2 text-left">Guru</th>
                        <th className="border p-2">Ruang</th>
                    </tr>
                </thead>
                <tbody>
                    {jadwalList.data.length === 0 && (
                        <tr><td colSpan={8} className="border p-3 text-center">Belum ada data jadwal.</td></tr>
                    )}
                    {jadwalList.data.map((j) => (
                        <tr key={j.id}>
                            <td className="border p-2 text-center uppercase">{j.jenis_jadwal}</td>
                            <td className="border p-2 text-center capitalize">{j.hari}</td>
                            <td className="border p-2 text-center">{j.jam_ke_mulai}-{j.jam_ke_selesai}</td>
                            <td className="border p-2 text-center">{jamPendek(j.jam_mulai)} - {jamPendek(j.jam_selesai)}</td>
                            <td className="border p-2">{j.kelas?.nama_kelas}</td>
                            <td className="border p-2">{j.mata_pelajaran?.nama_mapel}</td>
                            <td className="border p-2">{j.guru?.nama_lengkap}</td>
                            <td className="border p-2 text-center">{j.ruang ?? '-'}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}