import { Link, usePage } from '@inertiajs/react';

type SharedProps = {
    auth?: {
        user?: {
            name?: string;
            role?: string;
        } | null;
    };
    flash?: {
        success?: string | null;
        error?: string | null;
    };
    [key: string]: unknown;
};

const menuOperasional = [
    { label: 'Dashboard', href: '/dashboard', semua: true },
    { label: 'Jadwal Kelas', href: '/jadwal-kelas', semua: true },
    { label: 'Jadwal Guru', href: '/jadwal-guru', semua: false },
    { label: 'Absensi & Log Jam', href: '/absensi', semua: true },
    { label: 'Agenda Kelas', href: '/agenda-kelas', semua: true },
];

const menuMaster = [
    { label: 'Program Keahlian', href: '/master/program-keahlian' },
    { label: 'Tahun Ajaran', href: '/master/tahun-ajaran' },
    { label: 'Mata Pelajaran', href: '/master/mata-pelajaran' },
    { label: 'Data Guru', href: '/master/guru' },
    { label: 'Data Kelas', href: '/master/kelas' },
    { label: 'Data Siswa', href: '/master/siswa' },
    { label: 'Master Jadwal', href: '/master/jadwal' },
    { label: 'Paraf & TTD', href: '/profil-tanda-tangan' },
];

export default function NavMaster({ judul }: { judul: string }) {
    const { flash, auth } = usePage<SharedProps>().props;
    const peran = auth?.user?.role ?? '';
    const bukanSiswa = peran !== 'siswa';

    return (
        <div className="mb-4 space-y-2 border-b pb-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h1 className="text-xl font-bold">{judul}</h1>
                <span className="text-xs">
                    {auth?.user?.name ?? '-'} ({peran || '-'})
                </span>
            </div>
            <nav className="flex flex-wrap gap-2 text-sm">
                {menuOperasional
                    .filter((m) => m.semua || bukanSiswa)
                    .map((item) => (
                        <Link key={item.href} href={item.href} className="border px-2 py-1 font-medium">
                            {item.label}
                        </Link>
                    ))}
                {bukanSiswa &&
                    menuMaster.map((item) => (
                        <Link key={item.href} href={item.href} className="border px-2 py-1">
                            {item.label}
                        </Link>
                    ))}
            </nav>
            {flash?.success && <div className="border border-green-600 p-2 text-sm text-green-700">{flash.success}</div>}
            {flash?.error && <div className="border border-red-600 p-2 text-sm text-red-700">{flash.error}</div>}
        </div>
    );
}