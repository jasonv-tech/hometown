import type { ReactElement } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { formatPhone, formatRelative } from '@/admin/lib/formatters';

interface User {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    created_at: string;
}

interface Props {
    users: { data: User[]; meta: { current_page: number; last_page: number; per_page: number; total: number } };
    filters: { q?: string; status?: string };
}

export default function UsersIndex({ users, filters }: Props): ReactElement {
    const columns: Column<User>[] = [
        {
            key: 'name',
            header: 'Name',
            render: (u) => (
                <Link
                    href={`/dashboard/v2/users/${String(u.id)}`}
                    className="font-medium text-[hsl(var(--v2-fg))] hover:underline"
                >
                    {u.first_name} {u.last_name}
                </Link>
            ),
        },
        { key: 'email', header: 'Email', render: (u) => u.email },
        { key: 'phone', header: 'Phone', render: (u) => (u.phone ? formatPhone(u.phone) : '—') },
        {
            key: 'status',
            header: 'Status',
            render: (u) => (
                <Badge tone={u.is_active ? 'success' : 'destructive'}>{u.is_active ? 'Active' : 'Suspended'}</Badge>
            ),
        },
        { key: 'created', header: 'Joined', render: (u) => formatRelative(u.created_at), align: 'right' },
    ];

    return (
        <>
            <Head title="Users" />
            <Shell breadcrumbs={[{ label: 'Users' }]} title="Users">
                <DataTable
                    columns={columns}
                    rows={users.data}
                    meta={users.meta}
                    rowKey={(u) => u.id}
                    basePath="/dashboard/v2/users"
                    onRowClick={(u) => {
                        router.visit(`/dashboard/v2/users/${String(u.id)}`);
                    }}
                    onSearch={(q) => {
                        router.get(
                            '/dashboard/v2/users',
                            { q, status: filters.status },
                            { preserveState: true, preserveScroll: true, replace: true },
                        );
                    }}
                    emptyTitle="No users"
                />
            </Shell>
        </>
    );
}
