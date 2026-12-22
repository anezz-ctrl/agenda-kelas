import { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import DeleteUserButton from '@/components/delete-user-button';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type User = {
    id: number;
    name: string;
    email: string;
    role: string;
    created_at?: string;
};

interface Props {
    users: {
        data: User[];
        current_page: number;
        last_page: number;
        next_page_url: string | null;
        prev_page_url: string | null;
    };
    totalUsers: number;
    counts: {
        admin: number;
        manager: number;
        user: number;
    };
    filters: {
        search?: string;
    };
}

type FlashProps = {
    flash?: {
        success?: string | null;
        error?: string | null;
    };
    [key: string]: unknown;
};

const roleVariant = (role: string): 'default' | 'secondary' | 'outline' => {
    if (role === 'admin') return 'default';
    if (role === 'manager') return 'secondary';
    return 'outline';
};

export default function Index({ users, totalUsers, counts, filters }: Props) {
    const { flash } = usePage<FlashProps>().props;
    const [search, setSearch] = useState(filters.search ?? '');

    const handleSearch = (value: string) => {
        setSearch(value);
        router.get(
            '/users',
            { search: value },
            { preserveState: true, replace: true }
        );
    };

    return (
        <div className="mx-auto max-w-6xl space-y-6 p-6">
            <Head title="Daftar User" />

            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold">Daftar User</h1>
                    <p className="text-sm text-muted-foreground">
                        Total User: {totalUsers} (Admin: {counts.admin} | Manager: {counts.manager} | User: {counts.user})
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <Link href="/dashboard">
                        <Button variant="outline">Dashboard</Button>
                    </Link>
                    <Link href="/users/create">
                        <Button>Tambah User</Button>
                    </Link>
                </div>
            </div>

            {flash?.success && (
                <div className="rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {flash.success}
                </div>
            )}
            {flash?.error && (
                <div className="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {flash.error}
                </div>
            )}

            <Card>
                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-4">
                    <CardTitle className="text-base">Data Pengguna</CardTitle>
                    <Input
                        className="w-full max-w-sm"
                        placeholder="Cari nama, email, atau role..."
                        value={search}
                        onChange={(e) => handleSearch(e.target.value)}
                    />
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="rounded-md border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">ID</TableHead>
                                    <TableHead>Nama</TableHead>
                                    <TableHead>Email</TableHead>
                                    <TableHead>Role</TableHead>
                                    <TableHead className="w-40 text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {users.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="py-6 text-center text-muted-foreground">
                                            Data user tidak ditemukan.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    users.data.map((user) => (
                                        <TableRow key={user.id}>
                                            <TableCell>{user.id}</TableCell>
                                            <TableCell className="font-medium">{user.name}</TableCell>
                                            <TableCell>{user.email}</TableCell>
                                            <TableCell>
                                                <Badge variant={roleVariant(user.role)}>{user.role}</Badge>
                                            </TableCell>
                                            <TableCell className="space-x-2 text-right">
                                                <Link href={`/users/${user.id}/edit`}>
                                                    <Button variant="outline" size="sm">
                                                        Edit
                                                    </Button>
                                                </Link>
                                                {user.role !== 'admin' && (
                                                    <DeleteUserButton userId={user.id} userName={user.name} />
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-sm text-muted-foreground">
                            Halaman {users.current_page} dari {users.last_page}
                        </p>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!users.prev_page_url}
                                onClick={() => users.prev_page_url && router.visit(users.prev_page_url)}
                            >
                                Previous
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!users.next_page_url}
                                onClick={() => users.next_page_url && router.visit(users.next_page_url)}
                            >
                                Next
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}