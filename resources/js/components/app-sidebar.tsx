import { usePage as useAgendaPage } from '@inertiajs/react';
import {
    Bookmark as IconTahun,
    Building as IconKelas,
    Calendar as IconJadwalMaster,
    CalendarDays as IconJadwalKelas,
    ClipboardCheck as IconAbsensi,
    Clock as IconJadwalGuru,
    FileText as IconAgenda,
    GraduationCap as IconSiswa,
    Layers as IconProgram,
    PenTool as IconParaf,
    Table as IconMapel,
    UserCheck as IconGuru,
    Users as IconUsers,
} from 'lucide-react';
import { Link } from '@inertiajs/react';
import { BookOpen, FolderGit2, LayoutGrid } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const agendaPageProps = useAgendaPage().props as { auth?: { user?: Record<string, unknown> } };
    const agendaUserRole = String(agendaPageProps.auth?.user?.role ?? agendaPageProps.auth?.user?.peran ?? '').toLowerCase();
    const agendaNavItems = [
        ...mainNavItems,
        { title: 'Jadwal Kelas', href: '/jadwal-kelas', icon: IconJadwalKelas },
        { title: 'Absensi & Log Jam', href: '/absensi', icon: IconAbsensi },
        { title: 'Agenda Kelas', href: '/agenda-kelas', icon: IconAgenda },
        ...(['guru', 'wali_kelas', 'master_developer'].includes(agendaUserRole)
            ? [
                  { title: 'Jadwal Guru', href: '/jadwal-guru', icon: IconJadwalGuru },
                  { title: 'Paraf & TTD', href: '/profil-tanda-tangan', icon: IconParaf },
              ]
            : []),
        ...(agendaUserRole === 'master_developer'
            ? [
                  { title: 'Program Keahlian', href: '/master/program-keahlian', icon: IconProgram },
                  { title: 'Tahun Ajaran', href: '/master/tahun-ajaran', icon: IconTahun },
                  { title: 'Mata Pelajaran', href: '/master/mata-pelajaran', icon: IconMapel },
                  { title: 'Data Guru', href: '/master/guru', icon: IconGuru },
                  { title: 'Data Kelas', href: '/master/kelas', icon: IconKelas },
                  { title: 'Data Siswa', href: '/master/siswa', icon: IconSiswa },
                  { title: 'Jadwal Utama', href: '/master/jadwal', icon: IconJadwalMaster },
                  { title: 'Kelola Users', href: '/users', icon: IconUsers },
              ]
            : []),
    ];
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={agendaNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
